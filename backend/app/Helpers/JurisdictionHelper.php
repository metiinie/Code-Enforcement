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

    /** @var array<int, SubCity|null> Request-scoped cache for SubCity models by ID */
    protected static array $subCityModelCache = [];

    /** @var array<int, Woreda|null> Request-scoped cache for Woreda models by ID */
    protected static array $woredaModelCache = [];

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
            $result = (int) $user->sub_city_id;
        }
        // 2. Check through Woreda relationship / ID on User
        elseif ($user->woreda_id) {
            $woreda = static::findWoreda($user->woreda_id);
            if ($woreda?->sub_city_id) {
                $result = (int) $woreda->sub_city_id;
            }
        }
        // 3. Fallback for Demo Admin (Bole as default if role is admin but no ID)
        elseif ($user->hasRole('admin')) {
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

        $result = $user->woreda_id ? (int) $user->woreda_id : null;

        return static::$woredaCache[$user->id] = $result;
    }

    /**
     * Resolves the Sub-City Name in English.
     */
    public static function getSubCityNameEn(User $user = null): ?string
    {
        $id = self::getSubCityId($user);
        if (!$id) return null;

        return static::findSubCity($id)?->name_en;
    }

    /**
     * Resolves the Woreda Name in English (e.g. "Woreda 01").
     */
    public static function getWoredaNameEn(User $user = null): ?string
    {
        $id = self::getWoredaId($user);
        if (!$id) return null;

        return static::findWoreda($id)?->name_en;
    }

    /**
     * Resolves all valid string/ID representations of the user's Sub-City.
     * e.g. ['4', 'Bole', 'ቦሌ']
     */
    public static function getSubCityValues(User $user = null): array
    {
        $id = self::getSubCityId($user);
        if (!$id) return [];

        $subCity = static::findSubCity($id);
        if (!$subCity) return [(string) $id];

        return array_values(array_unique(array_filter([
            (string) $subCity->id,
            (string) $subCity->code,
            $subCity->name_en,
            $subCity->name_am,
            strtolower($subCity->name_en ?? ''),
        ])));
    }

    /**
     * Resolves all valid string/ID representations of the user's Woreda.
     * e.g. ['36', '1', '01', 'Woreda 1', 'Woreda 01', 'ወረዳ 1', 'ወረዳ 01']
     */
    public static function getWoredaValues(User $user = null): array
    {
        $id = self::getWoredaId($user);
        if (!$id) return [];

        $woreda = static::findWoreda($id);
        if (!$woreda) return [(string) $id];

        $code = (int) $woreda->code;
        $values = [
            (string) $woreda->id,
            (string) $code,
            sprintf('%02d', $code),
            $woreda->name_en,
            $woreda->name_am,
            sprintf('Woreda %d', $code),
            sprintf('Woreda %02d', $code),
            sprintf('ወረዳ %d', $code),
            sprintf('ወረዳ %02d', $code),
        ];

        return array_values(array_unique(array_filter($values)));
    }

    /**
     * Checks if a given sub-city string or ID matches the user's sub-city.
     * Supports both matchesSubCity($user, $subCity) and matchesSubCity($subCity, $user).
     */
    public static function matchesSubCity($first, $second = null): bool
    {
        $user = ($first instanceof User) ? $first : (($second instanceof User) ? $second : null);
        $subCity = ($first instanceof User) ? $second : $first;

        if (blank($subCity)) return false;
        $allowed = self::getSubCityValues($user);
        if (empty($allowed)) return false;

        $target = trim((string) $subCity);
        foreach ($allowed as $val) {
            if (strcasecmp($target, (string) $val) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if a given woreda string or ID matches the user's woreda.
     * Supports both matchesWoreda($user, $woreda) and matchesWoreda($woreda, $user).
     */
    public static function matchesWoreda($first, $second = null): bool
    {
        $user = ($first instanceof User) ? $first : (($second instanceof User) ? $second : null);
        $woreda = ($first instanceof User) ? $second : $first;

        if (blank($woreda)) return false;
        $allowed = self::getWoredaValues($user);
        if (empty($allowed)) return false;

        $target = trim((string) $woreda);
        foreach ($allowed as $val) {
            if (strcasecmp($target, (string) $val) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolves the Sub-City Name for display (Amharic default).
     */
    public static function getSubCityName(User $user = null): string
    {
        $id = self::getSubCityId($user);
        if (!$id) return 'Not Assigned';

        return static::findSubCity($id)?->name_am ?? 'Unknown Sub-City';
    }

    /**
     * Cached SubCity model lookup (avoids repeated DB queries per request).
     */
    protected static function findSubCity(int $id): ?SubCity
    {
        if (!array_key_exists($id, static::$subCityModelCache)) {
            static::$subCityModelCache[$id] = SubCity::find($id);
        }
        return static::$subCityModelCache[$id];
    }

    /**
     * Cached Woreda model lookup (avoids repeated DB queries per request).
     */
    protected static function findWoreda(int $id): ?Woreda
    {
        if (!array_key_exists($id, static::$woredaModelCache)) {
            static::$woredaModelCache[$id] = Woreda::find($id);
        }
        return static::$woredaModelCache[$id];
    }

    /**
     * Clear request-scoped caches (useful for testing).
     */
    public static function flush(): void
    {
        static::$subCityCache = [];
        static::$woredaCache = [];
        static::$subCityModelCache = [];
        static::$woredaModelCache = [];
    }
}
