<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;

final class MipgMenuTest extends TestCase
{
    /**
     * @return list<array<string, mixed>>
     */
    private static function enabledProcessOptions(): array
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';

        foreach (MODULO_MIPG['menu'] as $menu) {
            if ($menu['llave'] === 'menus.legacy.39') {
                return array_values(array_filter($menu['opciones'], fn (array $option): bool => $option['estado'] === 1));
            }
        }

        return [];
    }

    public function test_procesos_offers_the_new_publications_and_no_longer_the_spid_agenda(): void
    {
        $names = array_column(self::enabledProcessOptions(), 'nombre', 'llave');

        $this->assertSame('Publicaciones', $names['opciones.legacy.259'] ?? null);
        $this->assertNotContains('Agenda Spid', $names);
        $this->assertNotContains('plan-informacionbuscar', array_column(self::enabledProcessOptions(), 'ruta'));
    }

    public function test_procesos_offers_the_agenda_on_a_route_of_the_module(): void
    {
        $options = array_column(self::enabledProcessOptions(), null, 'llave');
        $routes = (string) file_get_contents(__DIR__ . '/../../../routes/mipg.php');

        $this->assertSame('Agenda', $options['opciones.legacy.257']['nombre'] ?? null);
        // AMS\MenuModule takes the module, and its menu, from the start of the path.
        $this->assertSame('mipg/procesos/agenda', $options['opciones.legacy.257']['ruta']);
        $this->assertStringContainsString("Route::get('mipg/procesos/agenda'", $routes);
    }

    public function test_procesos_offers_a_single_option_for_the_tasks(): void
    {
        $tasks = array_filter(self::enabledProcessOptions(), fn (array $option): bool => $option['ruta'] === 'mipg/procesos/tareas/buscar');

        $this->assertSame(['opciones.legacy.254' => 'Tareas'], array_column($tasks, 'nombre', 'llave'));
        $this->assertNotContains('Asignar Tarea', array_column(self::enabledProcessOptions(), 'nombre'));
    }

    public function test_the_key_less_publicaciones_ideal_option_is_hidden_by_a_tenant_migration(): void
    {
        $migration = (string) file_get_contents(__DIR__ . '/../../../Database/Migraciones/2026_12_14_000076_hide_publicaciones_ideal_option.php');

        $this->assertStringContainsString("UPDATE opciones SET estado = 0", $migration);
        $this->assertStringContainsString("(llave = '' OR llave IS NULL)", $migration);
        $this->assertStringContainsString("ruta_opcion IN ('plan-informacionbuscar', 'plan-informacionbuscar.php')", $migration);
    }
}
