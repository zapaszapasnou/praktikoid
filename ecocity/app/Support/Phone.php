<?php

namespace App\Support;

class Phone
{
    /** Возвращает +7XXXXXXXXXX или исходную строку, если формат не распознан. */
    public static function normalize(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value);

        return preg_match('/^[\d\s()+\-]+$/', $value) && preg_match('/^[78]\d{10}$/', $digits)
            ? '+7'.substr($digits, 1) : $value;
    }

    public static function format(string $phone): string
    {
        return preg_replace('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', '+7 ($1) $2-$3-$4', $phone);
    }
}
