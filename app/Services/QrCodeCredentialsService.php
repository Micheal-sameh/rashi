<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class QrCodeCredentialsService
{
    /**
     * Codes are accepted only within this many minutes of their embedded timestamp.
     */
    private const FRESHNESS_WINDOW_MINUTES = 5;

    /**
     * How long a used code is remembered to block replay, covering clock skew
     * on both sides of the freshness window.
     */
    private const REPLAY_CACHE_TTL_MINUTES = self::FRESHNESS_WINDOW_MINUTES * 2 + 1;

    /**
     * Decode a scanned membership QR code into its component parts.
     *
     * Format: "<code>|<name>|<group1,group2,...>" where <code> packs a
     * timestamp (MM HH DD MM YY, 10 chars) followed by a family-number-length
     * digit and the encoded membership/family number.
     *
     * Rejects codes whose embedded timestamp has expired and codes that have
     * already been used, so a captured QR code cannot be replayed.
     *
     * @return array{membership_code: string, name: string, groups: array<int, string>}
     */
    public function decode(string $qrCode): array
    {
        $parts = explode('|', $qrCode);
        $code = $parts[0] ?? '';

        if (strlen($code) < 14) {
            throw new InvalidArgumentException('Invalid QR code format.');
        }

        // Parse and validate the embedded timestamp.
        $minutes = (int) substr($code, 0, 2);
        $hours = (int) substr($code, 2, 2);
        $day = (int) substr($code, 4, 2);
        $month = (int) substr($code, 6, 2);
        $year = 2000 + (int) substr($code, 8, 2);
        $dateTime = Carbon::create($year, $month, $day, $hours, $minutes);

        $timeDifference = now()->diffInMinutes($dateTime, false);
        if ($timeDifference > self::FRESHNESS_WINDOW_MINUTES || $timeDifference < -self::FRESHNESS_WINDOW_MINUTES) {
            throw new InvalidArgumentException('This QR code has expired.');
        }

        $this->rejectIfAlreadyUsed($qrCode);

        // Parse membership components.
        $familyNumberLength = (int) substr($code, 10, 1);
        $NR = substr($code, -$familyNumberLength);
        $membershipPart = substr($code, 13, -$familyNumberLength);
        $membership_code = "E1C1F{$membershipPart}NR{$NR}";

        $name = $parts[1] ?? '';
        $group = $parts[2] ?? '';
        $groups = $group ? explode(',', $group) : [];

        return compact('membership_code', 'name', 'groups');
    }

    /**
     * Atomically mark a QR code as used, rejecting it if it was already seen.
     * `Cache::add` only succeeds if the key is not already present, so two
     * concurrent requests for the same code cannot both pass this check.
     */
    private function rejectIfAlreadyUsed(string $qrCode): void
    {
        $key = 'qr_login_used_'.hash('sha256', $qrCode);

        if (! Cache::add($key, true, now()->addMinutes(self::REPLAY_CACHE_TTL_MINUTES))) {
            throw new InvalidArgumentException('This QR code has already been used.');
        }
    }
}
