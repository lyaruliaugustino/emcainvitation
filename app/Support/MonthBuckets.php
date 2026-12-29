<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class MonthBuckets
{
    /**
     * SQL that yields YYYY-MM for a datetime column on MySQL and SQLite.
     */
    public static function expression(string $column): string
    {
        if (preg_match('/^[a-z_][a-z0-9_]*(\.[a-z_][a-z0-9_]*)?$/', $column) !== 1) {
            throw new InvalidArgumentException('Month bucket column must be a simple column name.');
        }

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    /**
     * @param  EloquentBuilder<*>|QueryBuilder|Relation<*, *, *>  $query
     * @return Collection<string, int>
     */
    public static function counts(EloquentBuilder|QueryBuilder|Relation $query, string $column = 'created_at'): Collection
    {
        $month = self::expression($column);

        return $query
            ->selectRaw("{$month} as ym, count(*) as total")
            ->groupByRaw($month)
            ->pluck('total', 'ym')
            ->map(fn (mixed $total): int => (int) $total);
    }
}
