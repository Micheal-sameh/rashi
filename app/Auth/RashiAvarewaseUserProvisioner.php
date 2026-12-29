<?php

namespace App\Auth;

use App\Enums\ServiceRole;
use App\Exceptions\SsoProvisioningException;
use App\Models\Group;
use App\Models\Service;
use App\Models\Stage;
use App\Models\User;
use App\Services\BonusPenaltyService;
use Avarewase\SsoClient\Contracts\ProvisionsAvarewaseUsers;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use finfo;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Matches an Avarewase SSO identity to rashi's own User model, keyed on
 * `membership_code` (rashi's actual business identifier) rather than the
 * package's default email-based matching, since many members have no email
 * on file. Falls back to `avarewase_sub`/`email` for users that already
 * exist by those keys (e.g. legacy local accounts), and backfills
 * `avarewase_sub` on them so future logins match directly.
 *
 * Also keeps the user's stage, groups and services in sync with the SSO on
 * every login — the SSO is the source of truth for all three.
 */
class RashiAvarewaseUserProvisioner implements ProvisionsAvarewaseUsers
{
    /**
     * Finds the existing local account an SSO identity maps to, without
     * creating or modifying anything.
     */
    public function findLocalUser(AvarewaseUserInfo $userInfo): ?User
    {
        $user = User::query()->where('avarewase_sub', $userInfo->sub)->first();

        // Fallback matches only ever claim accounts not yet linked to an SSO
        // identity: an already-linked account must never be re-linked to a
        // different `sub`, or whoever controls that sub takes it over.
        // Neither fallback claims an admin or reward agent account: an operator
        // links those with `php artisan sso:link`.
        if (! $user && $userInfo->membershipCode) {
            $candidate = User::query()
                ->whereNull('avarewase_sub')
                ->where('membership_code', $userInfo->membershipCode)
                ->first();

            if ($candidate && ! $candidate->hasRole(User::PANEL_ROLES)) {
                $user = $candidate;
            }
        }

        // Email is only trusted once the SSO has verified it, and never
        // against a conflicting membership_code.
        if (! $user && $userInfo->email && $userInfo->emailVerified) {
            $candidate = User::query()
                ->whereNull('avarewase_sub')
                ->where('email', $userInfo->email)
                ->first();

            if ($candidate
                && ! $candidate->hasRole(User::PANEL_ROLES)
                && (! $userInfo->membershipCode || $candidate->membership_code === $userInfo->membershipCode)) {
                $user = $candidate;
            }
        }

        return $user;
    }

    public function resolve(AvarewaseUserInfo $userInfo): Authenticatable
    {
        $user = $this->findLocalUser($userInfo);

        $attributes = array_filter([
            'name' => $userInfo->name,
            'email' => $userInfo->email,
            'avarewase_sub' => $userInfo->sub,
            'avarewase_avatar' => $userInfo->picture,
            'email_verified_at' => $userInfo->emailVerified ? now() : null,
            'stage_id' => $this->resolveStageId($userInfo->raw['stage'] ?? null),
        ], fn ($value) => ! is_null($value));

        if (isset($attributes['email'])
            && User::query()->where('email', $attributes['email'])->when($user, fn ($q) => $q->whereKeyNot($user->getKey()))->exists()) {
            unset($attributes['email']);
        }

        if ($user) {
            $user->forceFill($attributes)->save();
        } else {
            if (! $userInfo->membershipCode) {
                throw new SsoProvisioningException(
                    'Avarewase SSO login has no membership_code and no matching local account exists — cannot provision a new rashi user.'
                );
            }

            if (User::query()->where('membership_code', $userInfo->membershipCode)->exists()) {
                throw new SsoProvisioningException(
                    'Avarewase SSO login\'s membership_code belongs to a rashi account that is linked to a different SSO identity, or to a staff account that an administrator has to link.'
                );
            }

            $user = User::query()->forceCreate($attributes + [
                'membership_code' => $userInfo->membershipCode,
                'password' => Str::random(40),
            ]);

            $this->awardWelcomeBonus($user);
        }

        if ($user->roles->isEmpty()) {
            $user->assignRole(Role::findOrCreate('user', 'web'));
        }

        $this->syncGroups($user, $userInfo->raw['groups'] ?? null);
        $this->syncServices($user, $userInfo->raw['services'] ?? null);

        if ($userInfo->picture) {
            $this->syncAvatarFromSso($user, $userInfo->picture);
        }

        return $user;
    }

    /**
     * A new member starts with points. A failure here must not block the sign-in.
     */
    protected function awardWelcomeBonus(User $user): void
    {
        try {
            app(BonusPenaltyService::class)->welcomeBonus($user);
        } catch (Throwable $e) {
            report($e);
        }

        // The points changed in the database, not on this object.
        $user->refresh();
    }

    /**
     * Populates the `profile_images` media collection (what the admin table
     * and UserResource actually display) from the SSO's avatar the first
     * time a user has none — e.g. a user who's only ever logged in via SSO
     * and never used rashi's own self-service upload (see
     * UserRepository::profilePic()). Only that upload flow was previously
     * wired to this collection, so anyone without one showed up as N/A.
     * Never overwrites an existing image: once a user has any photo here,
     * whether from a prior sync or their own manual upload, it takes
     * permanent precedence over the SSO's picture.
     */
    protected function syncAvatarFromSso(User $user, string $pictureUrl): void
    {
        if ($user->getMedia('profile_images')->isNotEmpty()) {
            return;
        }

        if (! $this->isTrustedPictureUrl($pictureUrl)) {
            return;
        }

        try {
            $this->storeAvatar($user, $pictureUrl);
        } catch (Throwable) {
            // Network hiccups or an unreachable/invalid picture URL shouldn't
            // block login — avarewase_avatar above still has the raw URL.
        }
    }

    /** Larger pictures are dropped part way through the download. */
    private const AVATAR_MAX_BYTES = 5 * 1024 * 1024;

    /** No redirects: only the first URL has been checked. */
    private function storeAvatar(User $user, string $pictureUrl): void
    {
        $response = Http::withOptions([
            'allow_redirects' => false,
            'progress' => function ($total, $downloaded) {
                if (max($total, $downloaded) > self::AVATAR_MAX_BYTES) {
                    throw new RuntimeException('Picture too large.');
                }
            },
        ])->timeout(10)->get($pictureUrl);

        $body = $response->body();
        $type = (new finfo(FILEINFO_MIME_TYPE))->buffer($body);
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$type] ?? null;

        if ($response->status() !== 200 || strlen($body) > self::AVATAR_MAX_BYTES || $extension === null) {
            return;
        }

        $user->addMediaFromString($body)->usingFileName("avatar.{$extension}")->toMediaCollection('profile_images');
    }

    /**
     * Only fetch avatars over https from the SSO's own host (or a subdomain
     * of it), so a forged or compromised `picture` claim can't make this
     * server request arbitrary or internal URLs (SSRF).
     */
    protected function isTrustedPictureUrl(string $pictureUrl): bool
    {
        $parts = parse_url($pictureUrl);

        if (! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        $ssoHost = strtolower((string) parse_url((string) config('avarewase-sso.base_url'), PHP_URL_HOST));

        if ($host === '' || $ssoHost === '') {
            return false;
        }

        return $host === $ssoHost || str_ends_with($host, '.'.$ssoHost);
    }

    /**
     * Find-or-create the local Stage matching the SSO's stage (keyed by
     * `code`, its stable identifier), keeping the name in sync in case it
     * was renamed on the SSO side. Returns null if the SSO sent no stage.
     */
    protected function resolveStageId(?array $ssoStage): ?int
    {
        if (! $ssoStage || empty($ssoStage['code'])) {
            return null;
        }

        $stage = Stage::query()->updateOrCreate(
            ['code' => $ssoStage['code']],
            ['name' => $ssoStage['name'] ?? $ssoStage['code']],
        );

        return $stage->id;
    }

    /**
     * Find-or-create local Groups matching the SSO's group names and sync
     * them onto the user, replacing whatever group set they previously had
     * here — the SSO's group list for a user is authoritative. The SSO only
     * sends a `name` (no `abbreviation`), unlike rashi's own group-picker
     * UI, so matching is by name. Group id 1 ("general") is always kept:
     * it is the baseline group every user belongs to.
     */
    protected function syncGroups(User $user, ?array $ssoGroups): void
    {
        if ($ssoGroups === null) {
            return;
        }

        $groupIds = collect($ssoGroups)
            ->pluck('name')
            ->filter()
            ->map(fn (string $name) => Group::query()->firstOrCreate(['name' => $name])->id)
            ->all();

        $user->groups()->sync(array_unique(array_merge([1], $groupIds)));
    }

    /**
     * Copies the SSO's services, and the user's role in each, onto the user.
     * Matched by the SSO's id, so a renamed service stays the same service.
     * No claim means the SSO does not send services to this app, so nothing
     * changes; an empty list means the user is in none. The role describes the
     * user's place in a service and grants nothing in rashi.
     */
    protected function syncServices(User $user, ?array $ssoServices): void
    {
        if ($ssoServices === null) {
            return;
        }

        $memberships = [];
        foreach ($ssoServices as $ssoService) {
            $role = ServiceRole::tryFrom($ssoService['role'] ?? '');

            if (! $role || empty($ssoService['id']) || empty($ssoService['name'])) {
                continue;
            }

            $service = Service::query()->updateOrCreate(
                ['sso_id' => $ssoService['id']],
                ['name' => $ssoService['name'], 'abbreviation' => $ssoService['abbreviation'] ?? null],
            );
            $memberships[$service->id] = ['role' => $role->value];
        }

        $user->services()->sync($memberships);
    }
}
