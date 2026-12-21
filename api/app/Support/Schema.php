<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Schema
{
    public static function isPgsql(): bool
    {
        return DB::getDriverName() === 'pgsql';
    }

    public static function isSqlite(): bool
    {
        return DB::getDriverName() === 'sqlite';
    }

    public static function ensureExtensions(): void
    {
        if (! self::isPgsql()) {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pgcrypto');
        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
    }

    public static function createEnum(string $name, array $values): void
    {
        if (! self::isPgsql()) {
            return;
        }

        $quoted = implode(',', array_map(fn ($value) => "'".str_replace("'", "''", $value)."'", $values));
        DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = '{$name}') THEN CREATE TYPE {$name} AS ENUM ({$quoted}); END IF; END $$;");
    }

    public static function dropEnum(string $name): void
    {
        if (! self::isPgsql()) {
            return;
        }

        DB::statement("DROP TYPE IF EXISTS {$name}");
    }

    public static function uuidPrimary(Blueprint $table, string $column = 'id'): void
    {
        if (self::isPgsql()) {
            $table->uuid($column)->primary()->default(DB::raw('gen_random_uuid()'));

            return;
        }

        $table->uuid($column)->primary();
    }

    public static function uuid(Blueprint $table, string $column, bool $nullable = false): ColumnDefinition
    {
        $col = $table->uuid($column);
        if ($nullable) {
            $col->nullable();
        }

        return $col;
    }

    public static function foreignUuid(Blueprint $table, string $column, bool $nullable = false): ColumnDefinition
    {
        $col = $table->uuid($column);
        if ($nullable) {
            $col->nullable();
        }

        return $col;
    }

    public static function citext(Blueprint $table, string $column): ColumnDefinition
    {
        return $table->string($column);
    }

    public static function finalizeCitext(string $table, string $column): void
    {
        if (! self::isPgsql()) {
            return;
        }

        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE citext USING {$column}::citext");
        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET NOT NULL");
    }

    public static function jsonb(Blueprint $table, string $column): ColumnDefinition
    {
        if (self::isPgsql()) {
            return $table->jsonb($column);
        }

        return $table->json($column);
    }

    public static function enum(Blueprint $table, string $column, string $typeName, array $values): ColumnDefinition
    {
        return $table->string($column);
    }

    public static function finalizeEnum(string $table, string $column, string $typeName, ?string $default = null): void
    {
        if (! self::isPgsql()) {
            return;
        }

        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE {$typeName} USING {$column}::{$typeName}");

        if ($default !== null) {
            $value = str_replace("'", "''", $default);
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET DEFAULT '{$value}'::{$typeName}");
        }
    }

    public static function timestampsTz(Blueprint $table): void
    {
        if (self::isPgsql()) {
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            return;
        }

        $table->timestamp('created_at')->useCurrent();
        $table->timestamp('updated_at')->useCurrent();
    }

    public static function timestampTz(Blueprint $table, string $column, bool $nullable = false, bool $useCurrent = false): ColumnDefinition
    {
        if (self::isPgsql()) {
            $col = $table->timestampTz($column);
        } else {
            $col = $table->timestamp($column);
        }
        if ($nullable) {
            $col->nullable();
        }
        if ($useCurrent) {
            $col->useCurrent();
        }

        return $col;
    }

    public static function check(string $table, string $name, string $expression): void
    {
        if (self::isSqlite()) {
            return;
        }

        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
    }

    public static function rawIndex(string $sql): void
    {
        if (self::isSqlite()) {
            return;
        }

        DB::statement($sql);
    }

    public static function drop(string $table): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists($table);
    }

    public static function newUuid(): string
    {
        return (string) Str::uuid();
    }
}
