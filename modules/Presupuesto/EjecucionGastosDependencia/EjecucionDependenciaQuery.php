<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\LiquidacionPresupuesto\ArbolInversion;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Tesoreria\Egreso\PagosSql;
use Throwable;

/**
 * Lee la ejecución de gastos por dependencia de las bases de la red. Porta
 * las lecturas de EjecucionGastosPttoModel::selectCuentas() (legacy) con
 * parámetros, una vez por base y no una por dependencia:
 * - inicial: `ccpetinicialgastosfun` y los proyectos de las vigencias de
 *   las dos fechas, sin fecha;
 * - adiciones, reducciones, créditos y contracréditos por fecha (sin BPIN
 *   en funcionamiento, con BPIN en inversión);
 * - disponibilidades y compromisos (201) y sus liberaciones (4xx) por la
 *   fecha de su cabecera, cada uno en su columna;
 * - obligaciones: compromisos de nómina aprobada menos sus reversiones, y
 *   órdenes de pago no anuladas ni reversadas;
 * - pagos: egresos de órdenes de las vigencias de las fechas y egresos de
 *   nómina (`valordevengado`, sin los tipos SE, PE, DS, RE y FS; en
 *   funcionamiento solo 2.1, 2.2 y 2.4, en inversión 2.3).
 * Todo lo que tiene fecha se lee dos veces: en el rango y en el periodo
 * anterior (FiltrosDependencia::anterior()).
 *
 * Diferencias deliberadas (ver docs/es/presupuesto/ejecucion-gastos-dependencia.md):
 * - los tipos de gasto filtran también las reducciones (la legacy las
 *   dejaba entrar de cualquier tipo);
 * - una nómina aprobada dos veces cuenta una vez, y sus reversiones se
 *   restan aunque el área del documento esté vacía o en NULL (la legacy
 *   duplicaba la obligación y comparaba el área);
 * - el inicial de un proyecto va al medio de pago de su valor (CSF lo con
 *   situación de fondos, SSF lo sin); la legacy tomaba el medio de una de
 *   las filas agrupadas y a veces perdía el valor sin situación de fondos;
 * - solo cuentas de gastos (que empiezan por 2) en funcionamiento: la
 *   legacy leía también adiciones de ingresos sin BPIN, que no mostraba.
 */
final readonly class EjecucionDependenciaQuery
{
    private const array NOMINA_FUNCIONAMIENTO = ['2.1', '2.2', '2.4'];

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
    }

    public function ejecucion(FiltrosDependencia $filtros): EjecucionDependencia
    {
        $clasificador = $filtros->clasificadores === [] ? null : ClasificadorDependencia::desde($this->rubrosDeClasificadores($filtros->clasificadores));
        $generales = new EjecucionGastosQuery($this->propia, $this->bases);
        $leidas = [];
        $sinLeer = [];
        $proyectos = [];
        foreach ($this->basesElegidas($filtros) as $base) {
            try {
                $db = $base->conexion();
            } catch (InvalidModificacion) {
                $sinLeer[] = $base->codigo.' - '.$base->nombre;

                continue;
            }
            $rubros = self::rubros($this->movimientos($db, $filtros), $filtros, $clasificador);
            $dependencias = array_values(array_filter(
                $this->dependencias($db),
                fn (array $dependencia): bool => $filtros->dependencias === [] || in_array($dependencia['codigo'], $filtros->dependencias, true),
            ));
            $leidas[] = ['base' => $base, 'db' => $db, 'dependencias' => $dependencias, 'rubros' => $rubros];
            $proyectos += $generales->proyectos($db, $filtros->vigencias());
        }

        $catalogo = $generales->catalogo($proyectos);
        $bases = [];
        foreach ($leidas as ['base' => $base, 'db' => $db, 'dependencias' => $dependencias, 'rubros' => $rubros]) {
            // Como la liquidación del presupuesto: el código y el nombre de los rubros con la parametrización de cada base.
            $catalogoRubros = new CatalogoRubros($db);
            $arbol = new ArbolDependencia($catalogo, $catalogoRubros, ArbolInversion::desde($db, $catalogoRubros));
            $bloques = [];
            foreach ($dependencias as $dependencia) {
                $propios = array_values(array_filter($rubros, fn (array $rubro): bool => $rubro['rubro']->dependencia === $dependencia['codigo']));
                $bloques[] = new DependenciaEjecucion($dependencia['codigo'], $dependencia['nombre'], $arbol->construir($propios));
            }
            $bases[] = new BaseEjecucion($base->codigo, $base->nombre, $bloques);
        }

        return new EjecucionDependencia($filtros, $bases, $sinLeer);
    }

    /**
     * Los rubros de una base con sus valores, como setCuentaDatos() de la
     * legacy: con fuente, del clasificador y del rango de rubros elegidos, y
     * cuya suma (ValoresDependencia::total()) sea mayor que cero.
     *
     * @param  iterable<MovimientoDependencia>  $movimientos
     * @return list<array{rubro: RubroDependencia, valores: ValoresDependencia}>
     */
    public static function rubros(iterable $movimientos, FiltrosDependencia $filtros, ?ClasificadorDependencia $clasificador = null): array
    {
        $rubros = [];
        foreach ($movimientos as $movimiento) {
            $rubro = $movimiento->rubro;
            if ($rubro->fuente === '' || ! $filtros->enRango($rubro->codigoRango()) || ($clasificador !== null && ! $clasificador->incluye($rubro))) {
                continue;
            }
            $llave = $rubro->llave();
            $rubros[$llave] ??= ['rubro' => $rubro, 'valores' => ValoresDependencia::vacios()];
            $rubros[$llave]['valores'] = $rubros[$llave]['valores']->con($movimiento->columna, $movimiento->valor, $movimiento->periodo);
        }

        return array_values(array_filter($rubros, fn (array $rubro): bool => $rubro['valores']->total() > 0));
    }

    /**
     * Lo que se lee de una base, en el periodo y en el anterior.
     *
     * @return list<MovimientoDependencia>
     */
    public function movimientos(Connection $db, FiltrosDependencia $filtros): array
    {
        $periodos = [ValoresDependencia::PERIODO => [$filtros->fechaInicial, $filtros->fechaFinal]];
        $anterior = $filtros->anterior();
        if ($anterior !== null) {
            $periodos[ValoresDependencia::ANTERIOR] = $anterior;
        }

        $movimientos = [];
        if ($filtros->leeFuncionamiento()) {
            $this->agregar($movimientos, 'inicial', $this->inicialFuncionamiento($db, $filtros), ValoresDependencia::PERIODO, false);
        }
        if ($filtros->leeInversion()) {
            $this->agregar($movimientos, 'inicial', $this->inicialInversion($db, $filtros), ValoresDependencia::PERIODO, true);
        }
        foreach ($periodos as $periodo => $rango) {
            foreach ([false, true] as $inversion) {
                if ($inversion ? ! $filtros->leeInversion() : ! $filtros->leeFuncionamiento()) {
                    continue;
                }
                foreach (['adicion' => ['ccpet_adiciones', null], 'reduccion' => ['ccpet_reducciones', null], 'credito' => ['ccpet_traslados', 'C'], 'contracredito' => ['ccpet_traslados', 'R']] as $columna => [$tabla, $tipo]) {
                    $this->agregar($movimientos, $columna, $this->modificacion($db, $filtros, $rango, $tabla, $tipo, $inversion), $periodo, $inversion);
                }
                foreach (['disponibilidad' => 'ccpetcdp', 'compromisos' => 'ccpetrp'] as $columna => $tabla) {
                    $filas = $this->documento($db, $filtros, $rango, $tabla, $inversion);
                    $this->agregar($movimientos, $columna, $filas, $periodo, $inversion);
                    $this->agregar($movimientos, $columna.'_liberados', $filas, $periodo, $inversion, 'liberados');
                }
                $this->agregar($movimientos, 'obligacion', $this->nomina($db, $filtros, $rango, $inversion), $periodo, $inversion);
                $this->agregar($movimientos, 'obligacion', $this->ordenes($db, $filtros, $rango, $inversion), $periodo, $inversion);
                $this->agregar($movimientos, 'pagos', $this->egresos($db, $filtros, $rango, $inversion), $periodo, $inversion);
                $this->agregar($movimientos, 'pagos', $this->egresosNomina($db, $filtros, $rango, $inversion), $periodo, $inversion);
            }
        }

        return $movimientos;
    }

    /**
     * Las listas de los filtros: las bases de la red con sus dependencias
     * activas, la que se elige por defecto, los tipos de gasto, las
     * vigencias del gasto, los clasificadores activos, los niveles del
     * programático del banco de proyectos y las vigencias sin bloquear.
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
        $lista = static fn (iterable $filas): array => array_values(array_map(fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre], [...$filas]));
        $db = $this->propia;

        return [
            'bases' => $bases,
            'base' => EjecucionGastosQuery::unidadPorDefecto($this->bases),
            'sin_leer' => $sinLeer,
            'tipos' => $lista($db->table('ccpettipo_gasto')->where('estado', 'S')->orderBy('inicio_cuenta')->get(['inicio_cuenta AS codigo', 'nombre'])),
            'vigencias_gasto' => $lista($db->table('ccpet_vigenciadelgasto')
                ->whereRaw('version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto)')->orderBy('codigo')->get(['codigo', 'nombre'])),
            'clasificadores' => (new EjecucionGastosQuery($db, $this->bases))->clasificadores(),
            'vigencias' => $db->table('admbloqueoanio')->where('bloqueado', 'N')->orderByDesc('anio')->pluck('anio')
                ->map(fn (mixed $anio): string => (string) $anio)->values()->all(),
            ...$this->planeacion(),
        ];
    }

    /**
     * Las fuentes con gastos en la vigencia, como en la ejecución general.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(string $vigencia): array
    {
        return (new EjecucionGastosQuery($this->propia, $this->bases))->fuentes($vigencia);
    }

    /**
     * Los rubros que se pueden escoger como inicio o fin del rango: las
     * cuentas CCPET vigentes (funcionamiento) o los niveles del programático
     * con puntos, en el formato con que se comparan (`45`, `45.99`,
     * `45.99.031`, `45.99.031.00`).
     *
     * @return list<array{codigo: string, nombre: string, tipo: string}>
     */
    public function rubrosRango(bool $inversion): array
    {
        $generales = new EjecucionGastosQuery($this->propia, $this->bases);
        $catalogo = $generales->catalogo();
        if (! $inversion) {
            $rubros = [];
            foreach ($catalogo->cuentas as $codigo => $cuenta) {
                $rubros[] = ['codigo' => (string) $codigo, 'nombre' => $cuenta['nombre'], 'tipo' => $cuenta['tipo']];
            }

            return $rubros;
        }
        $rubros = [];
        foreach ([[$catalogo->sectores, [2]], [$catalogo->programas, [2, 2]], [$catalogo->productos, [2, 2, 3]], [$catalogo->programaticos, [2, 2, 3, 2]]] as [$nombres, $partes]) {
            foreach ($nombres as $codigo => $nombre) {
                $con = [];
                $posicion = 0;
                foreach ($partes as $largo) {
                    $con[] = substr((string) $codigo, $posicion, $largo);
                    $posicion += $largo;
                }
                $rubros[] = ['codigo' => implode('.', $con), 'nombre' => $nombre, 'tipo' => count($partes) === 4 ? 'C' : 'A'];
            }
        }
        usort($rubros, fn (array $a, array $b): int => strcmp($a['codigo'], $b['codigo']));

        return $rubros;
    }

    /**
     * Las dependencias activas de una base (`pptoseccion_presupuestal`
     * estado S), en el orden de la tabla, como getSeccionesPresupuestales()
     * de la legacy.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function dependencias(Connection $db): array
    {
        return $db->table('pptoseccion_presupuestal')->where('estado', 'S')
            ->groupBy('id_seccion_presupuestal')->orderByRaw('MIN(id)')
            ->selectRaw('id_seccion_presupuestal AS codigo, MIN(nombre) AS nombre')->get()
            ->map(fn (object $fila): array => ['codigo' => trim((string) $fila->codigo), 'nombre' => (string) $fila->nombre])->values()->all();
    }

    /**
     * @return list<SeccionRed>
     */
    private function basesElegidas(FiltrosDependencia $filtros): array
    {
        return array_values(array_filter($this->bases, fn (SeccionRed $base): bool => $filtros->secciones === [] || in_array($base->codigo, $filtros->secciones, true)));
    }

    /**
     * @param  list<MovimientoDependencia>  $movimientos
     * @param  iterable<object>  $filas
     */
    private function agregar(array &$movimientos, string $columna, iterable $filas, string $periodo, bool $inversion, string $campo = 'valor'): void
    {
        foreach ($filas as $fila) {
            $valor = round((float) $fila->{$campo}, 2);
            if ($valor == 0.0 && $columna !== 'inicial') {
                continue;
            }
            $rubro = $inversion
                ? RubroDependencia::inversion((string) $fila->programatico, (string) $fila->bpim, (string) ($fila->meta ?? ''), (string) $fila->fuente, (string) $fila->dependencia, (string) $fila->vigencia_gasto, (string) $fila->medio_pago)
                : RubroDependencia::funcionamiento((string) $fila->cuenta, (string) $fila->fuente, (string) $fila->dependencia, (string) $fila->vigencia_gasto, (string) $fila->medio_pago);
            $movimientos[] = new MovimientoDependencia($rubro, $columna, $valor, $periodo);
        }
    }

    private function inicialFuncionamiento(Connection $db, FiltrosDependencia $filtros): iterable
    {
        $query = $db->table('ccpetinicialgastosfun')->whereIn('vigencia', $filtros->vigencias())->where('cuenta', 'like', '2%');
        $this->filtrar($query, $filtros, false, 'seccion_presupuestal', 'vigencia_gasto', 'fuente', 'medio_pago', 'cuenta');

        return $query->groupBy('cuenta', 'fuente', 'seccion_presupuestal', 'vigencia_gasto', 'medio_pago')
            ->selectRaw('cuenta, fuente, seccion_presupuestal AS dependencia, vigencia_gasto, medio_pago, SUM(valor) AS valor')->get();
    }

    /**
     * El inicial de los proyectos activos y de sus filas activas
     * (`estado` S, como vw_ejecucion_gastos desde
     * 2026_12_23_000072_alter_vw_ejecucion_gastos_estado): por proyecto, programático, fuente, vigencia del gasto y
     * meta, lo con situación de fondos va a CSF y lo sin situación a SSF.
     *
     * @return list<object>
     */
    private function inicialInversion(Connection $db, FiltrosDependencia $filtros): array
    {
        $query = $db->table('ccpproyectospresupuesto as CP')->join('ccpproyectospresupuesto_presupuesto as CPD', 'CPD.codproyecto', '=', 'CP.id')
            ->whereIn('CP.vigencia', $filtros->vigencias())->where('CP.estado', 'S')->where('CPD.estado', 'S');
        $this->filtrar($query, $filtros, true, 'CP.idunidadej', 'CPD.vigencia_gasto', 'CPD.id_fuente', null, 'CPD.indicador_producto', 'CPD.metas');
        $filas = $query->groupBy('CP.idunidadej', 'CP.codigo', 'CPD.id_fuente', 'CPD.indicador_producto', 'CPD.vigencia_gasto', 'CPD.metas')
            ->selectRaw('CPD.indicador_producto AS programatico, CP.codigo AS bpim, CPD.metas AS meta, CPD.id_fuente AS fuente, CP.idunidadej AS dependencia, CPD.vigencia_gasto, SUM(CPD.valorcsf) AS csf, SUM(CPD.valorssf) AS ssf')
            ->get();
        $iniciales = [];
        foreach ($filas as $fila) {
            foreach (['CSF' => (float) $fila->csf, 'SSF' => (float) $fila->ssf] as $medio => $valor) {
                if ($valor != 0.0 && ($filtros->medioPago === '' || $filtros->medioPago === $medio)) {
                    $iniciales[] = (object) ['programatico' => $fila->programatico, 'bpim' => $fila->bpim, 'meta' => $fila->meta, 'fuente' => $fila->fuente,
                        'dependencia' => $fila->dependencia, 'vigencia_gasto' => $fila->vigencia_gasto, 'medio_pago' => $medio, 'valor' => $valor];
                }
            }
        }

        return $iniciales;
    }

    /**
     * @param  array{0: string, 1: string}  $rango
     */
    private function modificacion(Connection $db, FiltrosDependencia $filtros, array $rango, string $tabla, ?string $tipo, bool $inversion): iterable
    {
        $query = $db->table($tabla)->whereBetween('fecha', $rango)->where('bpim', $inversion ? '!=' : '=', '');
        if ($tipo !== null) {
            $query->where('tipo', $tipo);
        }
        if ($inversion) {
            $this->filtrar($query, $filtros, true, 'seccion_presupuestal', 'codigo_vigenciag', 'fuente', 'medio_pago', 'programatico', 'meta');

            return $query->groupBy('seccion_presupuestal', 'bpim', 'fuente', 'medio_pago', 'programatico', 'codigo_vigenciag', 'meta')
                ->selectRaw('programatico, bpim, meta, fuente, seccion_presupuestal AS dependencia, codigo_vigenciag AS vigencia_gasto, medio_pago, SUM(valor) AS valor')->get();
        }
        $query->where('cuenta', 'like', '2%');
        $this->filtrar($query, $filtros, false, 'seccion_presupuestal', 'codigo_vigenciag', 'fuente', 'medio_pago', 'cuenta');

        return $query->groupBy('cuenta', 'fuente', 'seccion_presupuestal', 'codigo_vigenciag', 'medio_pago')
            ->selectRaw('cuenta, fuente, seccion_presupuestal AS dependencia, codigo_vigenciag AS vigencia_gasto, medio_pago, SUM(valor) AS valor')->get();
    }

    /**
     * Disponibilidades (`ccpetcdp`) o compromisos (`ccpetrp`) por la fecha
     * de su cabecera: `valor` los 201 y `liberados` las reversiones 4xx.
     *
     * @param  array{0: string, 1: string}  $rango
     */
    private function documento(Connection $db, FiltrosDependencia $filtros, array $rango, string $tabla, bool $inversion): iterable
    {
        $query = $db->table($tabla.'_detalle as DET')
            ->join($tabla.' as CAB', fn ($join) => $join->on('CAB.consvigencia', '=', 'DET.consvigencia')->on('CAB.vigencia', '=', 'DET.vigencia'))
            ->whereBetween('CAB.fecha', $rango)
            ->whereRaw("((CAB.tipo_mov = '201' AND DET.tipo_mov = '201') OR (CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%'))");
        $sumas = "SUM(CASE WHEN CAB.tipo_mov = '201' THEN DET.valor ELSE 0 END) AS valor, SUM(CASE WHEN CAB.tipo_mov LIKE '4%' THEN DET.valor ELSE 0 END) AS liberados";

        return $this->porRubro($query, $filtros, $inversion, 'DET.cuenta', 'DET.codigo_vigenciag', 'DET.indicador_producto', 'DET.bpim', $sumas)->get();
    }

    /**
     * Las obligaciones de nómina: los compromisos (201) con nómina aprobada
     * no anulada menos sus reversiones (4xx), del mismo rubro.
     *
     * @param  array{0: string, 1: string}  $rango
     */
    private function nomina(Connection $db, FiltrosDependencia $filtros, array $rango, bool $inversion): iterable
    {
        $query = $db->table('ccpetrp_detalle as DET')
            ->join('ccpetrp as CAB', fn ($join) => $join->on('CAB.consvigencia', '=', 'DET.consvigencia')->on('CAB.vigencia', '=', 'DET.vigencia'))
            ->whereBetween('CAB.fecha', $rango)
            ->whereRaw("((CAB.tipo_mov = '201' AND DET.tipo_mov = '201') OR (CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%'))")
            ->whereExists(fn (Builder $q) => $q->from('humnomina_aprobado as HN')
                ->whereColumn('HN.id_rp', 'CAB.consvigencia')->whereColumn('HN.vigencia', 'CAB.vigencia')->where('HN.estado', '!=', 'N'));
        $sumas = "SUM(CASE WHEN CAB.tipo_mov = '201' THEN DET.valor ELSE 0 END) - SUM(CASE WHEN CAB.tipo_mov LIKE '4%' THEN DET.valor ELSE 0 END) AS valor";

        return $this->porRubro($query, $filtros, $inversion, 'DET.cuenta', 'DET.codigo_vigenciag', 'DET.indicador_producto', 'DET.bpim', $sumas)
            ->havingRaw("SUM(CAB.tipo_mov = '201') > 0")->get();
    }

    /**
     * @param  array{0: string, 1: string}  $rango
     */
    private function ordenes(Connection $db, FiltrosDependencia $filtros, array $rango, bool $inversion): iterable
    {
        $query = $db->table('tesoordenpago_det as DET')->join('tesoordenpago as CAB', 'CAB.id_orden', '=', 'DET.id_orden')
            ->whereBetween('CAB.fecha', $rango)
            ->whereNotIn('CAB.estado', ['R', 'N']);

        return $this->porRubro($query, $filtros, $inversion, 'DET.cuentap', 'DET.codigo_vigenciag', 'DET.indicador_producto', 'DET.bpim', 'SUM(DET.valor) AS valor')->get();
    }

    /**
     * Los egresos de órdenes de pago no anulados ni reversados: lo que pagó cada
     * uno de los rubros de la orden, de las vigencias de las fechas del periodo.
     *
     * @param  array{0: string, 1: string}  $rango
     */
    private function egresos(Connection $db, FiltrosDependencia $filtros, array $rango, bool $inversion): iterable
    {
        $query = $db->table('tesoordenpago_det as DET')->join('tesoegresos as CAB', 'CAB.id_orden', '=', 'DET.id_orden')
            ->whereIn('DET.vigencia', array_values(array_unique([substr($rango[0], 0, 4), substr($rango[1], 0, 4)])))
            ->whereBetween('CAB.fecha', $rango)
            ->whereNotIn('CAB.estado', ['N', 'R']);

        return $this->porRubro($query, $filtros, $inversion, 'DET.cuentap', 'DET.codigo_vigenciag', 'DET.indicador_producto', 'DET.bpim', 'SUM('.PagosSql::rubro('CAB', 'DET').') AS valor')->get();
    }

    /**
     * @param  array{0: string, 1: string}  $rango
     */
    private function egresosNomina(Connection $db, FiltrosDependencia $filtros, array $rango, bool $inversion): iterable
    {
        $query = $db->table('tesoegresosnomina_det as DET')->join('tesoegresosnomina as CAB', 'CAB.id_egreso', '=', 'DET.id_egreso')
            ->whereBetween('CAB.fecha', $rango)
            ->where('CAB.estado', 'S')
            ->whereNotIn('DET.tipo', ['SE', 'PE', 'DS', 'RE', 'FS']);
        if ($inversion) {
            $query->where(new Expression('SUBSTRING(DET.cuentap, 1, 3)'), FiltrosDependencia::INVERSION);
        } else {
            $query->whereIn(new Expression('SUBSTRING(DET.cuentap, 1, 3)'), self::NOMINA_FUNCIONAMIENTO);
        }

        return $this->porRubro($query, $filtros, $inversion, 'DET.cuentap', 'DET.vigencia_gasto', 'DET.indicador_producto', 'DET.bpin', 'SUM(DET.valordevengado) AS valor')->get();
    }

    /**
     * Agrupa las líneas de un documento por rubro (con o sin BPIN) y le
     * pone los filtros.
     */
    private function porRubro(Builder $query, FiltrosDependencia $filtros, bool $inversion, string $cuenta, string $vigenciaGasto, string $programatico, string $bpim, string $sumas): Builder
    {
        $query->where($bpim, $inversion ? '!=' : '=', '');
        $comunes = "DET.fuente, DET.seccion_presupuestal AS dependencia, {$vigenciaGasto} AS vigencia_gasto, DET.medio_pago";
        if ($inversion) {
            $this->filtrar($query, $filtros, true, 'DET.seccion_presupuestal', $vigenciaGasto, 'DET.fuente', 'DET.medio_pago', $programatico, 'DET.meta');

            return $query->groupBy($bpim, $programatico, 'DET.meta', 'DET.fuente', 'DET.seccion_presupuestal', $vigenciaGasto, 'DET.medio_pago')
                ->selectRaw("{$programatico} AS programatico, {$bpim} AS bpim, DET.meta AS meta, {$comunes}, {$sumas}");
        }
        $query->where($cuenta, 'like', '2%');
        $this->filtrar($query, $filtros, false, 'DET.seccion_presupuestal', $vigenciaGasto, 'DET.fuente', 'DET.medio_pago', $cuenta);

        return $query->groupBy($cuenta, 'DET.fuente', 'DET.seccion_presupuestal', $vigenciaGasto, 'DET.medio_pago')
            ->selectRaw("{$cuenta} AS cuenta, {$comunes}, {$sumas}");
    }

    /**
     * Los filtros de la legacy, con los nombres de columna de cada tabla:
     * dependencias, vigencias del gasto, fuentes y medio de pago; en
     * funcionamiento los tipos (`SUBSTRING(cuenta, 1, 3)`), en inversión
     * sector, programa, producto, indicador y meta.
     */
    private function filtrar(Builder $query, FiltrosDependencia $filtros, bool $inversion, string $dependencia, string $vigenciaGasto, string $fuente, ?string $medio, string $codigo, ?string $meta = null): void
    {
        if ($filtros->dependencias !== []) {
            $query->whereIn($dependencia, $filtros->dependencias);
        }
        if ($filtros->vigenciasGasto !== []) {
            $query->whereIn($vigenciaGasto, $filtros->vigenciasGasto);
        }
        if ($filtros->fuentes !== []) {
            $query->whereIn($fuente, $filtros->fuentes);
        }
        if ($medio !== null && $filtros->medioPago !== '') {
            $query->where($medio, $filtros->medioPago);
        }
        if (! $inversion) {
            if ($filtros->tiposFuncionamiento() !== []) {
                $query->whereIn(new Expression("SUBSTRING({$codigo}, 1, 3)"), $filtros->tiposFuncionamiento());
            }

            return;
        }
        foreach ([2 => $filtros->sectores, 4 => $filtros->programas, 7 => $filtros->productos] as $largo => $codigos) {
            if ($codigos !== []) {
                $query->whereIn(new Expression("SUBSTRING({$codigo}, 1, {$largo})"), $codigos);
            }
        }
        if ($filtros->indicadores !== []) {
            $query->whereIn($codigo, $filtros->indicadores);
        }
        if ($meta !== null && $filtros->metas !== []) {
            $query->whereIn($meta, $filtros->metas);
        }
    }

    /**
     * @param  list<string>  $clasificadores
     * @return list<string>
     */
    private function rubrosDeClasificadores(array $clasificadores): array
    {
        return $this->propia->table('ccpet_clasificadorgastos_det')->whereIn('id_clasificador', $clasificadores)->where('tipo', 'C')
            ->pluck('rubros')->map(fn (mixed $rubro): string => (string) $rubro)->all();
    }

    /**
     * Los sectores, programas, productos, indicadores y metas del banco de
     * proyectos, como los get*BancoProyectos() de HelperPlaneacion. Una
     * entidad sin las tablas de planeación queda sin listas.
     *
     * @return array{sectores: list<array<string, string>>, programas: list<array<string, string>>, productos: list<array<string, string>>, indicadores: list<array<string, string>>, metas: list<array<string, string>>}
     */
    private function planeacion(): array
    {
        $db = $this->propia;
        $lista = static fn (iterable $filas): array => array_values(array_map(fn (object $fila): array => array_map(fn (mixed $valor): string => (string) $valor, (array) $fila), [...$filas]));
        try {
            $banco = fn (): Builder => $db->table('plan_banco_proyectos as cab')->join('plan_pdt as pdt', 'cab.pdt_id', '=', 'pdt.id');

            return [
                'sectores' => $lista($banco()->join('ccpetsectores as se', 'cab.sector', '=', 'se.codigo')
                    ->groupBy('cab.sector')->orderBy('cab.sector')->selectRaw('cab.sector AS codigo, MIN(se.nombre) AS nombre')->get()),
                'programas' => $lista($banco()->join('ccpetprogramas as pro', 'cab.programa', '=', 'pro.codigo')
                    ->groupBy('cab.programa')->orderByRaw('MIN(cab.sector)')->selectRaw('MIN(cab.sector) AS sector, cab.programa AS codigo, MIN(pro.nombre) AS nombre')->get()),
                'productos' => $lista($banco()->join('plan_banco_proyectos_det as det', 'det.banco_proyecto_id', '=', 'cab.id')
                    ->join('ccpetproductos as cpro', 'cpro.cod_producto', '=', new Expression('SUBSTR(det.indicador, 1, 7)'))
                    ->groupBy(new Expression('SUBSTR(det.indicador, 1, 7)'))->orderBy('codigo')
                    ->selectRaw('MIN(cab.programa) AS programa, SUBSTR(det.indicador, 1, 7) AS codigo, MIN(cpro.producto) AS nombre')->get()),
                'indicadores' => $lista($banco()->join('plan_banco_proyectos_det as det', 'det.banco_proyecto_id', '=', 'cab.id')
                    ->join('ccpetproductos as cpro', 'cpro.codigo_indicador', '=', 'det.indicador')
                    ->groupBy('det.indicador')->orderBy('det.indicador')
                    ->selectRaw('MIN(cpro.cod_producto) AS producto, det.indicador AS codigo, MIN(cpro.indicador_producto) AS nombre')->get()),
                'metas' => $lista($banco()->join('plan_banco_proyectos_det as det', 'det.banco_proyecto_id', '=', 'cab.id')
                    ->groupBy('det.meta')->orderByRaw('MIN(det.indicador)')
                    ->selectRaw('MIN(det.indicador) AS indicador, det.meta AS codigo, det.meta AS nombre')->get()),
            ];
        } catch (Throwable) {
            return ['sectores' => [], 'programas' => [], 'productos' => [], 'indicadores' => [], 'metas' => []];
        }
    }
}
