<?php

namespace App\Support;

use App\Models\User;

class Username
{
    /** First 8 characters of the dotted lowercase name, numbered when taken. */
    public static function for(string $name, ?int $ignoreId = null): string
    {
        $base = mb_substr(mb_strtolower(str_replace(' ', '.', $name)), 0, 8);
        $username = $base;

        for ($number = 2; User::where('username', $username)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists(); $number++) {
            $username = mb_substr($base, 0, 8 - strlen((string) $number)).$number;
        }

        return $username;
    }
}
