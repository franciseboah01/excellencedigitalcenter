<?php

namespace App\Support;

class SqlSearch
{
    /**
     * Échappe les métacaractères SQL LIKE (% et _ et \) avant construction d'un motif %...%.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    public static function containsPattern(string $value): string
    {
        return '%'.self::escapeLike($value).'%';
    }
}
