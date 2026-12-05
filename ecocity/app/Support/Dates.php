<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Dates
{
    /** Дата из БД (UTC) в часовом поясе и формате из config/ecocity.php. */
    public static function format(CarbonInterface $date): string
    {
        return $date->copy()->setTimezone(config('ecocity.display_timezone'))->format(config('ecocity.datetime_format'));
    }
}
