<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Tesoreria\Egreso\PagosSql;

/**
 * Lee la ejecución presupuestal de gastos de las bases de la red. Reemplaza
 * vue/presupuesto_ccp/ccp-ejecucionpresupuestal-vue.php
 * (`action=presupuestoInicial`) con sus mismas lecturas, por base:
 * - inicial: `ccpetinicialgastosfun` (sin fecha) y los proyectos de la
 *   vigencia (`ccpproyectospresupuesto_presupuesto`, CSF más SSF);
 * - adiciones, reducciones, créditos y contracréditos del rango de fechas;
 * - disponibilidades y compromisos (`tipo_mov` 201) del rango menos sus
 *   reversiones (4xx) del rango: en funcionamiento por rubro, en inversión
 *   por documento, como la legacy;
 * - obligaciones: órdenes de pago del rango no anuladas ni reversadas, más
 *   los compromisos de nómina (RP de `humnomina_aprobado` no anulada);
 * - pagos: egresos del rango (el valor de la orden) y egresos de nómina
 *   (`valordevengado`, sin los tipos SE, PE, DS, RE y FS).
 * Funcionamiento son las cuentas 2.1, 2.2 y 2.4; inversión, la 2.3 (y las
 * adiciones, reducciones y traslados con programático).
 *
 * Diferencias deliberadas: las fuentes se comparan exactas (la legacy usaba
 * `LIKE '%fuente%'` por cada fuente elegida, y una fuente que contiene a otra
 * se sumaba dos veces); una nómina aprobada dos veces con el mismo RP cuenta
 * una vez (la legacy unía la tabla y duplicaba la obligación).
 */
final readonly class EjecucionGastosQuery
{
    private const array FUNCIONAMIENTO = ['2.1', '2.2', '2.4'];

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
    }

    public function ejecucion(FiltrosEjecucion $filtros): EjecucionGastos
    {
        $lectura = $this->leer($filtros);
        $clasificador = $this->clasificador($filtros->clasificador);
        $movimientos = $clasificador === null ? $lectura->movimientos : array_values(array_filter($lectura->movimientos, $clasificador->incluye(...)));

        $filas = (new ArbolEjecucionGastos($lectura->catalogo, $lectura->unidades))->construir($movimientos);

        return new EjecucionGastos($filtros, $filas['funcionamiento'], $filas['inversion'], $lectura->sinLeer);
    }

    /**
     * Los movimientos de las bases de la red (solo la elegida, si hay una)
     * con el catálogo de nombres y los proyectos de esas bases. Una base que
     * no se puede abrir queda en `sinLeer`.
     *
     * @param  bool  $porCuenta  ver movimientos()
     */
    public function leer(FiltrosEjecucion $filtros, bool $porCuenta = false): LecturaEjecucion
    {
        $movimientos = [];
        $sinLeer = [];
        $unidades = [];
        $proyectos = [];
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
            $unidades[$base->codigo] = $base->nombre;
            array_push($movimientos, ...$this->movimientos($db, $filtros, $base->codigo, $porCuenta));
            $proyectos += $this->proyectos($db, $filtros->vigencias());
        }

        return new LecturaEjecucion($movimientos, $this->catalogo($proyectos), $unidades, $sinLeer);
    }

    /**
     * Los movimientos de una base, ya sumados por rubro.
     *
     * @param  bool  $porCuenta  la ejecución de inversión (no su presupuesto, que se guarda por proyecto) separada además por cuenta CCPET y CPC
     * @return list<Movimiento>
     */
    public function movimientos(Connection $db, FiltrosEjecucion $filtros, string $unidad = '', bool $porCuenta = false): array
    {
        $movimientos = [];
        $funcionamiento = function (string $columna, iterable $filas) use (&$movimientos, $unidad): void {
            foreach ($filas as $fila) {
                $movimientos[] = Movimiento::funcionamiento($columna, round((float) $fila->valor, 2), (string) $fila->cuenta, (string) $fila->fuente, (string) $fila->seccion, (string) $fila->vigencia_gasto, (string) $fila->medio_pago, $unidad);
            }
        };
        $inversion = function (string $columna, iterable $filas) use (&$movimientos, $unidad): void {
            foreach ($filas as $fila) {
                $movimientos[] = Movimiento::inversion($columna, round((float) $fila->valor, 2), (string) $fila->programatico, (string) $fila->bpim, (string) $fila->fuente, (string) $fila->seccion, (string) $fila->vigencia_gasto, (string) $fila->medio_pago, $unidad, trim((string) ($fila->cuenta ?? '')), trim((string) ($fila->cpc ?? '')));
            }
        };

        $funcionamiento('inicial', $this->inicialFuncionamiento($db, $filtros));
        foreach (['adicion' => ['ccpet_adiciones', null], 'reduccion' => ['ccpet_reducciones', null], 'credito' => ['ccpet_traslados', 'C'], 'contracredito' => ['ccpet_traslados', 'R']] as $columna => [$tabla, $tipo]) {
            $funcionamiento($columna, $this->modificacionFuncionamiento($db, $filtros, $tabla, $tipo));
        }
        $funcionamiento('cdp', $this->documentoFuncionamiento($db, $filtros, 'ccpetcdp'));
        $funcionamiento('rp', $this->documentoFuncionamiento($db, $filtros, 'ccpetrp'));
        $funcionamiento('cxp', $this->documentoFuncionamiento($db, $filtros, 'ccpetrp', soloNomina: true));
        $funcionamiento('cxp', $this->ordenesFuncionamiento($db, $filtros));
        $funcionamiento('egreso', $this->egresosFuncionamiento($db, $filtros));
        $funcionamiento('egreso', $this->egresosNomina($db, $filtros, inversion: false));

        if ($filtros->incluyeInversion()) {
            $inversion('inicial', $this->inicialInversion($db, $filtros));
            foreach (['adicion' => ['ccpet_adiciones', null], 'reduccion' => ['ccpet_reducciones', null], 'credito' => ['ccpet_traslados', 'C'], 'contracredito' => ['ccpet_traslados', 'R']] as $columna => [$tabla, $tipo]) {
                $inversion($columna, $this->modificacionInversion($db, $filtros, $tabla, $tipo));
            }
        }
        $inversion('cdp', $this->documentoInversion($db, $filtros, 'ccpetcdp', porCuenta: $porCuenta));
        $inversion('rp', $this->documentoInversion($db, $filtros, 'ccpetrp', porCuenta: $porCuenta));
        $inversion('cxp', $this->documentoInversion($db, $filtros, 'ccpetrp', soloNomina: true, porCuenta: $porCuenta));
        $inversion('cxp', $this->ordenesInversion($db, $filtros, $porCuenta));
        $inversion('egreso', $this->egresosInversion($db, $filtros, $porCuenta));
        $inversion('egreso', $this->egresosNomina($db, $filtros, inversion: true, porCuenta: $porCuenta));

        return $movimientos;
    }

    /**
     * Las listas de los filtros: las secciones presupuestales de la red
     * (`redglobal`) con sus dependencias y la que se elige por defecto,
     * vigencias del gasto, tipos de gasto y clasificadores.
     *
     * @return array{unidades: list<array{codigo: string, nombre: string, secciones: list<array{codigo: string, nombre: string}>}>, unidad: string, vigencias_gasto: list<array{codigo: string, nombre: string}>, tipos_gasto: list<array{codigo: string, nombre: string}>, clasificadores: list<array{codigo: string, nombre: string}>, vigencias: list<string>}
     */
    public function opciones(): array
    {
        $unidades = [];
        foreach ($this->bases as $base) {
            try {
                $secciones = $base->conexion()->table('pptoseccion_presupuestal')->where('estado', 'S')
                    ->groupBy('id_seccion_presupuestal')->orderBy('id_seccion_presupuestal')
                    ->selectRaw('id_seccion_presupuestal AS codigo, MIN(nombre) AS nombre')->get()
                    ->map(fn (object $fila): array => ['codigo' => str_pad((string) $fila->codigo, 2, '0', STR_PAD_LEFT), 'nombre' => (string) $fila->nombre])->all();
            } catch (InvalidModificacion) {
                $secciones = [];
            }
            $unidades[] = ['codigo' => $base->codigo, 'nombre' => $base->nombre, 'secciones' => $secciones];
        }
        $lista = static fn (iterable $filas): array => array_values(array_map(fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre], [...$filas]));

        return [
            'unidades' => $unidades,
            'unidad' => self::unidadPorDefecto($this->bases),
            'vigencias_gasto' => $lista($this->propia->table('ccpet_vigenciadelgasto')
                ->whereRaw('version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto)')->orderBy('codigo')->get(['codigo', 'nombre'])),
            'tipos_gasto' => $lista($this->propia->table('ccpettipo_gasto')->where('estado', 'S')->orderBy('inicio_cuenta')
                ->get(['inicio_cuenta AS codigo', 'nombre'])),
            'clasificadores' => $this->clasificadores(),
            'vigencias' => $this->propia->table('admbloqueoanio')->where('bloqueado', 'N')->orderByDesc('anio')->pluck('anio')
                ->map(fn (mixed $anio): string => (string) $anio)->values()->all(),
        ];
    }

    /**
     * La sección presupuestal que la pantalla trae elegida: Administración
     * central, reconocida por el nombre que tiene en `redglobal` (con o sin
     * tildes). Si ninguna se llama así, la primera de la red, que es la que
     * elegía la legacy.
     *
     * @param  list<SeccionRed>  $bases
     */
    public static function unidadPorDefecto(array $bases): string
    {
        foreach ($bases as $base) {
            $nombre = strtr(mb_strtolower($base->nombre), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
            if (preg_match('/\badministracion\s+central\b/', $nombre) === 1) {
                return $base->codigo;
            }
        }

        return $bases[0]->codigo ?? '';
    }

    /**
     * Las fuentes con gastos en la vigencia (inicial, adiciones de gastos,
     * créditos y proyectos de la base propia), con su nombre, como
     * `action=fuentes` de la legacy.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(string $vigencia): array
    {
        $usadas = $this->propia->table('ccpetinicialgastosfun')->where('vigencia', $vigencia)->distinct()->pluck('fuente')
            ->merge($this->propia->table('ccpet_adiciones')->where('vigencia', $vigencia)->where('tipo_cuenta', 'G')->distinct()->pluck('fuente'))
            ->merge($this->propia->table('ccpet_traslados')->where('vigencia', $vigencia)->where('tipo', 'C')->distinct()->pluck('fuente'))
            ->merge($this->propia->table('ccpproyectospresupuesto as P')->join('ccpproyectospresupuesto_presupuesto as D', 'D.codproyecto', '=', 'P.id')
                ->where('P.vigencia', $vigencia)->distinct()->pluck('D.id_fuente'))
            ->map(fn (mixed $fuente): string => trim((string) $fuente))->filter()->unique()->sort()->values();
        $nombres = $this->nombresFuentes();

        return $usadas->map(fn (string $fuente): array => ['codigo' => $fuente, 'nombre' => $nombres[$fuente] ?? ''])->all();
    }

    /**
     * @param  array<string, array{nombre: string, subprogramas: array<string, string>}>  $proyectos
     */
    public function catalogo(array $proyectos = []): CatalogoEjecucion
    {
        $db = $this->propia;
        $cuentas = [];
        foreach ($db->table('cuentasccpet')->whereRaw('version = (SELECT MAX(version) FROM cuentasccpet)')->orderBy('id')
            ->selectRaw("IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, tipo")
            ->get() as $cuenta) {
            $cuentas[(string) $cuenta->codigo] = ['nombre' => (string) $cuenta->nombre, 'tipo' => (string) $cuenta->tipo];
        }
        $nombres = static fn (string $tabla, string $codigo, string $nombre): array => $db->table($tabla)
            ->whereRaw("version = (SELECT MAX(version) FROM {$tabla})")->orderBy('id')->get([$codigo.' AS codigo', $nombre.' AS nombre'])
            ->mapWithKeys(fn (object $fila): array => [(string) $fila->codigo => (string) $fila->nombre])->all();

        return new CatalogoEjecucion(
            $cuentas,
            $nombres('ccpetsectores', 'codigo', 'nombre'),
            $nombres('ccpetprogramas', 'codigo', 'nombre'),
            $nombres('ccpetprogramas', 'codigo_subprograma', 'nombre_subprograma'),
            $nombres('ccpetproductos', 'cod_producto', 'producto'),
            $nombres('ccpetproductos', 'codigo_indicador', 'indicador_producto'),
            $proyectos,
            $this->nombresFuentes(),
        );
    }

    /**
     * Los proyectos del banco de la base, por BPIN: el nombre y el
     * subprograma de cada programático (los de las vigencias pedidas mandan).
     *
     * @param  list<string>  $vigencias
     * @return array<string, array{nombre: string, subprogramas: array<string, string>}>
     */
    public function proyectos(Connection $db, array $vigencias): array
    {
        $proyectos = [];
        $filas = $db->table('ccpproyectospresupuesto as P')
            ->leftJoin('ccpproyectospresupuesto_productos as R', 'R.codproyecto', '=', 'P.id')
            ->orderByRaw('P.vigencia IN ('.implode(',', array_fill(0, count($vigencias), '?')).')', $vigencias)
            ->orderBy('P.vigencia')->orderBy('P.id')
            ->get(['P.codigo', 'P.nombre', 'R.indicador', 'R.subprograma']);
        foreach ($filas as $fila) {
            $bpim = (string) $fila->codigo;
            $proyectos[$bpim]['nombre'] = (string) $fila->nombre;
            $proyectos[$bpim]['subprogramas'] ??= [];
            if ($fila->indicador !== null && (string) $fila->subprograma !== '') {
                $proyectos[$bpim]['subprogramas'][(string) $fila->indicador] = (string) $fila->subprograma;
            }
        }

        return $proyectos;
    }

    /**
     * Los rubros de un clasificador de gastos, para filtrar cualquiera de las
     * ejecuciones de gastos. Vacío es sin clasificador.
     */
    public function clasificador(string $numero): ?ClasificadorRubros
    {
        return $numero === '' ? null : ClasificadorRubros::desde(
            $this->propia->table('ccpet_clasificadorgastos_det')->where('id_clasificador', $numero)->where('tipo', 'C')
                ->orderBy('rubros')->pluck('rubros')->map(fn (mixed $rubro): string => (string) $rubro)->values()->all(),
        );
    }

    /**
     * Los clasificadores de gastos que se pueden elegir en las ejecuciones:
     * los activos. La legacy ofrecía también los anulados.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function clasificadores(): array
    {
        return $this->propia->table('ccpet_clasificadorgastos_cab')->where('estado', '1')->orderBy('id')->get(['id', 'nombre'])
            ->map(fn (object $fila): array => ['codigo' => (string) $fila->id, 'nombre' => (string) $fila->nombre])->values()->all();
    }

    /**
     * Los nombres de las fuentes CUIPO de la versión vigente, por código.
     *
     * @return array<string, string>
     */
    public function nombresFuentes(): array
    {
        return $this->propia->table('ccpet_fuentes_cuipo')->whereRaw('version = (SELECT MAX(version) FROM ccpet_fuentes_cuipo)')
            ->get(['codigo_fuente', 'nombre'])->mapWithKeys(fn (object $fila): array => [(string) $fila->codigo_fuente => (string) $fila->nombre])->all();
    }

    private function inicialFuncionamiento(Connection $db, FiltrosEjecucion $filtros): iterable
    {
        $query = $db->table('ccpetinicialgastosfun')->whereIn('vigencia', $filtros->vigencias());
        $this->filtrar($query, $filtros, 'seccion_presupuestal', 'medio_pago', 'vigencia_gasto', 'fuente', 'cuenta');

        return $query->groupBy('cuenta', 'fuente', 'seccion_presupuestal', 'vigencia_gasto', 'medio_pago')
            ->selectRaw('cuenta, fuente, seccion_presupuestal AS seccion, vigencia_gasto, medio_pago, SUM(valor) AS valor')->get();
    }

    private function modificacionFuncionamiento(Connection $db, FiltrosEjecucion $filtros, string $tabla, ?string $tipo): iterable
    {
        $query = $db->table($tabla)->whereIn('vigencia', $filtros->vigencias())
            ->whereIn(new Expression('SUBSTRING(cuenta, 1, 3)'), self::FUNCIONAMIENTO)
            ->whereBetween('fecha', [$filtros->fechaInicial, $filtros->fechaFinal]);
        if ($tipo !== null) {
            $query->where('tipo', $tipo);
        }
        $this->filtrar($query, $filtros, 'seccion_presupuestal', 'medio_pago', 'codigo_vigenciag', 'fuente', 'cuenta');

        return $query->groupBy('cuenta', 'fuente', 'seccion_presupuestal', 'codigo_vigenciag', 'medio_pago')
            ->selectRaw('cuenta, fuente, seccion_presupuestal AS seccion, codigo_vigenciag AS vigencia_gasto, medio_pago, SUM(valor) AS valor')->get();
    }

    /**
     * Disponibilidades o compromisos de funcionamiento: por rubro, los 201
     * del rango menos las reversiones del rango, cada suma a dos decimales;
     * solo los rubros con algún 201 en el rango. Con `soloNomina`, los
     * compromisos de las nóminas aprobadas (la obligación de la nómina).
     */
    private function documentoFuncionamiento(Connection $db, FiltrosEjecucion $filtros, string $tabla, bool $soloNomina = false): iterable
    {
        $query = $this->documentos($db, $filtros, $tabla, $soloNomina)
            ->whereIn(new Expression('SUBSTRING(DET.cuenta, 1, 3)'), self::FUNCIONAMIENTO);
        $this->filtrar($query, $filtros, 'DET.seccion_presupuestal', 'DET.medio_pago', 'DET.codigo_vigenciag', 'DET.fuente', 'DET.cuenta');

        return $query->groupBy('DET.cuenta', 'DET.fuente', 'DET.seccion_presupuestal', 'DET.codigo_vigenciag', 'DET.medio_pago')
            ->havingRaw("SUM(CAB.tipo_mov = '201' AND DET.tipo_mov = '201') > 0")
            ->selectRaw("DET.cuenta, DET.fuente, DET.seccion_presupuestal AS seccion, DET.codigo_vigenciag AS vigencia_gasto, DET.medio_pago, ROUND(SUM(CASE WHEN CAB.tipo_mov = '201' AND DET.tipo_mov = '201' THEN DET.valor ELSE 0 END), 2) - ROUND(SUM(CASE WHEN CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' THEN DET.valor ELSE 0 END), 2) AS valor")
            ->get();
    }

    /**
     * Lo mismo en inversión, pero por documento: cada CDP o RP con algún 201
     * en el rango, menos sus propias reversiones del rango. Con `porCuenta`,
     * el 201 se busca en el documento y no en la cuenta, para no perder la
     * reversión de una línea cuya cuenta o CPC no coincide con la del 201.
     */
    private function documentoInversion(Connection $db, FiltrosEjecucion $filtros, string $tabla, bool $soloNomina = false, bool $porCuenta = false): iterable
    {
        $query = $this->documentos($db, $filtros, $tabla, $soloNomina)->where(new Expression('SUBSTRING(DET.cuenta, 1, 3)'), '2.3');
        $this->filtrar($query, $filtros, 'DET.seccion_presupuestal', 'DET.medio_pago', 'DET.codigo_vigenciag', 'DET.fuente', 'DET.cuenta');

        if ($porCuenta) {
            $query->whereExists(fn (Builder $q) => $q->from($tabla.' as ORIGEN')
                ->whereColumn('ORIGEN.consvigencia', 'CAB.consvigencia')->whereColumn('ORIGEN.vigencia', 'CAB.vigencia')->where('ORIGEN.tipo_mov', '201')
                ->whereBetween('ORIGEN.fecha', [$filtros->fechaInicial, $filtros->fechaFinal]));
            self::separarPorCuenta($query, 'DET.cuenta', 'DET.productoservicio');
        } else {
            $query->havingRaw("SUM(CAB.tipo_mov = '201' AND DET.tipo_mov = '201') > 0");
        }

        return $query->groupBy('DET.seccion_presupuestal', 'DET.bpim', 'DET.fuente', 'DET.medio_pago', 'DET.indicador_producto', 'DET.codigo_vigenciag', 'CAB.consvigencia', 'CAB.vigencia')
            ->selectRaw("DET.indicador_producto AS programatico, DET.bpim, DET.fuente, DET.seccion_presupuestal AS seccion, DET.codigo_vigenciag AS vigencia_gasto, DET.medio_pago, SUM(CASE WHEN CAB.tipo_mov = '201' AND DET.tipo_mov = '201' THEN DET.valor ELSE 0 END) - SUM(CASE WHEN CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' THEN DET.valor ELSE 0 END) AS valor")
            ->get();
    }

    /**
     * Las líneas de los documentos con su cabecera, unidas como la legacy:
     * por consecutivo y vigencia, el 201 con el 201 y la reversión con la
     * reversión.
     */
    private function documentos(Connection $db, FiltrosEjecucion $filtros, string $tabla, bool $soloNomina): Builder
    {
        $query = $db->table($tabla.'_detalle as DET')
            ->join($tabla.' as CAB', fn ($join) => $join->on('CAB.consvigencia', '=', 'DET.consvigencia')->on('CAB.vigencia', '=', 'DET.vigencia'))
            ->whereBetween('CAB.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereIn('DET.vigencia', $filtros->vigencias())
            ->whereRaw("((CAB.tipo_mov = '201' AND DET.tipo_mov = '201') OR (CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%'))");
        if ($soloNomina) {
            $query->whereExists(fn (Builder $q) => $q->from('humnomina_aprobado as HN')
                ->whereColumn('HN.id_rp', 'CAB.consvigencia')->whereColumn('HN.vigencia', 'CAB.vigencia')->where('HN.estado', '!=', 'N'));
        }

        return $query;
    }

    private function ordenesFuncionamiento(Connection $db, FiltrosEjecucion $filtros): iterable
    {
        $query = $this->ordenes($db, $filtros)->whereIn(new Expression('SUBSTRING(DET.cuentap, 1, 3)'), self::FUNCIONAMIENTO);

        return $query->groupBy('DET.cuentap', 'DET.fuente', 'DET.seccion_presupuestal', 'DET.codigo_vigenciag', 'DET.medio_pago')
            ->selectRaw('DET.cuentap AS cuenta, DET.fuente, DET.seccion_presupuestal AS seccion, DET.codigo_vigenciag AS vigencia_gasto, DET.medio_pago, SUM(DET.valor) AS valor')->get();
    }

    private function ordenesInversion(Connection $db, FiltrosEjecucion $filtros, bool $porCuenta = false): iterable
    {
        $query = $this->ordenes($db, $filtros)->where(new Expression('SUBSTRING(DET.cuentap, 1, 3)'), '2.3');
        if ($porCuenta) {
            self::separarPorCuenta($query, 'DET.cuentap', 'DET.productoservicio');
        }

        return $query->groupBy('DET.seccion_presupuestal', 'DET.bpim', 'DET.fuente', 'DET.medio_pago', 'DET.indicador_producto', 'DET.codigo_vigenciag')
            ->selectRaw('DET.indicador_producto AS programatico, DET.bpim, DET.fuente, DET.seccion_presupuestal AS seccion, DET.codigo_vigenciag AS vigencia_gasto, DET.medio_pago, SUM(DET.valor) AS valor')->get();
    }

    private function ordenes(Connection $db, FiltrosEjecucion $filtros): Builder
    {
        $query = $db->table('tesoordenpago_det as DET')->join('tesoordenpago as CAB', 'CAB.id_orden', '=', 'DET.id_orden')
            ->whereBetween('CAB.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereIn('DET.vigencia', $filtros->vigencias())
            ->whereNotIn('CAB.estado', ['R', 'N']);
        $this->filtrar($query, $filtros, 'DET.seccion_presupuestal', 'DET.medio_pago', 'DET.codigo_vigenciag', 'DET.fuente', 'DET.cuentap');

        return $query;
    }

    private function egresosFuncionamiento(Connection $db, FiltrosEjecucion $filtros): iterable
    {
        return $this->egresos($db, $filtros)->whereIn(new Expression('SUBSTRING(TD.cuentap, 1, 3)'), self::FUNCIONAMIENTO)
            ->groupBy('TD.cuentap', 'TD.fuente', 'TD.seccion_presupuestal', 'TD.codigo_vigenciag', 'TD.medio_pago')
            ->selectRaw('TD.cuentap AS cuenta, TD.fuente, TD.seccion_presupuestal AS seccion, TD.codigo_vigenciag AS vigencia_gasto, TD.medio_pago, SUM('.PagosSql::rubro('TE', 'TD').') AS valor')->get();
    }

    private function egresosInversion(Connection $db, FiltrosEjecucion $filtros, bool $porCuenta = false): iterable
    {
        $query = $this->egresos($db, $filtros)->where(new Expression('SUBSTRING(TD.cuentap, 1, 3)'), '2.3');
        if ($porCuenta) {
            self::separarPorCuenta($query, 'TD.cuentap', 'TD.productoservicio');
        }

        return $query->groupBy('TD.seccion_presupuestal', 'TD.bpim', 'TD.fuente', 'TD.medio_pago', 'TD.indicador_producto', 'TD.codigo_vigenciag')
            ->selectRaw('TD.indicador_producto AS programatico, TD.bpim, TD.fuente, TD.seccion_presupuestal AS seccion, TD.codigo_vigenciag AS vigencia_gasto, TD.medio_pago, SUM('.PagosSql::rubro('TE', 'TD').') AS valor')->get();
    }

    /**
     * Las órdenes pagadas: por cada egreso del rango no anulado ni reversado,
     * lo que pagó de cada rubro (PagosSql).
     */
    private function egresos(Connection $db, FiltrosEjecucion $filtros): Builder
    {
        $query = $db->table('tesoordenpago_det as TD')->join('tesoegresos as TE', 'TE.id_orden', '=', 'TD.id_orden')
            ->whereIn('TD.vigencia', $filtros->vigencias())
            ->whereBetween('TE.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereNotIn('TE.estado', ['N', 'R']);
        $this->filtrar($query, $filtros, 'TD.seccion_presupuestal', 'TD.medio_pago', 'TD.codigo_vigenciag', 'TD.fuente', 'TD.cuentap');

        return $query;
    }

    private function egresosNomina(Connection $db, FiltrosEjecucion $filtros, bool $inversion, bool $porCuenta = false): iterable
    {
        $query = $db->table('tesoegresosnomina_det as TD')->join('tesoegresosnomina as TE', 'TE.id_egreso', '=', 'TD.id_egreso')
            ->whereIn('TE.vigencia', $filtros->vigencias())
            ->whereBetween('TE.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->where('TE.estado', 'S')
            ->whereNotIn('TD.tipo', ['SE', 'PE', 'DS', 'RE', 'FS']);
        $this->filtrar($query, $filtros, 'TD.seccion_presupuestal', 'TD.medio_pago', 'TD.vigencia_gasto', 'TD.fuente', 'TD.cuentap');
        if ($inversion) {
            if ($porCuenta) {
                self::separarPorCuenta($query, 'TD.cuentap', 'TD.productoservicio');
            }

            return $query->where(new Expression('SUBSTRING(TD.cuentap, 1, 3)'), '2.3')
                ->groupBy('TD.seccion_presupuestal', 'TD.bpin', 'TD.fuente', 'TD.medio_pago', 'TD.indicador_producto', 'TD.vigencia_gasto')
                ->selectRaw('TD.indicador_producto AS programatico, TD.bpin AS bpim, TD.fuente, TD.seccion_presupuestal AS seccion, TD.vigencia_gasto, TD.medio_pago, SUM(TD.valordevengado) AS valor')->get();
        }

        return $query->whereIn(new Expression('SUBSTRING(TD.cuentap, 1, 3)'), self::FUNCIONAMIENTO)
            ->groupBy('TD.cuentap', 'TD.fuente', 'TD.seccion_presupuestal', 'TD.vigencia_gasto', 'TD.medio_pago')
            ->selectRaw('TD.cuentap AS cuenta, TD.fuente, TD.seccion_presupuestal AS seccion, TD.vigencia_gasto, TD.medio_pago, SUM(TD.valordevengado) AS valor')->get();
    }

    private function inicialInversion(Connection $db, FiltrosEjecucion $filtros): iterable
    {
        $query = $db->table('ccpproyectospresupuesto as CP')->join('ccpproyectospresupuesto_presupuesto as CPD', 'CPD.codproyecto', '=', 'CP.id')
            ->whereIn('CP.vigencia', $filtros->vigencias());
        $this->filtrar($query, $filtros, 'CP.idunidadej', 'CPD.medio_pago', 'CPD.vigencia_gasto', 'CPD.id_fuente', null);

        return $query->get(['CPD.indicador_producto AS programatico', 'CP.codigo AS bpim', 'CPD.id_fuente AS fuente', 'CP.idunidadej AS seccion', 'CPD.vigencia_gasto', 'CPD.medio_pago', $db->raw('CPD.valorcsf + CPD.valorssf AS valor')]);
    }

    /**
     * Adiciones, reducciones y traslados de inversión: los que tienen
     * programático (los traslados, como la legacy, los que tienen BPIN).
     */
    private function modificacionInversion(Connection $db, FiltrosEjecucion $filtros, string $tabla, ?string $tipo): iterable
    {
        $query = $db->table($tabla)->whereIn('vigencia', $filtros->vigencias())
            ->whereBetween('fecha', [$filtros->fechaInicial, $filtros->fechaFinal]);
        if ($tipo !== null) {
            $query->where('tipo', $tipo)->where('bpim', '!=', '');
        } else {
            $query->where('programatico', '!=', '');
        }
        $this->filtrar($query, $filtros, 'seccion_presupuestal', 'medio_pago', 'codigo_vigenciag', 'fuente', null);

        return $query->groupBy('seccion_presupuestal', 'bpim', 'fuente', 'medio_pago', 'programatico', 'codigo_vigenciag')
            ->selectRaw('programatico, bpim, fuente, seccion_presupuestal AS seccion, codigo_vigenciag AS vigencia_gasto, medio_pago, SUM(valor) AS valor')->get();
    }

    /**
     * Agrupa además por la cuenta CCPET y el CPC de la línea.
     */
    private static function separarPorCuenta(Builder $query, string $cuenta, string $cpc): void
    {
        $query->groupBy($cuenta, $cpc)->selectRaw("{$cuenta} AS cuenta, {$cpc} AS cpc");
    }

    /**
     * Los filtros comunes, con los nombres de columna de cada tabla.
     */
    private function filtrar(Builder $query, FiltrosEjecucion $filtros, string $seccion, string $medio, string $vigenciaGasto, string $fuente, ?string $cuenta): void
    {
        if ($filtros->seccion !== '') {
            $query->where($seccion, $filtros->seccion);
        }
        if ($filtros->medioPago !== '') {
            $query->where($medio, $filtros->medioPago);
        }
        if ($filtros->vigenciaGasto !== '') {
            $query->where($vigenciaGasto, $filtros->vigenciaGasto);
        }
        if ($filtros->fuentes !== []) {
            $query->whereIn($fuente, $filtros->fuentes);
        }
        if ($cuenta !== null && $filtros->tipoGasto !== '') {
            $query->where($cuenta, 'like', $filtros->tipoGasto.'%');
        }
    }
}
