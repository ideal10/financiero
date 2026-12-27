<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Tesoreria\Egreso\PagosSql;

/**
 * Lee la ejecución presupuestal de gastos de funcionamiento y servicio de la
 * deuda con el desglose por CPC, de las bases de la red. Reemplaza
 * presupuesto_ccpet/ejecucionGastos/ccp-ejecuPresuGastos.php
 * (`action=datosFormulario`) con las lecturas de sus rubros (las cuentas que
 * no son de inversión, 2.3), por base:
 * - inicial: `ccpetinicialgastosfun` de los años de las dos fechas;
 * - adiciones y reducciones de gastos (`tipo_cuenta = 'G'`), créditos y
 *   contracréditos, aprobados (`estado = 'S'`), del rango de fechas;
 * - disponibilidades (CDP 201 del rango, de cualquier vigencia) y
 *   compromisos (RP 201 del rango y de esos años), menos sus reversiones
 *   (4xx) del rango y de esos años, por rubro y CPC;
 * - obligaciones: órdenes de pago del rango no anuladas ni reversadas, más
 *   los RP de nómina (de `humnomina_aprobado` no anulada, por la fecha de la
 *   nómina);
 * - pagos: egresos del rango no anulados ni reversados (el valor de la
 *   orden) y egresos de nómina (`valordevengado`, sin los tipos SE, PE, DS,
 *   RE y FS).
 * El CPC de cada línea es su `productoservicio`.
 *
 * Diferencias deliberadas: las fuentes se comparan exactas (la legacy usaba
 * `LIKE 'fuente%'`); una nómina aprobada dos veces con el mismo RP cuenta
 * una vez y la reversión de un RP de nómina se resta (la legacy unía las
 * tablas y sumaba ambas cosas); las líneas sin cuenta no cuentan.
 */
final readonly class EjecucionGastosCpcQuery
{
    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
    }

    public function ejecucion(FiltrosGastosCpc $filtros): EjecucionGastosCpc
    {
        $movimientos = [];
        $sinLeer = [];
        $secciones = [];
        foreach ($this->bases as $base) {
            if ($filtros->unidad !== '' && $base->codigo !== $filtros->unidad) {
                continue;
            }
            try {
                $db = $base->conexion();
            } catch (InvalidModificacion) {
                $sinLeer[] = $base->codigo.' - '.$base->nombre;

                continue;
            }
            array_push($movimientos, ...$this->movimientos($db, $filtros, $base->codigo));
            $secciones[$base->codigo] = $this->nombresSecciones($db);
        }

        $clasificador = $this->general()->clasificador($filtros->clasificador);
        if ($clasificador !== null) {
            $movimientos = array_values(array_filter($movimientos, static fn (MovimientoGastoCpc $movimiento): bool => $clasificador->incluye($movimiento->sinCpc())));
        }

        $arbol = (new ArbolGastosCpc($this->catalogo($movimientos, $secciones)))->construir($movimientos, $filtros->soloBienesYServicios);

        return new EjecucionGastosCpc($filtros, $arbol['filas'], $arbol['total'], $sinLeer);
    }

    /**
     * Los movimientos de una base, ya sumados por rubro y CPC.
     *
     * @return list<MovimientoGastoCpc>
     */
    public function movimientos(Connection $db, FiltrosGastosCpc $filtros, string $unidad = ''): array
    {
        $movimientos = [];
        $agregar = function (string $columna, iterable $filas) use (&$movimientos, $unidad): void {
            foreach ($filas as $fila) {
                $movimientos[] = new MovimientoGastoCpc(
                    $columna,
                    round((float) $fila->valor, 2),
                    (string) $fila->cuenta,
                    (string) $fila->seccion,
                    (string) $fila->vigencia_gasto,
                    (string) $fila->fuente,
                    (string) $fila->medio_pago,
                    trim((string) ($fila->cpc ?? '')),
                    $unidad,
                );
            }
        };
        $vigencias = $filtros->vigencias();
        $rango = [$filtros->fechaInicial, $filtros->fechaFinal];

        $inicial = $db->table('ccpetinicialgastosfun as D')->whereIn('D.vigencia', $vigencias);
        $agregar('inicial', $this->sumar($inicial, $filtros, 'D.cuenta', 'D.vigencia_gasto', null));

        foreach ([
            'adicion' => ['ccpet_adiciones', fn (Builder $query) => $query->where('D.tipo_cuenta', 'G')],
            'reduccion' => ['ccpet_reducciones', fn (Builder $query) => $query->where('D.tipo_cuenta', 'G')],
            'credito' => ['ccpet_traslados', fn (Builder $query) => $query->where('D.tipo', 'C')],
            'contracredito' => ['ccpet_traslados', fn (Builder $query) => $query->where('D.tipo', 'R')],
        ] as $columna => [$tabla, $tipo]) {
            $query = $db->table($tabla.' as D')->where('D.estado', 'S')->whereBetween('D.fecha', $rango);
            $tipo($query);
            $agregar($columna, $this->sumar($query, $filtros, 'D.cuenta', 'D.codigo_vigenciag', null));
        }

        $agregar('cdp', $this->documentos($db, $filtros, 'ccpetcdp', vigenciaDelDocumento: false));
        $agregar('rp', $this->documentos($db, $filtros, 'ccpetrp', vigenciaDelDocumento: true));

        $ordenes = $db->table('tesoordenpago_det as D')->join('tesoordenpago as C', 'C.id_orden', '=', 'D.id_orden')
            ->whereBetween('C.fecha', $rango)->whereIn('D.vigencia', $vigencias)->whereNotIn('C.estado', ['R', 'N']);
        $agregar('cxp', $this->sumar($ordenes, $filtros, 'D.cuentap', 'D.codigo_vigenciag', 'D.productoservicio'));
        $agregar('cxp', $this->nomina($db, $filtros));

        $egresos = $db->table('tesoordenpago_det as D')->join('tesoegresos as C', 'C.id_orden', '=', 'D.id_orden')
            ->whereBetween('C.fecha', $rango)->whereIn('D.vigencia', $vigencias)->whereNotIn('C.estado', ['N', 'R']);
        $agregar('egreso', $this->sumar($egresos, $filtros, 'D.cuentap', 'D.codigo_vigenciag', 'D.productoservicio', PagosSql::rubro('C', 'D')));

        $egresosNomina = $db->table('tesoegresosnomina_det as D')->join('tesoegresosnomina as C', 'C.id_egreso', '=', 'D.id_egreso')
            ->whereBetween('C.fecha', $rango)->whereIn('C.vigencia', $vigencias)->where('C.estado', 'S')
            ->whereNotIn('D.tipo', ['SE', 'PE', 'DS', 'RE', 'FS']);
        $agregar('egreso', $this->sumar($egresosNomina, $filtros, 'D.cuentap', 'D.vigencia_gasto', 'D.productoservicio', 'D.valordevengado'));

        return $movimientos;
    }

    /**
     * Las listas de los filtros: las de la ejecución general de gastos
     * (secciones de la red con sus dependencias y la de por defecto,
     * vigencias del gasto, clasificadores de gastos y vigencias sin bloquear).
     *
     * @return array{unidades: list<array{codigo: string, nombre: string, secciones: list<array{codigo: string, nombre: string}>}>, unidad: string, vigencias_gasto: list<array{codigo: string, nombre: string}>, clasificadores: list<array{codigo: string, nombre: string}>, vigencias: list<string>}
     */
    public function opciones(): array
    {
        $opciones = $this->general()->opciones();

        return [
            'unidades' => $opciones['unidades'],
            'unidad' => $opciones['unidad'],
            'vigencias_gasto' => $opciones['vigencias_gasto'],
            'clasificadores' => $opciones['clasificadores'],
            'vigencias' => $opciones['vigencias'],
        ];
    }

    /**
     * Las fuentes con gastos en la vigencia, las mismas que ofrecía la
     * legacy (`ccp-ejecucionpresupuestal-vue.php?action=fuentes`).
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(string $vigencia): array
    {
        return $this->general()->fuentes($vigencia);
    }

    /**
     * Los nombres del árbol: las cuentas de gastos de la última versión, las
     * fuentes, las dependencias de cada base y los CPC de los movimientos.
     *
     * @param  list<MovimientoGastoCpc>  $movimientos
     * @param  array<string, array<string, string>>  $secciones
     */
    public function catalogo(array $movimientos = [], array $secciones = []): CatalogoGastosCpc
    {
        $cuentas = [];
        foreach ($this->propia->table('cuentasccpet')->whereRaw('version = (SELECT MAX(version) FROM cuentasccpet)')->orderBy('id')
            ->selectRaw("IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, tipo")
            ->get() as $cuenta) {
            $cuentas[(string) $cuenta->codigo] ??= ['nombre' => (string) $cuenta->nombre, 'tipo' => (string) $cuenta->tipo];
        }
        $cpc = [];
        foreach ($movimientos as $movimiento) {
            if ($movimiento->cpc !== '') {
                $cpc[$movimiento->cpc] = true;
            }
        }

        return new CatalogoGastosCpc($cuentas, $this->nombresFuentes(), $secciones, $this->nombresCpc(array_map('strval', array_keys($cpc))));
    }

    /**
     * Los nombres de las fuentes CUIPO por código: el primero que aparece,
     * como la legacy (`codigo_fuente LIKE …`, sin mirar la versión).
     *
     * @return array<string, string>
     */
    public function nombresFuentes(): array
    {
        $nombres = [];
        foreach ($this->propia->table('ccpet_fuentes_cuipo')->orderBy('id')->get(['codigo_fuente', 'nombre']) as $fila) {
            $nombres[(string) $fila->codigo_fuente] ??= (string) $fila->nombre;
        }

        return $nombres;
    }

    /**
     * Disponibilidades o compromisos por rubro y CPC: las líneas 201 del
     * rango menos las reversiones (4xx) del rango y de los años de las
     * fechas, unidas a su cabecera por consecutivo, vigencia y tipo de
     * movimiento. Los compromisos solo de documentos de esos años; las
     * disponibilidades de cualquier vigencia, como la legacy. Solo los rubros
     * con algún 201 en el rango.
     */
    private function documentos(Connection $db, FiltrosGastosCpc $filtros, string $tabla, bool $vigenciaDelDocumento): iterable
    {
        $vigencias = $filtros->vigencias();
        $query = $db->table($tabla.'_detalle as D')
            ->join($tabla.' as C', fn ($join) => $join->on('C.consvigencia', '=', 'D.consvigencia')->on('C.vigencia', '=', 'D.vigencia'))
            ->whereBetween('C.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->where(function (Builder $query) use ($vigencias, $vigenciaDelDocumento): void {
                $query->where(function (Builder $q) use ($vigencias, $vigenciaDelDocumento): void {
                    $q->where('C.tipo_mov', '201')->where('D.tipo_mov', '201');
                    if ($vigenciaDelDocumento) {
                        $q->whereIn('C.vigencia', $vigencias);
                    }
                })->orWhere(fn (Builder $q) => $q->where('C.tipo_mov', 'like', '4%')->where('D.tipo_mov', 'like', '4%')->whereIn('D.vigencia', $vigencias));
            });
        $this->filtrar($query, $filtros, 'D.cuenta', 'D.codigo_vigenciag');

        return $query->groupBy('D.cuenta', 'D.fuente', 'D.seccion_presupuestal', 'D.codigo_vigenciag', 'D.medio_pago', 'D.productoservicio')
            ->havingRaw("SUM(C.tipo_mov = '201' AND D.tipo_mov = '201') > 0")
            ->selectRaw("D.cuenta, D.fuente, D.seccion_presupuestal AS seccion, D.codigo_vigenciag AS vigencia_gasto, D.medio_pago, D.productoservicio AS cpc, ROUND(SUM(CASE WHEN C.tipo_mov = '201' THEN D.valor ELSE 0 END), 2) - ROUND(SUM(CASE WHEN C.tipo_mov LIKE '4%' THEN D.valor ELSE 0 END), 2) AS valor")
            ->get();
    }

    /**
     * Las obligaciones de nómina: los RP de las nóminas aprobadas (no
     * anuladas) en el rango, por la fecha de la nómina, de RP no anulados ni
     * reversados, menos sus reversiones.
     */
    private function nomina(Connection $db, FiltrosGastosCpc $filtros): iterable
    {
        $query = $db->table('ccpetrp_detalle as D')
            ->join('ccpetrp as C', fn ($join) => $join->on('C.consvigencia', '=', 'D.consvigencia')->on('C.vigencia', '=', 'D.vigencia')->on('C.tipo_mov', '=', 'D.tipo_mov'))
            ->whereNotIn('C.estado', ['N', 'R'])
            ->whereExists(fn (Builder $q) => $q->from('humnomina_aprobado as HN')
                ->whereColumn('HN.id_rp', 'C.consvigencia')->whereColumn('HN.vigencia', 'C.vigencia')
                ->where('HN.estado', '!=', 'N')->whereBetween('HN.fecha', [$filtros->fechaInicial, $filtros->fechaFinal]));
        $this->filtrar($query, $filtros, 'D.cuenta', 'D.codigo_vigenciag');

        return $query->groupBy('D.cuenta', 'D.fuente', 'D.seccion_presupuestal', 'D.codigo_vigenciag', 'D.medio_pago', 'D.productoservicio')
            ->selectRaw("D.cuenta, D.fuente, D.seccion_presupuestal AS seccion, D.codigo_vigenciag AS vigencia_gasto, D.medio_pago, D.productoservicio AS cpc, SUM(CASE WHEN C.tipo_mov LIKE '4%' THEN -D.valor ELSE D.valor END) AS valor")
            ->get();
    }

    /**
     * Suma una tabla por rubro (y CPC, si la columna se da) con los filtros.
     */
    private function sumar(Builder $query, FiltrosGastosCpc $filtros, string $cuenta, string $vigenciaGasto, ?string $cpc, string $valor = 'D.valor'): iterable
    {
        $this->filtrar($query, $filtros, $cuenta, $vigenciaGasto);
        $agrupar = [$cuenta, 'D.fuente', 'D.seccion_presupuestal', $vigenciaGasto, 'D.medio_pago'];
        if ($cpc !== null) {
            $agrupar[] = $cpc;
        }

        return $query->groupBy(...$agrupar)
            ->selectRaw("{$cuenta} AS cuenta, D.fuente, D.seccion_presupuestal AS seccion, {$vigenciaGasto} AS vigencia_gasto, D.medio_pago, ".($cpc ?? "''")." AS cpc, SUM({$valor}) AS valor")
            ->get();
    }

    /**
     * Los filtros comunes. Sin inversión (2.3) ni líneas sin cuenta. Sin un
     * filtro, la legacy igual pedía `LIKE '%'`, que deja fuera los valores
     * nulos: aquí también.
     */
    private function filtrar(Builder $query, FiltrosGastosCpc $filtros, string $cuenta, string $vigenciaGasto): void
    {
        $query->where($cuenta, '!=', '')->where($cuenta, 'not like', '2.3%');
        if ($filtros->soloBienesYServicios) {
            $query->where($cuenta, 'like', FiltrosGastosCpc::BIENES_Y_SERVICIOS.'%');
        }
        foreach ([['D.seccion_presupuestal', $filtros->seccion], ['D.medio_pago', $filtros->medioPago], [$vigenciaGasto, $filtros->vigenciaGasto]] as [$columna, $valor]) {
            if ($valor !== '') {
                $query->where($columna, $valor);
            } else {
                $query->whereNotNull($columna);
            }
        }
        if ($filtros->fuentes !== []) {
            $query->whereIn('D.fuente', $filtros->fuentes);
        } else {
            $query->whereNotNull('D.fuente');
        }
    }

    /**
     * Los nombres de las dependencias de una base, por código.
     *
     * @return array<string, string>
     */
    private function nombresSecciones(Connection $db): array
    {
        return $db->table('pptoseccion_presupuestal')->orderBy('id_seccion_presupuestal')->get(['id_seccion_presupuestal AS codigo', 'nombre'])
            ->mapWithKeys(fn (object $fila): array => [(string) $fila->codigo => (string) $fila->nombre])->all();
    }

    /**
     * Los nombres de los CPC, como la legacy: de bienes transportables si
     * empiezan por 0 a 4, de servicios si empiezan por 5 a 9; el primero que
     * aparece, sin mirar la versión.
     *
     * @param  list<string>  $codigos
     * @return array<string, string>
     */
    public function nombresCpc(array $codigos): array
    {
        $nombres = [];
        foreach (['ccpetbienestransportables' => '/^[0-4]/', 'ccpetservicios' => '/^[5-9]/'] as $tabla => $patron) {
            $deLaTabla = array_values(array_filter($codigos, fn (string $codigo): bool => preg_match($patron, $codigo) === 1));
            if ($deLaTabla === []) {
                continue;
            }
            foreach ($this->propia->table($tabla)->whereIn('grupo', $deLaTabla)->orderBy('id')->get(['grupo', 'titulo']) as $fila) {
                $nombres[(string) $fila->grupo] ??= (string) $fila->titulo;
            }
        }

        return $nombres;
    }

    private function general(): EjecucionGastosQuery
    {
        return new EjecucionGastosQuery($this->propia, $this->bases);
    }
}
