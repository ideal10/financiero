<?php

namespace Laravel;

class Route
{
    public static function get(string $path): string
    {
        $host = explode('.', $_SERVER['HTTP_HOST']);

        return 'http://' . $host[0] . '.laravel.' . $host[1] . $host[2] . ':8008/' . $path;
    }

    public static function iframe(string $path): void
    {
        echo '<iframe href="' . self::get($path) . '" id="laravel-iframe" class="laravel-iframe"></iframe>';
    }
}
