<?php

namespace App\Services;

use App\Exceptions\InvalidRefreshTokenException;
use App\Models\FcmToken;
use App\Models\RefreshToken;
use App\Repositories\RefreshTokenRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RefreshTokenService
{
    public function __construct(protected RefreshTokenRepository $repo) {}

    /**
     * Create a new refresh token for a user and return the plain text token
     */
    /**
     * Create a new refresh token for a user and return the plain text token.
     * Optionally attach device metadata so we can revoke per‑device later.
     */
    public function createForUser($user, ?string $deviceType = null, ?string $imei = null, ?string $familyId = null)
    {
        $plain = Str::random(64);
        $hashed = hash('sha256', $plain);
        $expires = now()->addMinutes((int) config('auth.refresh_token_expiration'));

        $data = [
            'user_id' => $user->id,
            'token' => $hashed,
            'expires_at' => $expires,
            // Shared by every token rotated from the same login.
            'family_id' => $familyId ?? (string) Str::uuid(),
        ];

        if ($deviceType) {
            $data['device_type'] = $deviceType;
        }
        if ($imei) {
            $data['imei'] = $imei;
        }

        $this->repo->store($data);

        return $plain;
    }

    /**
     * Find a refresh token model by raw token string
     */
    public function findByPlain(string $plain)
    {
        $hashed = hash('sha256', $plain);

        return $this->repo->findByToken($hashed);
    }

    public function revoke(RefreshToken $token)
    {
        $token->revoke();
    }

    public function revokeAllForUser($userId)
    {
        $this->repo->deleteByUserId($userId);
    }

    /**
     * Revoke tokens belonging to a specific device (or any combination of the two
     * device identifiers).  If both arguments are null, this becomes a full revoke.
     */
    public function revokeForDevice($userId, ?string $deviceType = null, ?string $imei = null)
    {
        return $this->repo->deleteByUserAndDevice($userId, $deviceType, $imei);
    }

    /**
     * Rotate a given refresh token: revoke the old one and return a new plain-text string
     */
    public function rotate(RefreshToken $token)
    {
        // Tokens issued before family_id existed get one on their first rotation.
        $token->family_id ??= (string) Str::uuid();
        $this->revoke($token);

        return $this->createForUser(
            $token->user,
            $token->device_type,
            $token->imei,
            $token->family_id
        );
    }

    /**
     * Validate a plain-text refresh token and atomically rotate it.
     * Locks the row for the duration of the transaction so concurrent
     * refresh calls with the same token can't both succeed.
     *
     * Presenting an already rotated token means two parties hold it, so the
     * whole login chain is ended along with the user's access tokens.
     *
     * @return array{0: string, 1: \App\Models\User} [newPlainRefreshToken, user]
     *
     * @throws InvalidRefreshTokenException if the token is missing, revoked, or expired
     */
    public function rotateByPlain(string $plain): array
    {
        $hashed = hash('sha256', $plain);

        // Null rather than throwing inside, which would roll the revocation back.
        $result = DB::transaction(function () use ($hashed) {
            $token = RefreshToken::where('token', $hashed)->lockForUpdate()->first();

            if (! $token) {
                return null;
            }

            // Before the expiry check: replaying an old token matters even after it ran out.
            if ($token->isRevoked()) {
                $this->revokeFamily($token);

                return null;
            }

            if ($token->isExpired()) {
                return null;
            }

            $newPlain = $this->rotate($token);

            return [$newPlain, $token->user];
        });

        if ($result === null) {
            throw new InvalidRefreshTokenException('Invalid or expired refresh token');
        }

        return $result;
    }

    /**
     * End one login chain after a token was replayed. Access tokens are not tied
     * to a chain, so all go; other devices get new ones with their refresh tokens.
     */
    protected function revokeFamily(RefreshToken $token): void
    {
        if ($token->family_id) {
            RefreshToken::where('family_id', $token->family_id)->delete();
        } else {
            // Its descendants cannot be told apart, so every login goes.
            RefreshToken::where('user_id', $token->user_id)->delete();
        }

        $token->user?->tokens()->delete();

        // Only this device: the apps register for push at sign-in, not on refresh.
        if ($token->imei) {
            FcmToken::where('user_id', $token->user_id)->where('imei', $token->imei)->delete();
        }
    }
}
