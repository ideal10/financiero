<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecaudoMenuTest extends TestCase
{
    /**
     * The options moved from the search to the create page, so the menu
     * opens a new document as the rest of Recaudo does.
     *
     * @return array<string, array{string}>
     */
    public static function createLandings(): array
    {
        return [
            'liquidación ingresos internos' => ['tesoreria/liquidaciones/ingresos-internos/crear'],
            'liquidación otros tributos' => ['tesoreria/ingresos/otros-recaudos/crear'],
            'liquidación recaudo transferencia' => ['tesoreria/liquidaciones/transferencia/crear'],
            'recaudo ingresos internos' => ['tesoreria/recaudos/ingresos-internos/crear'],
            'recaudo transferencias' => ['tesoreria/recaudos/transferencia/crear'],
        ];
    }

    /**
     * Anular Recibo de Caja has no create page: it opens its search.
     */
    public function test_no_enabled_new_interface_option_opens_a_search(): void
    {
        $searches = array_filter(
            self::recaudoOptions(),
            fn (array $option): bool => $option['estado'] === 1 && str_ends_with($option['ruta'], '/buscar')
                && $option['nombre'] !== 'Anular Recibo de Caja',
        );

        $this->assertSame([], array_values(array_column($searches, 'nombre')));
    }

    public function test_recaudo_transferencias_links_the_unkeyed_row_tenants_grant(): void
    {
        $options = array_values(array_filter(
            self::recaudoOptions(),
            fn (array $option): bool => $option['nombre'] === 'Recaudo Transferencias',
        ));

        $this->assertCount(1, $options, 'the sync links an unkeyed row by this exact name');
        $this->assertSame(1, $options[0]['estado']);
        $this->assertSame('tesoreria/recaudos/transferencia/crear', $options[0]['ruta']);
    }

    #[DataProvider('createLandings')]
    public function test_the_option_opens_the_create_page_and_keeps_its_permissions(string $ruta): void
    {
        $this->assertContains($ruta, array_column(self::recaudoOptions(), 'ruta'));

        $base = dirname($ruta);
        $sources = file_get_contents(__DIR__ . '/../../../routes/tesoreria.php')
            . implode('', array_map('file_get_contents', glob(__DIR__ . '/../../../app/Http/Controllers/Tesoreria/*/*.php') ?: []));

        $this->assertStringContainsString("menu:$ruta", $sources, 'the screens must run under the option the menu points at');
        $this->assertStringNotContainsString("menu:$base/buscar", $sources);
        $this->assertStringNotContainsString("checkPermiso(\"r\", \"$base/buscar\")", $sources);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function recaudoOptions(): array
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';

        foreach (MODULO_TESORERIA['menu'] as $menu) {
            if ($menu['llave'] === 'menus.legacy.18') {
                return $menu['opciones'];
            }
        }

        return [];
    }
}
