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

    public function test_the_card_of_one_module_is_the_one_the_home_page_lists(): void
    {
        $module = ['id' => '4', 'nombre' => 'Contabilidad', 'descripcion' => 'Comprobantes y estados', 'img' => 'modulo_cont.webp', 'ruta' => 'contabilidad', 'full_ruta' => 'http://app/principal/modulo/contabilidad', 'r' => true];
        $modules = new HomeModules(static fn (string $file): string => "/img/{$file}");

        $this->assertSame(
            ['name' => 'Contabilidad', 'description' => 'Comprobantes y estados', 'imageUrl' => '/img/modulo_cont.webp', 'href' => 'http://app/principal/modulo/contabilidad', 'canOpen' => true],
            $modules->card($module),
        );
        $this->assertSame($modules->cards([$module]), [$modules->card($module)]);
    }

    public function test_it_finds_the_module_of_a_cover_page_by_its_path(): void
    {
        $navigation = [
            ['id' => '1', 'nombre' => 'Almacén', 'ruta' => 'almacen'],
            'not a module',
            ['id' => '2', 'nombre' => 'Gestión Humana', 'ruta' => 'gestion-humana'],
        ];

        $this->assertSame($navigation[2], HomeModules::find($navigation, 'gestion-humana'));
        $this->assertSame($navigation[0], HomeModules::find($navigation, 'almacen'));
    }

    public function test_an_unknown_path_or_a_missing_navigation_finds_no_module(): void
    {
        $navigation = [['id' => '1', 'nombre' => 'Almacén', 'ruta' => 'almacen']];

        $this->assertNull(HomeModules::find($navigation, 'tesoreria'));
        $this->assertNull(HomeModules::find($navigation, 'Almacen'));
        $this->assertNull(HomeModules::find($navigation, ''));
        $this->assertNull(HomeModules::find(null, 'almacen'));
        $this->assertNull(HomeModules::find([['id' => '9', 'nombre' => 'Sin ruta']], ''));
    }
}
