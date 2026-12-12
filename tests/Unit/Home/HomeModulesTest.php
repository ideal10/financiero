<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\HomeModules;
use PHPUnit\Framework\TestCase;

final class HomeModulesTest extends TestCase
{
    public function test_it_builds_a_card_per_module_flagging_the_ones_the_user_may_open(): void
    {
        $navigation = [
            ['id' => '1', 'nombre' => 'Tesorería', 'descripcion' => 'Recaudo y pagos', 'img' => 'modulo_teso.webp', 'full_ruta' => 'http://app/principal/modulo/tesoreria', 'r' => true],
            ['id' => '2', 'nombre' => 'Nómina', 'descripcion' => 'Liquidación', 'img' => 'modulo_nomina.webp', 'full_ruta' => 'http://app/principal/modulo/nomina', 'r' => false],
            ['id' => '3', 'nombre' => 'Almacén', 'img' => null, 'full_ruta' => 'http://app/principal/modulo/almacen'],
        ];

        $cards = (new HomeModules(static fn (string $file): string => "/img/{$file}"))->cards($navigation);

        $this->assertSame([
            ['name' => 'Tesorería', 'description' => 'Recaudo y pagos', 'imageUrl' => '/img/modulo_teso.webp', 'href' => 'http://app/principal/modulo/tesoreria', 'canOpen' => true],
            ['name' => 'Nómina', 'description' => 'Liquidación', 'imageUrl' => '/img/modulo_nomina.webp', 'href' => 'http://app/principal/modulo/nomina', 'canOpen' => false],
            ['name' => 'Almacén', 'description' => '', 'imageUrl' => '/img/', 'href' => 'http://app/principal/modulo/almacen', 'canOpen' => false],
        ], $cards);
    }

    public function test_a_missing_navigation_gives_no_cards(): void
    {
        $modules = new HomeModules(static fn (string $file): string => $file);

        $this->assertSame([], $modules->cards(null));
        $this->assertSame([], $modules->cards(''));
        $this->assertSame([], $modules->cards(['not a module']));
    }
}
