<?php

namespace Laravel;

class Route
{
    public function get(string $path): string
    {
        return 'http://' . $_SERVER['HTTP_HOST'] . ':8008/' . $path;
    }

    public static function iframe(string $path): void
    {
        echo '<iframe href="' . Route::get($path) . '" id="laravel-iframe" class="laravel-iframe"></iframe>';
    }
}
