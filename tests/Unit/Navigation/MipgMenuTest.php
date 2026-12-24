<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use AMS\Modules;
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

    public function test_the_only_document_management_is_the_one_of_ams(): void
    {
        self::enabledProcessOptions();
        $menus = array_column(MODULO_MIPG['menu'], null, 'llave');
        $sections = array_column(MODULO_PARAMETRIZACION['menu'], null, 'llave')['menus.legacy.70']['secciones'];

        $this->assertArrayNotHasKey('menus.gestion_documental.1', $menus);
        $this->assertSame(['secciones.gestion_documental.2' => 'Gestión Documental AMS'], array_column($sections, 'nombre', 'llave'));
        $this->assertSame(
            ['Expedientes', 'Archivo Central', 'Préstamos', 'Transferencias', 'Disposición Final', 'Inventario Documental'],
            array_column($menus['menus.gestion_documental.2']['opciones'], 'nombre'),
        );
        $this->assertSame(['Tabla de Retención Documental', 'Ubicaciones de Archivo'], array_column($sections[0]['opciones'], 'nombre'));
        foreach ([...$menus['menus.gestion_documental.2']['opciones'], ...$sections[0]['opciones']] as $option) {
            $this->assertSame(1, $option['estado']);
            $this->assertStringStartsWith('ams-mipg/document_management/', $option['ruta']);
        }
    }

    public function test_a_tenant_migration_hides_the_deleted_document_management(): void
    {
        $migration = (string) file_get_contents(__DIR__ . '/../../../Database/Migraciones/2026_12_24_000113_hide_own_document_management.php');

        foreach (['menus.gestion_documental.1', 'secciones.gestion_documental.1', 'opciones.legacy.448', 'opciones.gestion_documental.8'] as $llave) {
            $this->assertStringContainsString("'{$llave}'", $migration);
        }
        $this->assertStringNotContainsString('gestion_documental.9', $migration);
        $this->assertStringNotContainsString('DROP', $migration);
    }

    public function test_a_tenant_migration_drops_only_the_tables_document_management_created(): void
    {
        $directory = __DIR__ . '/../../../Database/Migraciones/';
        $created = [];
        foreach ((array) glob($directory . '2026_12_22_00010[2-6]_create_gd_*.php') as $file) {
            preg_match_all('/CREATE TABLE IF NOT EXISTS (\w+)/', (string) file_get_contents((string) $file), $matches);
            array_push($created, ...$matches[1]);
        }
        preg_match_all("/^        '(\w+)',$/m", (string) file_get_contents($directory . '2026_12_24_000114_drop_gestion_documental_tables.php'), $dropped);

        $this->assertCount(13, $created);
        $this->assertEqualsCanonicalizing($created, $dropped[1]);
    }

    public function test_meci_opens_the_internal_audit_of_ams(): void
    {
        self::enabledProcessOptions();
        $menu = array_column(MODULO_MIPG['menu'], null, 'llave')['menus.meci.1'];

        $this->assertSame('MECI', $menu['nombre']);
        $this->assertSame([
            'Universo de Auditoría' => 'ams-mipg/internal_audit/units',
            'Plan Anual de Auditoría' => 'ams-mipg/internal_audit/plans',
            'Auditorías' => 'ams-mipg/internal_audit/audits',
            'Planes de Mejoramiento' => 'ams-mipg/internal_audit/improvement_plans',
            'Informes de Ley' => 'ams-mipg/internal_audit/legal_reports',
            'Mis Auditorías' => 'ams-mipg/internal_audit/my_audits',
        ], array_column($menu['opciones'], 'ruta', 'nombre'));
        // The sidebar is the one of Herramientas MIPG.
        $this->assertSame('meci', Modules::sidebarCode('mipg', (string) Modules::amsPath('mipg', 'internal_audit/audits/2026-001')));
    }

    public function test_the_quality_screens_of_ams_are_where_the_old_ones_were(): void
    {
        self::enabledProcessOptions();
        $menus = array_column(MODULO_MIPG['menu'], null, 'llave');
        $settings = array_column(MODULO_PARAMETRIZACION['menu'], null, 'llave')['menus.legacy.70']['opciones'];

        // The names are the ones of the old options, which the sync links by name.
        $this->assertSame('ams-mipg/quality_documents', array_column($menus['menus.legacy.39']['opciones'], 'ruta', 'nombre')['Documentos de Calidad']);
        $this->assertSame([
            'Mapa Procesos' => 'ams-mipg/process_map',
            'Historial de Cambios' => 'ams-mipg/quality_documents/changes',
        ], array_column($menus['menus.legacy.41']['opciones'], 'ruta', 'nombre'));
        $this->assertSame('ams-mipg/quality_document_types', array_column($settings, 'ruta', 'nombre')['Tipo de Documento']);
        $this->assertSame('meci', Modules::sidebarCode('mipg', (string) Modules::amsPath('mipg', 'quality_documents/GFI-50223-PO-001')));
        $this->assertSame('meci', Modules::sidebarCode('mipg', (string) Modules::amsPath('mipg', 'process_map')));
        $this->assertSame('para', Modules::sidebarCode('mipg', (string) Modules::amsPath('mipg', 'quality_document_types')));
    }

    public function test_the_key_less_publicaciones_ideal_option_is_hidden_by_a_tenant_migration(): void
    {
        $migration = (string) file_get_contents(__DIR__ . '/../../../Database/Migraciones/2026_12_14_000076_hide_publicaciones_ideal_option.php');

        $this->assertStringContainsString("UPDATE opciones SET estado = 0", $migration);
        $this->assertStringContainsString("(llave = '' OR llave IS NULL)", $migration);
        $this->assertStringContainsString("ruta_opcion IN ('plan-informacionbuscar', 'plan-informacionbuscar.php')", $migration);
    }
}
