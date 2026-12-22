<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Presupuesto\EjecucionIngresos\ArbolEjecucionIngresos;
use Modules\Presupuesto\EjecucionIngresos\CatalogoIngresos;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Lee la ejecución de ingresos por dependencia: por cada base de la red y cada
 * dependencia activa, los rubros con lo del rango y lo anterior a él, bajo
 * sus cuentas mayores. Reemplaza EjecucionIngresosPttoModel y las clases
 * EjecucionCuentas* de la legacy.
 *
 * Los movimientos son los de la ejecución general (EjecucionIngresosQuery)
 * más MAS_RECAUDOS, los que solo sumaba esta pantalla.
 *
 * Diferencias deliberadas (docs/es/presupuesto/ejecucion-ingresos-dependencia.md):
 * las reservas suman como recaudo (la legacy las leía sin su fuente y las
 * descartaba) y no se leen las retenciones de `pptoretencionpago` como si
 * fueran de otros egresos: el número del egreso y el del pago coinciden por
 * casualidad, y ya están en las retenciones de egresos.
 */
final readonly class EjecucionIngresosDependenciaQuery
{
    /** Ver EjecucionIngresosQuery::RECAUDOS. */
    public const array MAS_RECAUDOS = [
        'retenciones de otros egresos' => [
            'linea' => 'tesopagotercerosvigant_retencionpago', 'cabecera' => 'tesopagotercerosvigant', 'union' => 'C.id_pago = D.idrecibo',
            'condiciones' => ["C.estado = 'S'", "D.tipo = 'egreso'"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'reversión de rubros' => [
            'linea' => 'ccpet_reversion_rubros_det', 'cabecera' => 'ccpet_reversion_rubros', 'union' => 'C.id_rubro = D.id_rubro',
            'condiciones' => ["C.estado = 'S'"], 'fecha' => 'C.fecha', 'vigencia' => false,
            'cuenta' => 'D.codigo', 'seccion' => 'D.dependencia', 'vigencia_gasto' => 'D.vigencia_codigo', 'valor' => '-D.valor',
        ],
    ];

    private EjecucionIngresosQuery $ingresos;

    private CatalogoRubros $rubros;

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
        $this->ingresos = new EjecucionIngresosQuery($propia, $bases);
        $this->rubros = new CatalogoRubros($propia);
    }

    public function ejecucion(FiltrosDependencia $filtros): EjecucionIngresosDependencia
    {
        $clasificador = $this->clasificador($filtros);
        $catalogo = $this->ingresos->catalogo();
        $anterior = $filtros->anterior();
        ['bases' => $abiertas, 'sin_leer' => $sinLeer] = $this->abiertas($filtros);
        $bases = [];
        foreach ($abiertas as ['base' => $base, 'db' => $db, 'dependencias' => $dependencias]) {
            /** @var array<string, array{movimiento: MovimientoIngreso, valores: ValoresPeriodo}> $rubros */
            $rubros = [];
            $sumar = function (array $movimientos, bool $antes) use (&$rubros): void {
                foreach ($movimientos as $movimiento) {
                    $clave = implode('|', [$movimiento->cuenta, $movimiento->fuente, $movimiento->seccion, $movimiento->vigenciaGasto, $movimiento->medioPago]);
                    $rubros[$clave] ??= ['movimiento' => $movimiento, 'valores' => new ValoresPeriodo()];
                    $rubros[$clave]['valores'] = $rubros[$clave]['valores']->con($movimiento, $antes);
                }
            };
            $sumar($this->movimientos($db, $filtros, $dependencias, $clasificador, $filtros->fechaInicial, $filtros->fechaFinal), false);
            if ($anterior !== null) {
                $sumar(array_filter(
                    $this->movimientos($db, $filtros, $dependencias, $clasificador, ...$anterior),
                    static fn (MovimientoIngreso $movimiento): bool => $movimiento->columna !== 'inicial',
                ), true);
            }
            ksort($rubros, SORT_STRING);
            $rubros = array_filter($rubros, static fn (array $rubro): bool => $rubro['valores']->seMuestra());

            $bases[] = new BaseIngresos($base->codigo, $base->nombre, array_map(
                fn (array $dependencia): DependenciaIngresos => new DependenciaIngresos($dependencia['codigo'], $dependencia['nombre'], $this->filas(
                    array_filter($rubros, static fn (array $rubro): bool => $rubro['movimiento']->seccion === $dependencia['codigo']),
                    $catalogo,
                )),
                $dependencias,
            ));
        }

        return new EjecucionIngresosDependencia($filtros, $bases, $sinLeer);
    }

    /**
     * Lo que dibujan las gráficas: el total del rango y los movimientos de
     * cada mes, con los mismos filtros y las mismas lecturas de la tabla.
     *
     * Diferencia deliberada: la legacy leía `vw_ejecucion_ingresos`, que no
     * tiene las reservas ni aplica los clasificadores.
     *
     * @return array{total: list<MovimientoIngreso>, meses: list<array{mes: string, nombre: string, movimientos: list<MovimientoIngreso>}>, sin_leer: list<string>}
     */
    public function mensual(FiltrosDependencia $filtros): array
    {
        $clasificador = $this->clasificador($filtros);
        ['bases' => $abiertas, 'sin_leer' => $sinLeer] = $this->abiertas($filtros);
        $leer = function (string $desde, string $hasta) use ($abiertas, $filtros, $clasificador): array {
            $movimientos = [];
            foreach ($abiertas as ['db' => $db, 'dependencias' => $dependencias]) {
                array_push($movimientos, ...$this->movimientos($db, $filtros, $dependencias, $clasificador, $desde, $hasta));
            }

            return $movimientos;
        };

        return [
            'total' => $leer($filtros->fechaInicial, $filtros->fechaFinal),
            'meses' => array_map(static fn (array $mes): array => [
                'mes' => $mes['mes'],
                'nombre' => $mes['nombre'],
                'movimientos' => $leer($mes['fecha_inicial'], $mes['fecha_final']),
            ], MesesEjecucion::entre($filtros->fechaInicial, $filtros->fechaFinal)),
            'sin_leer' => $sinLeer,
        ];
    }

    /**
     * Las listas de los filtros. La base y la primera dependencia de ella son
     * las que se eligen al abrir, como en la legacy.
     *
     * @return array<string, mixed>
     */
    public function opciones(): array
    {
        $bases = [];
        $sinLeer = [];
        foreach ($this->bases as $base) {
            try {
                $dependencias = $this->dependencias($base->conexion());
            } catch (InvalidModificacion) {
                $dependencias = [];
                $sinLeer[] = $base->codigo.' - '.$base->nombre;
            }
            $bases[] = ['codigo' => $base->codigo, 'nombre' => $base->nombre, 'dependencias' => $dependencias];
        }
        $lista = static fn (iterable $filas): array => array_values(array_map(static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre], [...$filas]));

        return [
            'bases' => $bases,
            'base' => EjecucionGastosQuery::unidadPorDefecto($this->bases),
            'sin_leer' => $sinLeer,
            'vigencias_gasto' => $lista($this->propia->table('ccpet_vigenciadelgasto')
                ->whereRaw('version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto)')->orderBy('codigo')->get(['codigo', 'nombre'])),
            'clasificadores' => $lista($this->propia->table('ccpet_clasificadoringresos_cab')->where('estado', '1')->orderBy('id')->get(['id AS codigo', 'nombre'])),
            'vigencias' => $this->propia->table('admbloqueoanio')->where('bloqueado', 'N')->orderByDesc('anio')->pluck('anio')
                ->map(static fn (mixed $anio): string => (string) $anio)->values()->all(),
        ];
    }

    /**
     * Las fuentes con ingresos en la vigencia, como en la ejecución general.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(string $vigencia): array
    {
        return $this->ingresos->fuentes($vigencia);
    }

    /**
     * Las bases elegidas que abren, con sus dependencias activas elegidas.
     *
     * @return array{bases: list<array{base: SeccionRed, db: Connection, dependencias: list<array{codigo: string, nombre: string}>}>, sin_leer: list<string>}
     */
    private function abiertas(FiltrosDependencia $filtros): array
    {
        $bases = [];
        $sinLeer = [];
        foreach ($this->bases as $base) {
            if ($filtros->secciones !== [] && ! in_array($base->codigo, $filtros->secciones, true)) {
                continue;
            }
            try {
                $db = $base->conexion();
            } catch (InvalidModificacion) {
                $sinLeer[] = $base->codigo.' - '.$base->nombre;

                continue;
            }
            $bases[] = ['base' => $base, 'db' => $db, 'dependencias' => array_values(array_filter(
                $this->dependencias($db),
                static fn (array $dependencia): bool => $filtros->dependencias === [] || in_array($dependencia['codigo'], $filtros->dependencias, true),
            ))];
        }

        return ['bases' => $bases, 'sin_leer' => $sinLeer];
    }

    /**
     * Los movimientos de una base entre dos fechas, de las dependencias y el
     * clasificador elegidos. Los que no tienen fuente no cuentan.
     *
     * @param  list<array{codigo: string, nombre: string}>  $dependencias
     * @return list<MovimientoIngreso>
     */
    private function movimientos(Connection $db, FiltrosDependencia $filtros, array $dependencias, ?ClasificadorIngresos $clasificador, string $desde, string $hasta): array
    {
        $codigos = array_column($dependencias, 'codigo');

        return array_values(array_filter(
            $this->ingresos->movimientos($db, new FiltrosIngresos(
                $desde,
                $hasta,
                medioPago: $filtros->medioPago,
                fuentes: $filtros->fuentes,
                vigenciasGasto: $filtros->vigenciasGasto,
            ), masRecaudos: self::MAS_RECAUDOS),
            static fn (MovimientoIngreso $movimiento): bool => trim($movimiento->fuente) !== ''
                && in_array($movimiento->seccion, $codigos, true)
                && ($clasificador === null || $clasificador->incluye($movimiento)),
        ));
    }

    /**
     * Los rubros de una dependencia bajo sus cuentas mayores, por código. El
     * rubro se escribe según la configuración de rubros de la entidad propia;
     * si no lleva la vigencia del gasto o el medio de pago, dos filas pueden
     * mostrar el mismo código: siguen siendo dos rubros.
     *
     * @param  array<string, array{movimiento: MovimientoIngreso, valores: ValoresPeriodo}>  $rubros
     * @return list<FilaDependencia>
     */
    private function filas(array $rubros, CatalogoIngresos $catalogo): array
    {
        $arbol = new ArbolEjecucionIngresos($catalogo);
        $mayores = [];
        $filas = [];
        foreach ($rubros as ['movimiento' => $movimiento, 'valores' => $valores]) {
            foreach ($arbol->mayores($movimiento->cuenta) as $mayor) {
                if ($catalogo->cuentas[$mayor]['tipo'] === FilaDependencia::MAYOR) {
                    $mayores[$mayor] = ($mayores[$mayor] ?? new ValoresPeriodo())->mas($valores);
                }
            }
            $nombreFuente = trim($catalogo->fuentes[$movimiento->fuente] ?? '');
            $filas[] = new FilaDependencia(
                FilaDependencia::RUBRO,
                $this->rubros->codigoCuenta(new LineaModificacion('', LineaModificacion::INGRESO, '', $movimiento->seccion, $movimiento->vigenciaGasto, $movimiento->medioPago, $movimiento->cuenta, $movimiento->fuente, '', '', '', 0.0)),
                trim($catalogo->nombreCuenta($movimiento->cuenta)).' -'.$movimiento->fuente.'-'.$nombreFuente.($movimiento->medioPago === 'SSF' ? ' / Sin situación de fondos' : ''),
                $valores,
                $movimiento->cuenta,
                $movimiento->seccion,
                $movimiento->vigenciaGasto,
                $movimiento->fuente,
                $nombreFuente,
                $movimiento->medioPago,
            );
        }
        foreach ($mayores as $codigo => $valores) {
            $filas[] = new FilaDependencia(FilaDependencia::MAYOR, (string) $codigo, $catalogo->nombreCuenta((string) $codigo), $valores, (string) $codigo);
        }
        usort($filas, static fn (FilaDependencia $a, FilaDependencia $b): int => [$a->cuenta, $a->tipo, $a->fuente, $a->vigenciaGasto, $a->medioPago] <=> [$b->cuenta, $b->tipo, $b->fuente, $b->vigenciaGasto, $b->medioPago]);

        return $filas;
    }

    /**
     * @return list<array{codigo: string, nombre: string}>
     */
    private function dependencias(Connection $db): array
    {
        return (new EjecucionDependenciaQuery($this->propia, $this->bases))->dependencias($db);
    }

    private function clasificador(FiltrosDependencia $filtros): ?ClasificadorIngresos
    {
        return $filtros->clasificadores === [] ? null : ClasificadorIngresos::desde(
            $this->propia->table('ccpet_clasificadoringresos_det')->whereIn('id_clasificador', $filtros->clasificadores)->where('tipo', 'C')
                ->pluck('rubros')->map(static fn (mixed $rubro): string => (string) $rubro)->all(),
        );
    }
}
