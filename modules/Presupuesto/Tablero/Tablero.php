<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Tablero;

use Modules\Presupuesto\ConsolidadoRp\FilaConsolidadoRp;
use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;

/**
 * Los datos de las gráficas del tablero presupuestal, sumados de los
 * movimientos de las ejecuciones de gastos y de ingresos ya filtrados. Cada
 * método es una gráfica (ver docs/es/presupuesto/tablero-presupuestal.md).
 */
final readonly class Tablero
{
    public const string TITULO = 'Tablero presupuestal';

    /** Lo que no es inversión va en su tipo de gasto, porque no tiene sector. */
    private const array TIPOS = ['2.1' => 'Funcionamiento', '2.2' => 'Servicio de la deuda', '2.3' => 'Inversión', '2.4' => 'Gastos de operación comercial'];

    /**
     * @param  list<Movimiento>  $gastos
     * @param  list<MovimientoIngreso>  $ingresos
     * @param  list<array{mes: string, recaudo: float, disponibilidades: float, compromisos: float, obligado: float, pagos: float}>  $mensual  lo acumulado al final de cada mes
     * @param  list<DocumentoPendiente>  $rps  los que tienen saldo por obligar
     * @param  list<DocumentoPendiente>  $cdps  los que tienen saldo por comprometer
     * @param  array{cantidad: int, valor: float}  $pagosSinRp
     * @param  array<int|string, string>  $dependencias  el nombre de cada una
     * @param  array<int|string, string>  $fuentes  el nombre de cada fuente sin sufijo
     * @param  list<string>  $sinLeer  las bases de la red que no abrieron
     * @param  list<MovimientoIngreso>  $ingresosAnterior  los de los mismos días del año anterior
     * @param  list<list<FilaConsolidadoRp>>  $compromisos  el reporte de compromisos de cada base
     * @param  list<DocumentoPendiente>  $porPagar  los RP con algo obligado sin pagar
     * @param  array<int|string, string>  $cuentasIngreso  el nombre de cada cuenta de ingresos
     * @param  array<int|string, string>  $vigenciasGasto  el nombre de cada vigencia del gasto
     */
    public function __construct(
        public FiltrosTablero $filtros,
        public array $gastos,
        public array $ingresos,
        public array $mensual,
        public array $rps,
        public array $cdps,
        public array $pagosSinRp,
        public CatalogoEjecucion $catalogo,
        public array $dependencias,
        public array $fuentes,
        public array $sinLeer = [],
        public array $ingresosAnterior = [],
        public array $compromisos = [],
        public array $porPagar = [],
        public array $cuentasIngreso = [],
        public array $vigenciasGasto = [],
    ) {
    }

    /**
     * Las columnas de la ejecución de gastos: definitivo, CDP, RP, obligado y
     * pagado son el embudo.
     *
     * @return array<string, float>
     */
    public function totalesGastos(): array
    {
        return ($this->sumarGastos(static fn (): string => 'total')['total'] ?? new ValoresEjecucion())->completos();
    }

    /**
     * @return array<string, float>
     */
    public function totalesIngresos(): array
    {
        $total = new ValoresIngresos();
        foreach ($this->ingresos as $movimiento) {
            $total = $total->mas($movimiento->valores());
        }

        return $total->completos();
    }

    /**
     * Cada fuente con su presupuesto y su ejecución de ingresos y de gastos,
     * en orden de código. `codigos` son los que tiene en los gastos, con sus
     * sufijos: así los pide la ejecución por dependencia.
     *
     * @return list<array{codigo: string, nombre: string, meta: float, recaudo: float, definitivo: float, compromisos: float, obligado: float, pagos: float, codigos: list<string>}>
     */
    public function porFuente(): array
    {
        $ingresos = [];
        foreach ($this->ingresos as $movimiento) {
            $fuente = FiltrosTablero::fuente($movimiento->fuente);
            $ingresos[$fuente] = ($ingresos[$fuente] ?? new ValoresIngresos())->mas($movimiento->valores());
        }
        $gastos = $this->sumarGastos(static fn (Movimiento $movimiento): string => FiltrosTablero::fuente($movimiento->fuente));
        $codigos = [];
        foreach ($this->gastos as $movimiento) {
            $codigos[FiltrosTablero::fuente($movimiento->fuente)][trim($movimiento->fuente)] = true;
        }

        $claves = array_map(strval(...), array_keys($ingresos + $gastos));
        sort($claves, SORT_STRING);
        $filas = [];
        foreach ($claves as $fuente) {
            $ingreso = ($ingresos[$fuente] ?? new ValoresIngresos())->completos();
            $gasto = $gastos[$fuente] ?? new ValoresEjecucion();
            $fila = [
                'meta' => $ingreso['definitivo'],
                'recaudo' => $ingreso['recaudo'],
                'definitivo' => $gasto->definitivo(),
                'compromisos' => $gasto->rp,
                'obligado' => $gasto->cxp,
                'pagos' => $gasto->egreso,
            ];
            if (array_filter($fila, static fn (float $valor): bool => $valor != 0.0) !== []) {
                $filas[] = [
                    'codigo' => $fuente,
                    'nombre' => $fuente === '' ? 'Sin fuente registrada' : ($this->fuentes[$fuente] ?? $fuente),
                    ...$fila,
                    'codigos' => array_map(strval(...), array_keys($codigos[$fuente] ?? [])),
                ];
            }
        }

        return $filas;
    }

    /**
     * El avance de cada sector de inversión; el funcionamiento, la deuda y la
     * operación comercial van en su propia fila, con `sector` falso.
     *
     * @return list<array{codigo: string, nombre: string, sector: bool, definitivo: float, compromisos: float, obligado: float, pagos: float}>
     */
    public function porSector(): array
    {
        return $this->avance(
            static fn (Movimiento $movimiento): string => $movimiento->clase === Movimiento::INVERSION ? substr($movimiento->programatico, 0, 2) : self::tipo($movimiento),
            fn (string $codigo): array => isset(self::TIPOS[$codigo])
                ? ['codigo' => $codigo, 'nombre' => self::TIPOS[$codigo], 'sector' => false]
                : ['codigo' => $codigo, 'nombre' => $this->catalogo->sectores[$codigo] ?? 'Inversión sin sector', 'sector' => isset($this->catalogo->sectores[$codigo])],
        );
    }

    /**
     * @return list<array{codigo: string, nombre: string, definitivo: float, compromisos: float, obligado: float, pagos: float}>
     */
    public function porDependencia(): array
    {
        return $this->avance(
            static fn (Movimiento $movimiento): string => $movimiento->seccion,
            fn (string $codigo): array => ['codigo' => $codigo, 'nombre' => $this->dependencias[$codigo] ?? $codigo],
        );
    }

    /**
     * Los proyectos de inversión. Lo que no tiene BPIN (la nómina de
     * inversión) va en una fila sin código.
     *
     * @return list<array{codigo: string, nombre: string, definitivo: float, compromisos: float, obligado: float, pagos: float}>
     */
    public function porProyecto(): array
    {
        return $this->avance(
            static fn (Movimiento $movimiento): ?string => $movimiento->clase === Movimiento::INVERSION ? trim($movimiento->bpim) : null,
            fn (string $codigo): array => ['codigo' => $codigo, 'nombre' => $codigo === '' ? 'Sin BPIN registrado' : trim($this->catalogo->nombreProyecto($codigo))],
        );
    }

    /**
     * Lo comprometido por tipo de gasto.
     *
     * @param  list<Movimiento>  $gastos
     * @return array<string, float>  funcionamiento, deuda, inversion y comercial
     */
    public static function compromisosPorTipo(array $gastos): array
    {
        $claves = ['2.1' => 'funcionamiento', '2.2' => 'deuda', '2.3' => 'inversion', '2.4' => 'comercial'];
        $tipos = array_fill_keys(array_values($claves), 0.0);
        foreach ($gastos as $movimiento) {
            if ($movimiento->columna === 'rp') {
                $tipos[$claves[self::tipo($movimiento)]] += $movimiento->valor;
            }
        }

        return array_map(static fn (float $valor): float => round($valor, 2), $tipos);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $documentos = static fn (array $lista): array => array_map(static fn (DocumentoPendiente $documento): array => $documento->toArray(), $lista);

        return [
            'gastos' => $this->totalesGastos(),
            'ingresos' => $this->totalesIngresos(),
            'mensual' => $this->mensual,
            'fuentes' => $this->porFuente(),
            'sectores' => $this->porSector(),
            'dependencias' => $this->porDependencia(),
            'proyectos' => $this->porProyecto(),
            'rps' => ['documentos' => $documentos($this->rps), 'edades' => DocumentoPendiente::porEdad($this->rps), 'terceros' => DocumentoPendiente::porTercero($this->rps)],
            'cdps' => ['documentos' => $documentos($this->cdps), 'edades' => DocumentoPendiente::porEdad($this->cdps)],
            'tablas' => (new TablasTablero($this))->toArray(),
            'alertas' => (new AlertasTablero($this))->lista(),
            'sin_leer' => $this->sinLeer,
            'rango' => $this->filtros->rango(),
            'filtros' => $this->filtros->toArray(),
        ];
    }

    /** El tipo de gasto (2.1 a 2.4) de un movimiento; el de inversión no trae cuenta. */
    private static function tipo(Movimiento $movimiento): string
    {
        return $movimiento->clase === Movimiento::INVERSION ? '2.3' : (isset(self::TIPOS[substr($movimiento->cuenta, 0, 3)]) ? substr($movimiento->cuenta, 0, 3) : '2.1');
    }

    /**
     * Las filas con algún valor, de mayor a menor definitivo.
     *
     * @param  callable(Movimiento): ?string  $clave  null deja fuera el movimiento
     * @param  callable(string): array<string, mixed>  $datos  lo que identifica la fila
     * @return list<array<string, mixed>>
     */
    private function avance(callable $clave, callable $datos): array
    {
        $filas = [];
        foreach ($this->sumarGastos($clave) as $codigo => $valores) {
            $fila = ['definitivo' => $valores->definitivo(), 'compromisos' => $valores->rp, 'obligado' => $valores->cxp, 'pagos' => $valores->egreso];
            if (array_filter($fila, static fn (float $valor): bool => $valor != 0.0) !== []) {
                $filas[] = $datos((string) $codigo) + $fila;
            }
        }
        usort($filas, static fn (array $una, array $otra): int => $otra['definitivo'] <=> $una['definitivo']);

        return $filas;
    }

    /**
     * Los gastos sumados por lo que diga `$clave`.
     *
     * @param  callable(Movimiento): ?string  $clave  null deja fuera el movimiento
     * @return array<int|string, ValoresEjecucion>
     */
    public function sumarGastos(callable $clave): array
    {
        $sumas = [];
        foreach ($this->gastos as $movimiento) {
            $codigo = $clave($movimiento);
            if ($codigo !== null) {
                $sumas[$codigo] = ($sumas[$codigo] ?? new ValoresEjecucion())->con($movimiento->columna, $movimiento->valor);
            }
        }

        return $sumas;
    }
}
