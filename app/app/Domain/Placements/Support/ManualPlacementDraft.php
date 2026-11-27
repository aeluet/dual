<?php

namespace App\Domain\Placements\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * UX-03: server-side draft of the manual placement form, one per admin, encrypted
 * (it may hold a DNI) and kept 14 days. Never in browser storage.
 */
final class ManualPlacementDraft
{
    private const TTL_DAYS = 14;

    private static function key(int $userId): string
    {
        return 'placements:manual-draft:'.$userId;
    }

    /** @param  array<string, mixed>  $data */
    public static function save(int $userId, array $data): void
    {
        Cache::put(self::key($userId), Crypt::encryptString((string) json_encode($data)), now()->addDays(self::TTL_DAYS));
    }

    /** @return array<string, mixed>|null */
    public static function load(int $userId): ?array
    {
        $payload = Cache::get(self::key($userId));
        if (! is_string($payload)) {
            return null;
        }

        try {
            $data = json_decode(Crypt::decryptString($payload), true);
        } catch (Throwable) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    public static function forget(int $userId): void
    {
        Cache::forget(self::key($userId));
    }
}
