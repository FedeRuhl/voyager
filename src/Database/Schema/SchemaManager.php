<?php

namespace TCG\Voyager\Database\Schema;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

abstract class SchemaManager
{
    public static function __callStatic($method, $args)
    {
        return static::manager()->$method(...$args);
    }

    public static function manager()
    {
        return DB::connection();
    }

    public static function getDatabaseConnection()
    {
        return DB::connection();
    }

    public static function tableExists($table)
    {
        if (!is_array($table)) {
            $table = [$table];
        }

        return Schema::hasTable($table[0]);
    }

    public static function listTableDetails($tableName)
    {
        $columns = Schema::getColumnListing($tableName);
        $columnDetails = collect($columns)->mapWithKeys(function ($column) use ($tableName) {
            return [$column => static::getColumnDetails($tableName, $column)];
        });

        $indexes = static::getTableIndexes($tableName);
        $foreignKeys = static::getTableForeignKeys($tableName);

        return new Table($tableName, $columnDetails->toArray(), $indexes, [], $foreignKeys, []);
    }

    public static function describeTable($tableName)
    {
        $columns = Schema::getColumnListing($tableName);

        return collect($columns)->map(function ($column) use ($tableName) {
            $columnDetails = static::getColumnDetails($tableName, $column);
            $indexes = static::getColumnIndexes($tableName, $column);

            if (!empty($indexes) && isset($indexes[1])) {
                $indexes = [$indexes[1]];
            }

            $indexType = null;
            if (!empty($indexes)) {
                $firstIndex = reset($indexes);
                $indexType = substr($firstIndex['type'] ?? ($firstIndex['name'] ?? ''), 0, 3);
            }

            return [
                'field' => $column,
                'type' => $columnDetails['type'],
                'null' => $columnDetails['nullable'],
                'key' => $indexType ?: null,
                'default' => $columnDetails['default'],
                'extra' => $columnDetails['auto_increment'] ? 'auto_increment' : '',
                'indexes' => $indexes,
            ];
        });
    }

    public static function listTableColumnNames($tableName)
    {
        return Schema::getColumnListing($tableName);
    }

    public static function createTable($table)
    {
        if ($table instanceof Blueprint) {
            Schema::create($table->getTable(), function (Blueprint $blueprint) use ($table) {
                foreach ($table->getColumns() as $column) {
                    $blueprint->addColumn(
                        $column->getType()->getName(),
                        $column->getName(),
                        $column->toArray()
                    );
                }
            });
        } else {
            throw new \InvalidArgumentException('Table must be an instance of Blueprint');
        }
    }

    protected static function getColumnDetails($table, $column)
    {
        $schema = Schema::getConnection()->getSchemaBuilder();
        $columnType = $schema->getColumnType($table, $column);
        $columnDefinition = $schema->getColumns($table);

        $columnInfo = collect($columnDefinition)->firstWhere('name', $column);

        if (!$columnInfo) {
            throw new \InvalidArgumentException("Column '$column' not found in table '$table'.");
        }

        return [
            'type' => $columnType,
            'nullable' => (bool) ($columnInfo['nullable'] ?? false),
            'default' => $columnInfo['default'] ?? null,
            'auto_increment' => ($columnInfo['auto_increment'] ?? false),
        ];
    }

    protected static function getTableIndexes($table)
    {
        return DB::getSchemaBuilder()->getIndexes($table);
    }

    protected static function getColumnIndexes($table, $column)
    {
        $tableIndexes = static::getTableIndexes($table);

        return collect($tableIndexes)->filter(function ($index) use ($column) {
            return in_array($column, $index['columns']);
        })->toArray();
    }

    protected static function getTableForeignKeys($table)
    {
        return DB::getSchemaBuilder()->getForeignKeys($table);
    }

    public static function listTableNames()
    {
        $hidden = config('voyager.database.tables.hidden', []);
        $excluded = array_merge($hidden, ['migrations', 'failed_jobs', 'password_resets']);
        $builder = Schema::getConnection()->getSchemaBuilder();
        $schema = $builder->getCurrentSchemaName() ?? Schema::getConnection()->getDatabaseName();

        if (method_exists(Schema::class, 'getTableListing')) {
            $tables = Schema::getTableListing(schema: $schema, schemaQualified: false);
        } else {
            if (!method_exists($builder, 'getTables')) {
                return [];
            }

            $tables = collect($builder->getTables($schema))->map(function ($table) {
                if (is_array($table)) {
                    $name = $table['name'] ?? null;
                    if ($name && isset($table['schema']) && !str_contains($name, '.')) {
                        return $table['schema'].'.'.$name;
                    }

                    return $name;
                }

                return $table;
            })->filter()->values()->all();
        }

        return collect($tables)
            ->map(function ($name) {
                if (is_string($name) && str_contains($name, '.')) {
                    return substr($name, strrpos($name, '.') + 1);
                }

                return $name;
            })
            ->reject(function ($name) use ($excluded) {
                return in_array($name, $excluded, true);
            })
            ->values()
            ->all();
    }
}
