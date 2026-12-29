<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder; // Eloquent or plain query builder
use Illuminate\Http\Request;

/** Shared ?search, ?status, ?from, ?to handling for list pages (see x-list-filters). */
final class ListFilters
{
    public static function term(Request $request): string
    {
        return mb_substr(trim((string) $request->query('search', '')), 0, 100);
    }

    /** Columns may be "relation.column" or "relation.nested.column". */
    public static function search(Builder $query, string $term, array $columns): Builder
    {
        if ($term === '') {
            return $query;
        }
        // '!' as escape char works the same on MySQL, SQLite and Postgres; backslash does not.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $match = fn ($q, string $column, string $boolean = 'and') => $q->whereRaw($q->getGrammar()->wrap($column)." like ? escape '!'", [$like], $boolean);

        return $query->where(function ($q) use ($columns, $match) {
            foreach ($columns as $column) {
                $dot = strrpos($column, '.');
                if ($dot === false) {
                    $match($q, $column, 'or');
                } else {
                    $q->orWhereHas(substr($column, 0, $dot), fn ($r) => $match($r, substr($column, $dot + 1)));
                }
            }
        });
    }

    /** Exact match, only for whitelisted values. */
    public static function exact(Builder $query, mixed $value, array $allowed, string $column = 'status'): Builder
    {
        return is_scalar($value) && in_array((string) $value, array_map('strval', $allowed), true) ? $query->where($column, $value) : $query;
    }

    public static function dates(Builder $query, Request $request, string $column = 'created_at'): Builder
    {
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            $date = (string) $request->query($key, '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                $query->whereDate($column, $operator, $date);
            }
        }

        return $query;
    }
}
