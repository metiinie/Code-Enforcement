<?php

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;

class WidgetCacheManager
{
    /**
     * Get current cache version generation for a group.
     */
    public static function getVersion(string $group): int
    {
        return (int) Cache::get("widget_ver_{$group}", 1);
    }

    /**
     * Alias for getVersion.
     */
    public static function version(string $group): int
    {
        return self::getVersion($group);
    }

    /**
     * Invalidate one or more widget cache groups by bumping generation.
     */
    public static function invalidate(string ...$groups): void
    {
        foreach ($groups as $group) {
            $current = self::getVersion($group);
            Cache::put("widget_ver_{$group}", $current + 1, now()->addDays(7));
        }
    }

    /**
     * Build a collision-free cache key scoped to user jurisdiction and current version.
     */
    public static function key(string $prefix, string $group, ?int $userId = null, array $roles = []): string
    {
        $version = self::getVersion($group);
        $userKey = $userId ?? 'guest';
        $roleHash = md5(json_encode($roles));

        return "{$prefix}_v{$version}_{$userKey}_{$roleHash}";
    }
}
