<?php

namespace Laravel;

class Route
{
    public static function get(string $path): string
    {
        $host = explode('.', $_SERVER['HTTP_HOST']);

        return 'https://laravel.ideal-10.com/' . $host[0] . '/' . $path;
    }

    public static function iframe(string $path, array $data = []): void
    {
        $parameters = '';

        foreach($data as $key => $value) {
            $parameters .= '&' . $key . '=' . $value;
        }

        $parameters = str_replace_first('&', '?', $parameters);

        echo '<iframe href="' . self::get($path) . $parameters . '" id="laravel-iframe" class="laravel-iframe"></iframe>';
    }
}
