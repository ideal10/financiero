<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Tablero;

use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;

/**
 * Las tablas de análisis del tablero: el detalle que no cabe en una gráfica.
 * Salen de los mismos movimientos y compromisos que las gráficas, así que
 * suman lo mismo. Cada método es una tabla (ver
 * docs/es/presupuesto/tablero-presupuestal.md).
 */
final readonly class TablasTablero
{
    /** Hasta dónde se agrupan las cuentas: `1.1.01.02.200` es industria y comercio; más abajo es demasiado detalle. */
    private const int NIVEL = 5;

    public function __construct(private Tablero $tablero)
    {
    }

    /**
     * Lo que pasó en cada mes: la diferencia entre lo acumulado al final de
     * ese mes y del anterior. Así los meses suman el total.
     *
     * @return list<array{mes: string, recaudo: float, disponibilidades: float, compromisos: float, obligado: float, pagos: float}>
     */
    public function meses(): array
    {
        $filas = [];
        $anterior = [];
        foreach ($this->tablero->mensual as $mes) {
            $fila = ['mes' => $mes['mes']];
            foreach (['recaudo', 'disponibilidades', 'compromisos', 'obligado', 'pagos'] as $campo) {
                $fila[$campo] = self::redondo($mes[$campo] - ($anterior[$campo] ?? 0.0));
            }
            $filas[] = $fila;
            $anterior = $mes;
        }

        return $filas;
    }

    /**
     * El recaudo de cada concepto y el de los mismos días del año anterior,
     * en orden de código.
     *
     * @return list<array{codigo: string, nombre: string, presupuesto: float, recaudo: float, anterior: float}>
     */
    public function ingresos(): array
    {
        $actual = self::sumarIngresos($this->tablero->ingresos);
        $anterior = self::sumarIngresos($this->tablero->ingresosAnterior);
        $filas = [];
        foreach (self::codigos($actual + $anterior) as $codigo) {
            $valores = ($actual[$codigo] ?? new ValoresIngresos())->completos();
            $fila = [
                'presupuesto' => $valores['definitivo'],
                'recaudo' => $valores['recaudo'],
                'anterior' => ($anterior[$codigo] ?? new ValoresIngresos())->completos()['recaudo'],
            ];
            if (self::conValor($fila)) {
                $filas[] = ['codigo' => $codigo, 'nombre' => $this->tablero->cuentasIngreso[$codigo] ?? '', ...$fila];
            }
        }

        return $filas;
    }

    /**
     * La ejecución de cada concepto de funcionamiento, deuda y operación
     * comercial, en orden de código. La inversión no trae cuenta: su detalle
     * es el de los proyectos.
     *
     * @return list<array{codigo: string, nombre: string, definitivo: float, disponibilidades: float, compromisos: float, obligado: float, pagos: float}>
     */
    public function gastos(): array
    {
        return $this->ejecucion(
            static fn (Movimiento $movimiento): ?string => $movimiento->clase === Movimiento::INVERSION ? null : self::concepto($movimiento->cuenta),
            fn (string $codigo): string => $this->tablero->catalogo->nombreCuenta($codigo),
        );
    }

    /**
     * La ejecución de cada vigencia del gasto: la actual, las reservas, las
     * vigencias futuras y las expiradas.
     *
     * @return list<array{codigo: string, nombre: string, definitivo: float, disponibilidades: float, compromisos: float, obligado: float, pagos: float}>
     */
    public function vigencias(): array
    {
        return $this->ejecucion(
            static fn (Movimiento $movimiento): string => trim($movimiento->vigenciaGasto),
            fn (string $codigo): string => $this->tablero->vigenciasGasto[$codigo] ?? '',
        );
    }

    /**
     * Los rubros con saldo por disponer, de mayor a menor: al final quedan
     * los que tienen más disponibilidades que presupuesto.
     *
     * @return list<array{codigo: string, nombre: string, bpin: string, dependencia: string, fuente: string, vigencia_gasto: string, medio_pago: string, definitivo: float, disponibilidades: float, saldo: float}>
     */
    public function rubros(): array
    {
        $rubros = [];
        $valores = [];
        foreach ($this->tablero->gastos as $movimiento) {
            $llave = $movimiento->llave();
            $rubros[$llave] ??= $movimiento;
            $valores[$llave] = ($valores[$llave] ?? new ValoresEjecucion())->con($movimiento->columna, $movimiento->valor);
        }
        $catalogo = $this->tablero->catalogo;
        $filas = [];
        foreach ($rubros as $llave => $rubro) {
            if ($valores[$llave]->saldo() == 0.0) {
                continue;
            }
            $inversion = $rubro->clase === Movimiento::INVERSION;
            $filas[] = [
                'codigo' => $inversion ? $rubro->programatico : $rubro->cuenta,
                'nombre' => $inversion ? self::proyecto($catalogo, trim($rubro->bpim)) : $catalogo->nombreCuenta($rubro->cuenta),
                'bpin' => trim($rubro->bpim),
                'dependencia' => $this->tablero->dependencias[$rubro->seccion] ?? $rubro->seccion,
                'fuente' => trim($rubro->fuente),
                'vigencia_gasto' => $this->tablero->vigenciasGasto[$rubro->vigenciaGasto] ?? $rubro->vigenciaGasto,
                'medio_pago' => $rubro->medioPago,
                'definitivo' => $valores[$llave]->definitivo(),
                'disponibilidades' => $valores[$llave]->cdp,
                'saldo' => $valores[$llave]->saldo(),
            ];
        }
        usort($filas, static fn (array $uno, array $otro): int => $otro['saldo'] <=> $uno['saldo']);

        return $filas;
    }

    /**
     * Cómo cerraría cada fuente si el año terminara en la fecha final: lo que
     * queda del recaudo después de pagar, y si alcanza para las cuentas por
     * pagar (obligado sin pagar) y las reservas (comprometido sin obligar).
     * Primero, las que más les falta.
     *
     * @return list<array{codigo: string, nombre: string, recaudo: float, pagos: float, saldo: float, por_pagar: float, reservas: float, resultado: float}>
     */
    public function cierre(): array
    {
        $filas = [];
        foreach ($this->tablero->porFuente() as $fuente) {
            $fila = [
                'recaudo' => $fuente['recaudo'],
                'pagos' => $fuente['pagos'],
                'saldo' => self::redondo($fuente['recaudo'] - $fuente['pagos']),
                'por_pagar' => self::redondo($fuente['obligado'] - $fuente['pagos']),
                'reservas' => self::redondo($fuente['compromisos'] - $fuente['obligado']),
                'resultado' => self::redondo($fuente['recaudo'] - $fuente['compromisos']),
            ];
            if (self::conValor($fila)) {
                $filas[] = ['codigo' => $fuente['codigo'], 'nombre' => $fuente['nombre'], ...$fila];
            }
        }
        usort($filas, static fn (array $una, array $otra): int => $una['resultado'] <=> $otra['resultado']);

        return $filas;
    }

    /**
     * Lo comprometido con cada tercero en el rango, de mayor a menor.
     *
     * @return list<array{documento: string, nombre: string, cantidad: int, compromisos: float, obligado: float, pagos: float}>
     */
    public function terceros(): array
    {
        $terceros = [];
        $rps = [];
        foreach ($this->tablero->compromisos as $base => $filas) {
            foreach ($filas as $fila) {
                $tercero = $terceros[$fila->documento] ?? [
                    'documento' => $fila->documento,
                    'nombre' => $fila->tercero !== '' ? $fila->tercero : 'Sin nombre registrado',
                    'cantidad' => 0,
                    'compromisos' => 0.0,
                    'obligado' => 0.0,
                    'pagos' => 0.0,
                ];
                $tercero['compromisos'] = self::redondo($tercero['compromisos'] + $fila->compromiso);
                $tercero['obligado'] = self::redondo($tercero['obligado'] + $fila->obligacion);
                $tercero['pagos'] = self::redondo($tercero['pagos'] + $fila->pago);
                $terceros[$fila->documento] = $tercero;
                $rps[$fila->documento]["{$base}|{$fila->vigencia}|{$fila->rp}"] = true;
            }
        }
        $lista = [];
        foreach ($terceros as $documento => $tercero) {
            // Un RP reversado del todo queda en cero: no se contrató nada.
            if (self::conValor([$tercero['compromisos'], $tercero['obligado'], $tercero['pagos']])) {
                $lista[] = ['cantidad' => count($rps[$documento])] + $tercero;
            }
        }
        usort($lista, static fn (array $uno, array $otro): int => $otro['compromisos'] <=> $uno['compromisos']);

        return $lista;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function toArray(): array
    {
        return [
            'meses' => $this->meses(),
            'ingresos' => $this->ingresos(),
            'gastos' => $this->gastos(),
            'vigencias' => $this->vigencias(),
            'rubros' => $this->rubros(),
            'cierre' => $this->cierre(),
            'terceros' => $this->terceros(),
            'por_pagar' => array_map(static fn (DocumentoPendiente $documento): array => $documento->toArray(), $this->tablero->porPagar),
        ];
    }

    /**
     * @param  callable(Movimiento): ?string  $clave  null deja fuera el movimiento
     * @param  callable(string): string  $nombre
     * @return list<array{codigo: string, nombre: string, definitivo: float, disponibilidades: float, compromisos: float, obligado: float, pagos: float}>
     */
    private function ejecucion(callable $clave, callable $nombre): array
    {
        $sumas = $this->tablero->sumarGastos($clave);
        $filas = [];
        foreach (self::codigos($sumas) as $codigo) {
            $valores = $sumas[$codigo];
            $fila = ['definitivo' => $valores->definitivo(), 'disponibilidades' => $valores->cdp, 'compromisos' => $valores->rp, 'obligado' => $valores->cxp, 'pagos' => $valores->egreso];
            if (self::conValor($fila)) {
                $filas[] = ['codigo' => $codigo, 'nombre' => $nombre($codigo), ...$fila];
            }
        }

        return $filas;
    }

    /**
     * @param  list<MovimientoIngreso>  $movimientos
     * @return array<int|string, ValoresIngresos>
     */
    private static function sumarIngresos(array $movimientos): array
    {
        $sumas = [];
        foreach ($movimientos as $movimiento) {
            $concepto = self::concepto($movimiento->cuenta);
            $sumas[$concepto] = ($sumas[$concepto] ?? new ValoresIngresos())->mas($movimiento->valores());
        }

        return $sumas;
    }

    /** La cuenta mayor de una cuenta, sin su auxiliar. */
    private static function concepto(string $cuenta): string
    {
        return implode('.', array_slice(explode('.', explode('-', $cuenta)[0]), 0, self::NIVEL));
    }

    private static function proyecto(CatalogoEjecucion $catalogo, string $bpin): string
    {
        return $bpin === '' ? 'Sin BPIN registrado' : trim($catalogo->nombreProyecto($bpin));
    }

    /**
     * @param  array<int|string, mixed>  $sumas
     * @return list<string>
     */
    private static function codigos(array $sumas): array
    {
        $codigos = array_map(strval(...), array_keys($sumas));
        sort($codigos, SORT_STRING);

        return $codigos;
    }

    /**
     * @param  array<int|string, float>  $valores
     */
    private static function conValor(array $valores): bool
    {
        return array_filter($valores, static fn (float $valor): bool => $valor != 0.0) !== [];
    }

    /** A dos decimales, sin el -0.0 que deja una resta. */
    private static function redondo(float $valor): float
    {
        return round($valor, 2) + 0.0;
    }
}
