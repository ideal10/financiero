<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Tablero;

use Illuminate\Database\Connection;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdpQuery;
use Modules\Presupuesto\ConsolidadoCdp\FilaConsolidadoCdp;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FilaConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\ObligacionPendiente;
use Modules\Presupuesto\ConsolidadoRp\PagoSinRp;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentesQuery;

/**
 * Lee el tablero presupuestal. No tiene cálculos propios: suma los
 * movimientos de las ejecuciones de gastos y de ingresos, y los saldos de los
 * reportes de compromisos y de disponibilidades, para que cada gráfica diga
 * lo mismo que el reporte que abre.
 */
final readonly class TableroQuery
{
    /** Los años que se comparan, con el del rango. */
    private const int ANIOS = 4;

    private EjecucionGastosQuery $gastos;

    private EjecucionIngresosQuery $ingresos;

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
        $this->gastos = new EjecucionGastosQuery($propia, $bases);
        $this->ingresos = new EjecucionIngresosQuery($propia, $bases);
    }

    /**
     * Las listas de los filtros.
     *
     * @return array{dependencias: list<array{codigo: string, nombre: string}>, vigencias_gasto: list<array{codigo: string, nombre: string}>, fuentes: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        $dependencias = $this->dependencias($this->abiertas()['bases']);

        return [
            'dependencias' => array_map(
                static fn (int|string $codigo, string $nombre): array => ['codigo' => (string) $codigo, 'nombre' => $nombre],
                array_keys($dependencias),
                array_values($dependencias),
            ),
            ...(new ReporteFuentesQuery($this->propia, $this->bases))->opciones(),
        ];
    }

    public function tablero(FiltrosTablero $filtros): Tablero
    {
        ['bases' => $bases, 'sin_leer' => $sinLeer] = $this->abiertas();
        $gastos = $this->movimientosGastos($bases, $filtros, $filtros->fechaInicial, $filtros->fechaFinal);
        $proyectos = [];
        foreach ($bases as [, $db]) {
            $proyectos += $this->gastos->proyectos($db, [(string) $filtros->anio()]);
        }
        $compromisos = array_map(static fn (array $base): ConsolidadoRp => (new ConsolidadoRpQuery($base[1]))->consolidado($filtros->consolidado()), $bases);
        $listas = (new ReporteFuentesQuery($this->propia, $this->bases))->opciones();
        [$inicialAnterior, $finalAnterior] = $filtros->rangoEn($filtros->anio() - 1);

        return new Tablero(
            $filtros,
            $gastos,
            $this->movimientosIngresos($bases, $filtros, $filtros->fechaInicial, $filtros->fechaFinal),
            $this->mensual($bases, $filtros),
            $this->rps($bases, $compromisos, $filtros),
            $this->cdps($bases, $filtros),
            self::pagosSinRp($compromisos, $filtros),
            $this->gastos->catalogo($proyectos),
            $this->dependencias($bases),
            array_column($listas['fuentes'], 'nombre', 'codigo'),
            $sinLeer,
            $this->movimientosIngresos($bases, $filtros, $inicialAnterior, $finalAnterior),
            array_map(static fn (ConsolidadoRp $consolidado): array => array_values(array_filter(
                $consolidado->filas,
                static fn (FilaConsolidadoRp $fila): bool => self::incluyeFuente($filtros, $fila->fuente),
            )), $compromisos),
            $this->porPagar($bases, $compromisos, $filtros),
            array_map(static fn (array $cuenta): string => $cuenta['nombre'], $this->ingresos->catalogo()->cuentas),
            array_column($listas['vigencias_gasto'], 'nombre', 'codigo'),
        );
    }

    /**
     * Los últimos años con movimientos, del más viejo al del rango: el
     * recaudo de cada mes (los años anteriores, hasta diciembre) y lo
     * comprometido por tipo de gasto en los mismos días de cada año.
     *
     * @return list<array{anio: int, recaudos: list<?float>, compromisos: array<string, float>}>
     */
    public function historico(FiltrosTablero $filtros): array
    {
        $bases = $this->abiertas()['bases'];
        $anios = [];
        foreach (range($filtros->anio() - self::ANIOS + 1, $filtros->anio()) as $anio) {
            [$inicial, $final] = $filtros->rangoEn($anio);
            $recaudos = array_fill(0, 12, null);
            foreach (MesesEjecucion::entre($inicial, $anio === $filtros->anio() ? $final : $anio.'-12-31') as $mes) {
                $recaudos[(int) substr($mes['mes'], 5) - 1] = self::recaudo($this->movimientosIngresos($bases, $filtros, $mes['fecha_inicial'], $mes['fecha_final']));
            }
            $compromisos = Tablero::compromisosPorTipo($this->movimientosGastos($bases, $filtros, $inicial, $final));
            if ($anio === $filtros->anio() || array_filter([...$recaudos, ...array_values($compromisos)], static fn (?float $valor): bool => $valor !== null && $valor != 0.0) !== []) {
                $anios[] = ['anio' => $anio, 'recaudos' => $recaudos, 'compromisos' => $compromisos];
            }
        }

        return $anios;
    }

    /**
     * Lo acumulado al final de cada mes. Se lee desde la fecha inicial hasta
     * cada corte, y no mes por mes: en inversión la ejecución solo resta la
     * reversión de un documento expedido en el mismo rango, así que la suma
     * de los meses no daría el total.
     *
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @return list<array{mes: string, recaudo: float, disponibilidades: float, compromisos: float, obligado: float, pagos: float}>
     */
    private function mensual(array $bases, FiltrosTablero $filtros): array
    {
        $meses = [];
        $recaudo = 0.0;
        foreach (MesesEjecucion::entre($filtros->fechaInicial, $filtros->fechaFinal) as $mes) {
            $recaudo += self::recaudo($this->movimientosIngresos($bases, $filtros, $mes['fecha_inicial'], $mes['fecha_final']));
            $columnas = ['cdp' => 0.0, 'rp' => 0.0, 'cxp' => 0.0, 'egreso' => 0.0];
            foreach ($this->movimientosGastos($bases, $filtros, $filtros->fechaInicial, $mes['fecha_final']) as $movimiento) {
                if (isset($columnas[$movimiento->columna])) {
                    $columnas[$movimiento->columna] += $movimiento->valor;
                }
            }
            $meses[] = [
                'mes' => $mes['nombre'],
                'recaudo' => round($recaudo, 2),
                'disponibilidades' => round($columnas['cdp'], 2),
                'compromisos' => round($columnas['rp'], 2),
                'obligado' => round($columnas['cxp'], 2),
                'pagos' => round($columnas['egreso'], 2),
            ];
        }

        return $meses;
    }

    /**
     * Los RP del rango con saldo por obligar, el más viejo primero.
     *
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @param  list<ConsolidadoRp>  $compromisos  el de cada base
     * @return list<DocumentoPendiente>
     */
    private function rps(array $bases, array $compromisos, FiltrosTablero $filtros): array
    {
        return $this->pendientes($bases, $filtros, array_map(static fn (ConsolidadoRp $consolidado): array => array_map(
            static fn (FilaConsolidadoRp $fila): array => [$fila->rp, $fila->vigencia, $fila->fecha, $fila->documento, $fila->tercero, $fila->objeto, $fila->fuente, $fila->compromiso, $fila->obligacion],
            $consolidado->filas,
        ), $compromisos));
    }

    /**
     * Los RP del rango con algo obligado sin pagar, el más viejo primero.
     *
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @param  list<ConsolidadoRp>  $compromisos  el de cada base
     * @return list<DocumentoPendiente>
     */
    private function porPagar(array $bases, array $compromisos, FiltrosTablero $filtros): array
    {
        return $this->pendientes($bases, $filtros, array_map(static fn (ConsolidadoRp $consolidado): array => array_map(
            static fn (FilaConsolidadoRp $fila): array => [$fila->rp, $fila->vigencia, $fila->fecha, $fila->documento, $fila->tercero, $fila->objeto, $fila->fuente, $fila->obligacion, $fila->pago],
            $consolidado->filas,
        ), $compromisos), array_map(static fn (array $base): array => (new ConsolidadoRpQuery($base[1]))->obligacionesPendientes($filtros->consolidado()), $bases));
    }

    /**
     * Los CDP del rango con saldo por comprometer, el más viejo primero.
     *
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @return list<DocumentoPendiente>
     */
    private function cdps(array $bases, FiltrosTablero $filtros): array
    {
        return $this->pendientes($bases, $filtros, array_map(static fn (array $base): array => array_map(
            static fn (FilaConsolidadoCdp $fila): array => [$fila->cdp, $fila->vigencia, $fila->fecha, '', $fila->solicitante, $fila->objeto, $fila->fuente, $fila->disponibilidad, $fila->compromiso],
            (new ConsolidadoCdpQuery($base[1]))->consolidado($filtros->consolidado())->filas,
        ), $bases));
    }

    /**
     * Junta los rubros de cada documento y deja los que tienen saldo.
     *
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @param  list<list<array{string, string, string, string, string, string, string, float, float}>>  $filas  las de cada base
     * @param  list<array<string, list<ObligacionPendiente>>>  $obligaciones  las de cada base, por "vigencia|número"
     * @return list<DocumentoPendiente>
     */
    private function pendientes(array $bases, FiltrosTablero $filtros, array $filas, array $obligaciones = []): array
    {
        $documentos = [];
        foreach ($bases as $posicion => [$base, $db]) {
            $sumas = [];
            foreach ($filas[$posicion] as [$numero, $vigencia, $fecha, $documento, $tercero, $objeto, $fuente, $valor, $ejecutado]) {
                if (! self::incluyeFuente($filtros, $fuente)) {
                    continue;
                }
                $suma = $sumas[$vigencia.'|'.$numero] ?? [$numero, $vigencia, $fecha, $documento, $tercero, $objeto, 0.0, 0.0];
                $suma[6] += $valor;
                $suma[7] += $ejecutado;
                $sumas[$vigencia.'|'.$numero] = $suma;
            }
            foreach ($sumas as [$numero, $vigencia, $fecha, $documento, $tercero, $objeto, $valor, $ejecutado]) {
                $pendiente = new DocumentoPendiente(
                    $numero,
                    $vigencia,
                    $fecha,
                    DocumentoPendiente::edad($fecha, $filtros->fechaFinal),
                    $documento,
                    $tercero,
                    $objeto,
                    round($valor, 2),
                    round($ejecutado, 2),
                    $db === $this->propia ? '' : $base->nombre,
                    $obligaciones[$posicion][$vigencia.'|'.$numero] ?? [],
                );
                if ($pendiente->saldo() > 0) {
                    $documentos[] = $pendiente;
                }
            }
        }
        usort($documentos, static fn (DocumentoPendiente $uno, DocumentoPendiente $otro): int => $otro->dias <=> $uno->dias ?: $otro->saldo() <=> $uno->saldo());

        return $documentos;
    }

    /** Los reportes de compromisos y de disponibilidades no filtran por fuente: se hace aquí. */
    private static function incluyeFuente(FiltrosTablero $filtros, string $fuente): bool
    {
        return $filtros->fuentes === [] || in_array(FiltrosTablero::fuente($fuente), $filtros->fuentes, true);
    }

    /**
     * Los egresos que no llevan a un RP con rubros. No se sabe de qué
     * dependencia o fuente son, así que solo se cuentan sin filtros.
     *
     * @param  list<ConsolidadoRp>  $compromisos
     * @return array{cantidad: int, valor: float}
     */
    private static function pagosSinRp(array $compromisos, FiltrosTablero $filtros): array
    {
        $pagos = $filtros->sinFiltros() ? array_merge(...array_map(static fn (ConsolidadoRp $consolidado): array => $consolidado->pagosSinRp, $compromisos)) : [];

        return ['cantidad' => count($pagos), 'valor' => round(array_sum(array_map(static fn (PagoSinRp $pago): float => $pago->valor, $pagos)), 2)];
    }

    /**
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @return list<Movimiento>
     */
    private function movimientosGastos(array $bases, FiltrosTablero $filtros, string $inicial, string $final): array
    {
        $movimientos = [];
        foreach ($bases as [$base, $db]) {
            foreach ($this->gastos->movimientos($db, new FiltrosEjecucion($inicial, $final), $base->codigo) as $movimiento) {
                if ($filtros->incluye($movimiento->seccion, $movimiento->fuente, $movimiento->vigenciaGasto)) {
                    $movimientos[] = $movimiento;
                }
            }
        }

        return $movimientos;
    }

    /**
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @return list<MovimientoIngreso>
     */
    private function movimientosIngresos(array $bases, FiltrosTablero $filtros, string $inicial, string $final): array
    {
        $movimientos = [];
        foreach ($bases as [$base, $db]) {
            foreach ($this->ingresos->movimientos($db, new FiltrosIngresos($inicial, $final), $base->codigo) as $movimiento) {
                if ($filtros->incluye($movimiento->seccion, $movimiento->fuente, $movimiento->vigenciaGasto)) {
                    $movimientos[] = $movimiento;
                }
            }
        }

        return $movimientos;
    }

    /**
     * @param  list<MovimientoIngreso>  $movimientos
     */
    private static function recaudo(array $movimientos): float
    {
        $recaudo = 0.0;
        foreach ($movimientos as $movimiento) {
            $recaudo += $movimiento->columna === 'recaudo' ? $movimiento->valor : 0.0;
        }

        return round($recaudo, 2);
    }

    /**
     * @return array{bases: list<array{SeccionRed, Connection}>, sin_leer: list<string>}
     */
    private function abiertas(): array
    {
        $bases = [];
        $sinLeer = [];
        foreach ($this->bases as $base) {
            try {
                $bases[] = [$base, $base->conexion()];
            } catch (InvalidModificacion) {
                $sinLeer[] = $base->codigo.' - '.$base->nombre;
            }
        }

        return ['bases' => $bases, 'sin_leer' => $sinLeer];
    }

    /**
     * Las dependencias activas de la red, por código. El código va como está
     * guardado: así lo tienen los movimientos.
     *
     * @param  list<array{SeccionRed, Connection}>  $bases
     * @return array<int|string, string>
     */
    private function dependencias(array $bases): array
    {
        $nombres = [];
        foreach ($bases as [, $db]) {
            $nombres += $db->table('pptoseccion_presupuestal')->where('estado', 'S')
                ->groupBy('id_seccion_presupuestal')->orderBy('id_seccion_presupuestal')
                ->selectRaw('id_seccion_presupuestal AS codigo, MIN(nombre) AS nombre')->pluck('nombre', 'codigo')->all();
        }

        return $nombres;
    }
}
