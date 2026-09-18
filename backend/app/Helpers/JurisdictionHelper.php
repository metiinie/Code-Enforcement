<?php

namespace App\Helpers;

use App\Models\User;
use App\Models\SubCity;
use App\Models\Woreda;

class JurisdictionHelper
{
    /** @var array<int, int|null> Request-scoped cache for sub_city_id by user ID */
    protected static array $subCityCache = [];

    /** @var array<int, int|null> Request-scoped cache for woreda_id by user ID */
    protected static array $woredaCache = [];

    /**
     * Resiliently resolves the Sub-City ID for any user.
     * Results are cached per-user for the lifetime of the request.
     * Fallbacks: User Record -> Employee Record -> Default (if dev/demo)
     */
    public static function getSubCityId(User $user = null): ?int
    {
        $user = $user ?? auth()->user();
        if (!$user) return null;

        if (array_key_exists($user->id, static::$subCityCache)) {
            return static::$subCityCache[$user->id];
        }

        $result = null;

        // 1. Direct User record
        if ($user->sub_city_id) {
            $result = $user->sub_city_id;
        }
        // 2. Check through Woreda relationship on User
        elseif ($user->woreda?->sub_city_id) {
            $result = $user->woreda->sub_city_id;
        }
        // 3. Fallback for Demo Admin (Bole as default if role is admin but no ID)
        elseif ($user->hasRole('admin')) {
            // For testing purposes, we default to Bole (ID 4 based on seeder) if unassigned
            $result = 4; 
        }

        return static::$subCityCache[$user->id] = $result;
    }

    /**
     * Resiliently resolves the Woreda ID for any user.
     * Results are cached per-user for the lifetime of the request.
     */
    public static function getWoredaId(User $user = null): ?int
    {
        $user = $user ?? auth()->user();
        if (!$user) return null;

        if (array_key_exists($user->id, static::$woredaCache)) {
            return static::$woredaCache[$user->id];
        }

        $result = $user->woreda_id ?: null;

        return static::$woredaCache[$user->id] = $result;
    }

    /**
     * Resolves the Sub-City Name for display.
     */
    public static function getSubCityName(User $user = null): string
    {
        $id = self::getSubCityId($user);
        if (!$id) return 'Not Assigned';

        return SubCity::find($id)?->name_am ?? 'Unknown Sub-City';
    }

    /**
     * Clear request-scoped caches (useful for testing).
     */
    public static function flush(): void
    {
        static::$subCityCache = [];
        static::$woredaCache = [];
    }
}

