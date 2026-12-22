<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReporteFuentes;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\ReportePac\FiltrosReportePac;

/**
 * Lee el reporte por fuente de recursos con los movimientos de las
 * ejecuciones de ingresos y de gastos, para que digan lo mismo. Reemplaza
 * presupuesto_ccpet/reporte_fuentes/models/reporte_model.php.
 *
 * Como la legacy (cada punto con su prueba):
 * - una fila por fuente y vigencia del gasto, en orden de código;
 * - la fuente es lo que va antes del primer `_`;
 * - el inicial es de los años completos del rango; lo demás, de sus fechas;
 * - suma todas las bases de la red.
 *
 * Diferencias deliberadas (ver docs/es/presupuesto/reporte-fuentes.md):
 * - las reducciones de ingresos y de gastos van en su columna: la legacy las
 *   traía cruzadas;
 * - los pagos no cuentan egresos anulados ni reversados, ni órdenes de otra
 *   vigencia;
 * - los recaudos y los pagos también suman todas las bases de la red.
 */
final readonly class ReporteFuentesQuery
{
    public const string SIN_FUENTE = 'Sin fuente registrada';

    private EjecucionIngresosQuery $ingresos;

    private EjecucionGastosQuery $gastos;

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
        $this->ingresos = new EjecucionIngresosQuery($propia, $bases);
        $this->gastos = new EjecucionGastosQuery($propia, $bases);
    }

    /**
     * Las listas de los filtros.
     *
     * @return array{vigencias_gasto: list<array{codigo: string, nombre: string}>, fuentes: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        $lista = static fn (array $nombres): array => array_map(
            static fn (int|string $codigo, string $nombre): array => ['codigo' => (string) $codigo, 'nombre' => $nombre],
            array_keys($nombres),
            array_values($nombres),
        );

        return ['vigencias_gasto' => $lista($this->vigencias()), 'fuentes' => $lista($this->fuentes())];
    }

    public function reporte(FiltrosReportePac $filtros): ReporteFuentes
    {
        $ingresos = [];
        $gastos = [];
        $sinLeer = [];
        $elegida = static fn (string $fuente, string $vigencia): bool => ($filtros->fuentes === [] || in_array($fuente, $filtros->fuentes, true))
            && ($filtros->vigenciasGasto === [] || in_array($vigencia, $filtros->vigenciasGasto, true));

        foreach ($this->bases as $base) {
            try {
                $db = $base->conexion();
            } catch (InvalidModificacion) {
                $sinLeer[] = $base->codigo.' - '.$base->nombre;

                continue;
            }
            // Las ejecuciones leen las vigencias de los dos extremos: año por año entran también los del medio.
            foreach (self::anios($filtros) as [$inicial, $final]) {
                foreach ($this->ingresos->movimientos($db, new FiltrosIngresos($inicial, $final)) as $movimiento) {
                    $fuente = self::codigo($movimiento->fuente);
                    if ($elegida($fuente, $movimiento->vigenciaGasto)) {
                        $ingresos[$fuente][$movimiento->vigenciaGasto] = ($ingresos[$fuente][$movimiento->vigenciaGasto] ?? new ValoresIngresos())->mas($movimiento->valores());
                    }
                }
                foreach ($this->gastos->movimientos($db, new FiltrosEjecucion($inicial, $final)) as $movimiento) {
                    $fuente = self::codigo($movimiento->fuente);
                    if ($elegida($fuente, $movimiento->vigenciaGasto)) {
                        $gastos[$fuente][$movimiento->vigenciaGasto] = ($gastos[$fuente][$movimiento->vigenciaGasto] ?? new ValoresEjecucion())->con($movimiento->columna, $movimiento->valor);
                    }
                }
            }
        }

        return new ReporteFuentes($filtros, $this->filas($ingresos, $gastos), $this->vigencias(), $sinLeer);
    }

    /**
     * @param  array<int|string, array<int|string, ValoresIngresos>>  $ingresos  por fuente y vigencia del gasto
     * @param  array<int|string, array<int|string, ValoresEjecucion>>  $gastos
     * @return list<FilaFuente>
     */
    private function filas(array $ingresos, array $gastos): array
    {
        $nombres = $this->fuentes();
        $vigencias = $this->vigencias();
        $codigos = array_map(strval(...), array_keys($ingresos + $gastos));
        // Lo que no tiene fuente, al final.
        usort($codigos, fn (string $a, string $b): int => ($a === '') <=> ($b === '') ?: strcmp($a, $b));

        $filas = [];
        foreach ($codigos as $fuente) {
            $deLaFuente = ($ingresos[$fuente] ?? []) + ($gastos[$fuente] ?? []);
            ksort($deLaFuente, SORT_STRING);
            foreach (array_keys($deLaFuente) as $vigencia) {
                $fila = new FilaFuente(
                    $fuente,
                    $fuente === '' ? self::SIN_FUENTE : ($nombres[$fuente] ?? ''),
                    (string) $vigencia,
                    $vigencias[$vigencia] ?? '',
                    $ingresos[$fuente][$vigencia] ?? new ValoresIngresos(),
                    $gastos[$fuente][$vigencia] ?? new ValoresEjecucion(),
                );
                if (! $fila->vacia()) {
                    $filas[] = $fila;
                }
            }
        }

        return $filas;
    }

    /**
     * El rango partido por años.
     *
     * @return list<array{string, string}>
     */
    private static function anios(FiltrosReportePac $filtros): array
    {
        return array_map(
            static fn (int $anio): array => [max($filtros->fechaInicial, $anio.'-01-01'), min($filtros->fechaFinal, $anio.'-12-31')],
            range((int) substr($filtros->fechaInicial, 0, 4), (int) substr($filtros->fechaFinal, 0, 4)),
        );
    }

    private static function codigo(string $fuente): string
    {
        return explode('_', trim($fuente))[0];
    }

    /**
     * El nombre de cada fuente sin sufijo, en orden de código: el suyo o, si
     * solo existe con sufijo, el de la primera.
     *
     * @return array<int|string, string>
     */
    private function fuentes(): array
    {
        $nombres = $this->ingresos->nombresFuentes();
        ksort($nombres, SORT_STRING);
        $fuentes = [];
        foreach ($nombres as $codigo => $nombre) {
            $fuentes[self::codigo((string) $codigo)] ??= $nombre;
        }

        return $fuentes;
    }

    /**
     * @return array<int|string, string>  el nombre de cada vigencia del gasto
     */
    private function vigencias(): array
    {
        return $this->propia->table('ccpet_vigenciadelgasto')->orderBy('codigo')->pluck('nombre', 'codigo')->all();
    }
}
