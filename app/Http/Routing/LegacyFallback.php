<?php

declare(strict_types=1);

namespace App\Http\Routing;

/**
 * Resolves a URL no route matches the way the legacy router's getRoute() did
 * for URLs without a named route: segment by segment, the first
 * `<Segment>Controller.php` found under app/Http/Controllers (the segment with
 * its first letter in upper case, `.php` dropped) is the controller, the next
 * segment the method (the segment itself when there is none) and the rest the
 * `$params`, joined by commas. Folders are walked down the same way.
 *
 * The permission route is the URL in lower case without `.php` followed by two
 * slashes: that is the string getRoute() was left with after failing every
 * named route, and dispatch() compared it with the menu options.
 */
final class LegacyFallback
{
    public function __construct(private readonly string $basePath)
    {
    }

    /**
     * @return array{outcome: 'controller', class: class-string, method: string, params: string, route: string}|array{outcome: 'asset404'|'home'}
     */
    public function resolve(string $url): array
    {
        $arrUrl = explode('/', $url);
        $folder = 'app/Http/Controllers/';
        $namespace = 'App\\Http\\Controllers\\';
        $count = count($arrUrl);

        for ($i = 0; $i < $count; $i++) {
            $name = str_replace('.php', '', ucwords($arrUrl[$i]));
            if ($name !== '' && is_file($this->basePath.'/'.$folder.$name.'Controller.php')) {
                $method = str_replace('.php', '', $arrUrl[$i + 1] ?? $name);
                $params = isset($arrUrl[$i + 2]) ? str_replace('.php', '', implode(',', array_slice($arrUrl, $i + 2))) : '';

                return [
                    'outcome' => 'controller',
                    'class' => $namespace.$name.'Controller',
                    'method' => $method,
                    'params' => $params,
                    'route' => str_replace('.php', '', strtolower($url)).'//',
                ];
            }
            $folder .= $name.'/';
            $namespace .= $name.'\\';
        }

        return ['outcome' => is_static_asset_path($url) ? 'asset404' : 'home'];
    }
}
