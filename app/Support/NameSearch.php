<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * The list pages' search rules, in one place: plain "contains" matching, and
 * a person's name matched word by word so "ann lee" finds Ann Lee and Lee Ann.
 */
final class NameSearch
{
    /** Every word typed must appear in the first or the last name. */
    public static function person(Builder $query, string $search): void
    {
        foreach (array_filter(explode(' ', trim($search))) as $word) {
            $query->where(fn (Builder $q) => $q->where('first_name', 'like', self::like($word))->orWhere('last_name', 'like', self::like($word)));
        }
    }

    /** The LIKE pattern for "contains this text". */
    public static function like(string $search): string
    {
        return '%'.trim($search).'%';
    }
}
