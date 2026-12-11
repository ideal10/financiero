<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;

final class PredialMenuTest extends TestCase
{
    /**
     * @return list<array<string, mixed>>
     */
    private static function predialOptions(): array
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';

        foreach (MODULO_TESORERIA['menu'] as $menu) {
            if ($menu['llave'] === 'menus.legacy.22') {
                return $menu['opciones'];
            }
        }

        return [];
    }

    public function test_the_predial_menu_has_a_single_enabled_link_to_the_hosted_module(): void
    {
        $enabled = array_values(array_filter(self::predialOptions(), fn (array $option): bool => $option['estado'] === 1));

        $this->assertCount(1, $enabled);
        $this->assertSame('ams-treasury', $enabled[0]['ruta']);
    }

    public function test_the_former_predial_wrapper_link_is_retired_so_existing_databases_stop_showing_it(): void
    {
        $retired = array_values(array_filter(
            self::predialOptions(),
            fn (array $option): bool => $option['llave'] === 'opciones.legacy.178',
        ));

        $this->assertCount(1, $retired);
        $this->assertSame(0, $retired[0]['estado']);
    }
}
