<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * High-concurrency schema existence cache.
 * Eliminates repeated MySQL information_schema queries across API v2 endpoints
 * when hundreds of GTK and students access the mobile app concurrently.
 */
final class SchemaCache
{
    /** @var array<string, bool> */
    private static array $tables = [];

    /** @var array<string, bool> */
    private static array $columns = [];

    public static function hasTable(string $table): bool
    {
        if (array_key_exists($table, self::$tables)) {
            return self::$tables[$table];
        }

        $result = (bool) Cache::remember("schema_cache:table:{$table}", 3600, static function () use ($table): bool {
            return Schema::hasTable($table);
        });

        return self::$tables[$table] = $result;
    }

    public static function hasColumn(string $table, string $column): bool
    {
        $key = "{$table}.{$column}";
        if (array_key_exists($key, self::$columns)) {
            return self::$columns[$key];
        }

        $result = (bool) Cache::remember("schema_cache:col:{$key}", 3600, static function () use ($table, $column): bool {
            return Schema::hasTable($table) && Schema::hasColumn($table, $column);
        });

        return self::$columns[$key] = $result;
    }
}
