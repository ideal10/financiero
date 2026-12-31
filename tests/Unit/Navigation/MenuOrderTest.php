<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El orden de las opciones en Variables.php es el del proceso, y es el que
 * numera el menú: dos opciones activas con el mismo orden quedarían
 * ordenadas por su nombre y no por el proceso.
 */
final class MenuOrderTest extends TestCase
{
    public function test_no_two_active_entries_of_a_list_share_their_order(): void
    {
        $repeated = [];
        foreach (self::lists() as $list => $items) {
            foreach (array_count_values(array_map(static fn (array $item): int => $item['orden'] ?? 0, $items)) as $order => $times) {
                if ($times > 1 || $order < 1) {
                    $repeated[] = "{$list}: orden {$order}";
                }
            }
        }

        $this->assertSame([], $repeated);
    }

    /** La página se conserva, con los procesos que abre: solo sale del menú. */
    public function test_the_tools_of_administracion_stay_out_of_the_menu(): void
    {
        $routes = array_merge(...array_values(array_map(static fn (array $items): array => array_column($items, 'ruta'), self::lists())));

        $this->assertContains('administracion/reportes/auditoria', $routes);
        $this->assertNotContains('adm-comparacomprobantes-presu', $routes);
    }

    /**
     * @return array<string, array{list<string>}>
     */
    public static function processes(): array
    {
        return [
            'ingresos internos' => [['tesoreria/liquidaciones/ingresos-internos/crear', 'tesoreria/recaudos/ingresos-internos/crear', 'tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/crear']],
            'bienes y servicios' => [['tesoreria/liquidaciones/bienes-servicios/crear', 'tesoreria/recaudos/bienes-servicios/crear']],
            'transferencias' => [['tesoreria/liquidaciones/transferencia/crear', 'tesoreria/recaudos/transferencia/crear', 'tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/crear']],
            'otros tributos' => [['tesoreria/ingresos/otros-recaudos/crear', 'tesoreria/recaudos/recibos-caja/crear', 'tesoreria/recaudos/reversion-otros-tributos/crear']],
            'por clasificar' => [['tesoreria/recaudos/por-clasificar/crear', 'tesoreria/recaudos/identificar/crear']],
            'proyecto' => [['planeacion/procesos/solicitud-proyecto/crear', 'planeacion/procesos/certificado-proyecto/crear']],
            'ciclo presupuestal' => [['presupuesto/procesos/solicitud-cdp/crear', 'presupuesto/procesos/cdp/menu', 'presupuesto/procesos/registro-contrato/crear', 'presupuesto/procesos/registro-presupuestal/menu']],
            // Parámetros escoge entre las variables de pago y los parafiscales que ya existen.
            'configuración de la nómina' => [['parametrizacion/nomina/generales/buscar', 'parametrizacion/nomina/periodos/buscar', 'parametrizacion/nomina/nivel-salarial/buscar', 'parametrizacion/nomina/pagos/buscar', 'parametrizacion/nomina/parafiscales/buscar', 'parametrizacion/nomina/descuentos/buscar', 'parametrizacion/nomina/parametros', 'parametrizacion/nomina/normas/buscar']],
            'plan de adquisiciones' => [['almacen/movimientos/solicitud-paa/buscar', 'almacen/movimientos/aprobar-solicitud-paa/buscar']],
        ];
    }

    /**
     * @param  list<string>  $steps
     */
    #[DataProvider('processes')]
    public function test_each_step_of_a_process_follows_the_one_before(array $steps): void
    {
        foreach (self::lists() as $items) {
            usort($items, static fn (array $a, array $b): int => ($a['orden'] ?? 0) <=> ($b['orden'] ?? 0));
            $start = array_search($steps[0], array_column($items, 'ruta'), true);
            if ($start !== false) {
                $this->assertSame($steps, array_slice(array_column($items, 'ruta'), $start, count($steps)));

                return;
            }
        }

        $this->fail("El menú ya no tiene {$steps[0]}");
    }

    /**
     * Cada lista que el menú muestra junta: los menús de un módulo, las
     * opciones y secciones de un menú y las opciones de una sección.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private static function lists(): array
    {
        require_once __DIR__.'/../../../Librerias/services/Navegacion/Utiles/Variables.php';

        $active = static fn (array $items): array => array_values(array_filter($items, static fn (array $item): bool => $item['estado'] === 1));
        $lists = [];
        foreach ($active(MODULOS) as $module) {
            $levels = $active($module['menu'] ?? []);
            $lists[$module['nombre']] = $levels;
            foreach ($levels as $level) {
                $sections = $active($level['secciones'] ?? []);
                $name = "{$module['nombre']} > {$level['nombre']}";
                /* Con 'ruta' en todas, array_column() no corre las posiciones. */
                $lists[$name] = array_map(static fn (array $item): array => $item + ['ruta' => ''], [...$active($level['opciones'] ?? []), ...$sections]);
                foreach ($sections as $section) {
                    $lists["{$name} > {$section['nombre']}"] = $active($section['opciones'] ?? []);
                }
            }
        }

        return $lists;
    }
}
