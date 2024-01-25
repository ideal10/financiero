<?php

namespace Laravel;

class Route
{
    public static function get(string $path): string
    {
        $host = explode('.', $_SERVER['HTTP_HOST']);

        return 'http://laravel.ideal-10.com/' . $host[0] . '/' . $path;
    }

    public static function iframe(string $path): void
    {
        echo '<iframe href="' . self::get($path) . '" id="laravel-iframe" class="laravel-iframe"></iframe>';
    }
}
