<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Navigation\OptionBadges;
use App\Stylebook\ModuleMenu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ModuleMenuTest extends TestCase
{
    /**
     * @param  list<string>  $trail
     */
    #[DataProvider('pages')]
    public function test_the_page_belongs_to_the_option_that_owns_it(string $page, array $trail): void
    {
        $this->assertSame($trail, $this->menu($page)->trail());
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function pages(): array
    {
        return [
            'its own path' => ['presupuesto/solicitud/crear', ['Procesos', 'Solicitud']],
            'another page of the same screen' => ['presupuesto/solicitud/ver/12', ['Procesos', 'Solicitud']],
            'extra slashes, capitals and .php' => ['/Presupuesto//solicitud/crear.php', ['Procesos', 'Solicitud']],
            'with a query' => ['presupuesto/solicitud/crear?id=4', ['Procesos', 'Solicitud']],
            'an option whose route has a query' => ['presupuesto/cierre.php', ['Procesos', 'Cierre']],
            'under the path of an option' => ['presupuesto/informes/saldos/2026', ['Procesos', 'Informes', 'Saldos']],
            'a longer name that starts the same' => ['presupuesto/solicitudes/crear', []],
            'an option the user cannot open' => ['presupuesto/secreta', []],
        ];
    }

    public function test_the_items_carry_the_links_the_badges_and_only_what_can_be_opened(): void
    {
        [$home, $processes, $help] = $this->menu('presupuesto/solicitud/crear')->items();

        $this->assertSame(['Inicio', 'Ayuda'], [$home['label'], $help['label']]);
        $this->assertSame(['3', '3 pendientes'], [$processes['badge'], $processes['badgeTitle']]);
        $this->assertSame(['Cierre', 'Informes', 'Solicitud'], array_column($processes['children'], 'label'));
        $this->assertSame(
            ['label' => 'Solicitud', 'href' => 'https://app.test/presupuesto/solicitud/crear', 'badge' => '3', 'badgeTitle' => '3 pendientes', 'active' => true],
            $processes['children'][2],
        );
    }

    public function test_a_page_in_two_places_of_the_menu_is_marked_only_in_the_first(): void
    {
        $level = static fn (string $name): array => ['r' => true, 'nombre' => $name, 'opciones' => ['data' => [
            ['r' => true, 'nombre' => 'Modalidad', 'ruta' => 'contra-modalidad'], ['r' => true, 'nombre' => 'Otra', 'ruta' => 'contra-otra'],
        ]]];
        $menu = new ModuleMenu(['niveles' => ['data' => [$level('Procesos'), $level('Parametrización')]]], 'https://app.test', OptionBadges::count([], []), 'contra-modalidad.php');

        $this->assertSame([[true, false], [false, false]], array_map(static fn (array $item): array => array_column($item['children'], 'active'), array_slice($menu->items(), 1, 2)));
        $this->assertSame(['Procesos', 'Modalidad'], $menu->trail());
    }

    public function test_a_page_of_the_menu_keeps_its_option_and_any_other_takes_the_one_it_declares(): void
    {
        $this->assertSame(['Procesos', 'Solicitud'], $this->menu('presupuesto/solicitud/ver/12', 'presupuesto/informes/saldos')->trail());
        $this->assertSame(['Procesos', 'Informes', 'Saldos'], $this->menu('otra/pagina', 'presupuesto/informes/saldos')->trail());
        $this->assertSame([], $this->menu('otra/pagina', 'presupuesto/secreta')->trail());
    }

    public function test_the_options_of_a_section_follow_their_order_and_not_their_name(): void
    {
        $option = static fn (string $name, int $order): array => ['r' => true, 'nombre' => $name, 'orden' => $order, 'ruta' => 'almacen/'.$order];
        $module = ['niveles' => ['data' => [[
            'r' => true, 'nombre' => 'Movimientos',
            'secciones' => ['data' => [['r' => true, 'nombre' => 'Plan anual', 'opciones' => ['data' => [$option('Aprobar solicitudes', 3), $option('Cargue masivo', 1), $option('Solicitudes', 2)]]]]],
        ]]]];

        $items = (new ModuleMenu($module, 'https://app.test', OptionBadges::count([], []), 'almacen/1'))->items();

        $this->assertSame(['Cargue masivo', 'Solicitudes', 'Aprobar solicitudes'], array_column($items[1]['children'][0]['children'], 'label'));
    }

    public function test_a_page_without_a_module_has_no_trail(): void
    {
        $menu = new ModuleMenu([], 'https://app.test', OptionBadges::count([], []), 'x');

        $this->assertSame([], $menu->trail());
        $this->assertCount(2, $menu->items());
    }

    private function menu(string $page, string $declared = ''): ModuleMenu
    {
        $option = static fn (string $name, string $route, bool $readable = true): array => ['r' => $readable, 'nombre' => $name, 'ruta' => $route];
        $module = ['niveles' => ['data' => [
            [
                'r' => true, 'nombre' => 'Procesos',
                'opciones' => ['data' => [$option('Solicitud', 'presupuesto/solicitud/crear'), $option('Secreta', 'presupuesto/secreta', false), $option('Cierre', 'presupuesto/cierre.php?tipo=1')]],
                'secciones' => ['data' => [['r' => true, 'nombre' => 'Informes', 'opciones' => ['data' => [$option('Saldos', 'presupuesto/informes/saldos')]]]]],
            ],
            ['r' => false, 'nombre' => 'Oculto', 'opciones' => ['data' => []], 'secciones' => ['data' => []]],
        ]]];

        return new ModuleMenu($module, 'https://app.test', OptionBadges::count($module, ['presupuesto/solicitud/crear' => static fn (): int => 3]), $page, $declared);
    }
}
