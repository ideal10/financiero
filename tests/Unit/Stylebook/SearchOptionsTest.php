<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Home\PinnedOptionCache;
use App\Stylebook\SearchOptions;
use Illuminate\Database\Connection;
use PHPUnit\Framework\TestCase;

final class SearchOptionsTest extends TestCase
{
    public function test_the_search_lists_what_the_user_may_open_with_the_favourites(): void
    {
        $session = [
            'id' => 5,
            PinnedOptionCache::SESSION_KEY => ['user' => 5, 'ids' => [7]],
            'navegacion' => [['id' => 3, 'nombre' => 'Presupuesto']],
            'opciones' => [
                ['id_opcion' => '7', 'nom_opcion' => 'Solicitud', 'url' => 'https://app.test/a', 'modulo' => 3, 'r' => 1],
                ['id_opcion' => '8', 'nom_opcion' => 'CDP', 'url' => 'https://app.test/b', 'modulo' => 3, 'r' => 1],
                ['id_opcion' => '9', 'nom_opcion' => 'Oculta', 'url' => 'https://app.test/c', 'modulo' => 3, 'r' => 0],
            ],
        ];

        $this->assertSame([
            ['id' => 7, 'label' => 'Solicitud', 'module' => 'Presupuesto', 'href' => 'https://app.test/a', 'favorite' => true],
            ['id' => 8, 'label' => 'CDP', 'module' => 'Presupuesto', 'href' => 'https://app.test/b', 'favorite' => false],
        ], SearchOptions::fromSession($session, fn (): Connection => $this->fail('The favourites were already in the session.')));
    }
}
