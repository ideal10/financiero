<?php

namespace Laravel;

class Route
{
    private static function query_params($data) : string
    {
        $parameters = '';

        foreach($data as $key => $value) {
            $parameters .= '&' . $key . '=' . $value;
        }

        return substr_replace($parameters, '?', 0, 1);
    }

    public static function get(string $path, array $data): string
    {
        $host = explode('.', $_SERVER['HTTP_HOST']);

        return 'https://laravel.ideal-10.com/' . $host[0] . '/' . $path . self::query_params($data);
    }

    public static function iframe(string $path, array $data = []): void
    {
        echo '<iframe href="' . self::get($path, $data) . '" csp="default-src \'self\' laravel.ideal-10.com" sandbox="allow-downloads allow-modals allow-scripts allow-popups allow-same-origin allow-forms" id="laravel-iframe" class="laravel-iframe"></iframe>';
    }
}
