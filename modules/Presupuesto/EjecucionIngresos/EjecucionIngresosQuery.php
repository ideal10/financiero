<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Modules\Presupuesto\ClasificadorIngresos\RubroClasificador;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Lee la ejecución presupuestal de ingresos de las bases de la red. Reemplaza
 * presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.php
 * (`action=datosFormulario`) con sus mismas lecturas, por base:
 * - inicial: `ccpetinicialing` de las vigencias, sin los valores en cero;
 * - adiciones y reducciones de ingresos (`tipo_cuenta = 'I'`) activas del
 *   rango; las adiciones con su clasificador;
 * - recaudos del rango: recibos de caja (sin los tipo R), ingresos sin
 *   recibo, bienes y servicios, tránsito (sin recibo e impuesto vehicular),
 *   notas bancarias, recaudos de transferencias, retenciones de egresos, de
 *   órdenes de pago (las 201 sin reversión 401) y de pagos a terceros de
 *   vigencias anteriores, retenciones de industria y comercio, recaudos y
 *   acuerdos de servicios públicos, recibos de servicios públicos antiguos,
 *   superávit (con su clasificador), ingresos sin recibo de servicios
 *   públicos y reservas; cada uno con el CPC de la línea cuando lo tiene.
 * Una tabla que la base no tiene no suma, como en la legacy, que no
 * revisaba el error de la consulta; las líneas sin cuenta tampoco (la legacy
 * las leía pero no tenían dónde mostrarse ni sumaban en ningún mayor).
 *
 * Diferencias deliberadas (docs/es/presupuesto/ejecucion-ingresos.md): las
 * retenciones de industria y comercio suman (la legacy de la general no las
 * leía; la de la ejecución por dependencia, sí); cada recaudo suma
 * una vez en su rubro (la legacy recalculaba los rubros sin recaudo directo
 * con otra suma que contaba dos veces los recaudos de servicios públicos,
 * omitía los de bienes y servicios por una tabla mal escrita y repetía las
 * reservas en otra fila); las fuentes se comparan exactas (la legacy repetía
 * todo por cada fuente con `LIKE 'fuente%'`); entran todas las cuentas con
 * movimientos, no solo las usadas en la vigencia de la fecha inicial.
 */
final readonly class EjecucionIngresosQuery
{
    /**
     * Las tablas de recaudo: la línea (`D`), su cabecera (`C`) y cómo se
     * unen, las condiciones de la cabecera, la fecha, si se filtra por la
     * vigencia de la línea, la columna del CPC y las columnas que cambian de
     * nombre.
     *
     * @var array<string, array{linea: string, cabecera: string, union: string, condiciones: list<string>, fecha: string, vigencia: bool, cpc?: string, cuenta?: string, seccion?: string, medio?: string, vigencia_gasto?: string, clasificador?: string}>
     */
    private const array RECAUDOS = [
        'recibos de caja' => [
            'linea' => 'pptorecibocajappto', 'cabecera' => 'tesoreciboscaja', 'union' => 'C.id_recibos = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')", "NOT(D.tipo = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'ingresos sin recibo' => [
            'linea' => 'pptosinrecibocajappto', 'cabecera' => 'tesosinreciboscaja', 'union' => 'C.id_recibos = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'bienes y servicios' => [
            'linea' => 'pptobienesyservicios', 'cabecera' => 'teso_ingreso_bienes_servicios', 'union' => 'C.id_recibos = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'tránsito sin recibo' => [
            'linea' => 'ppto_trans_sin_recibocajappto', 'cabecera' => 'trans_sin_recibos_cab', 'union' => 'C.id_recibos = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'impuesto vehicular' => [
            'linea' => 'ppto_trans_impuesto_vehicular', 'cabecera' => 'trans_recaudo_impuesto', 'union' => 'C.id = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'notas bancarias' => [
            'linea' => 'pptonotasbanppto', 'cabecera' => 'tesonotasbancarias_cab', 'union' => 'C.id_comp = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'R' OR C.estado = 'N')", 'C.vigencia IN (:vigencias)'], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.cuenta_clasificadora',
        ],
        'recaudos de transferencias' => [
            'linea' => 'pptoingtranppto', 'cabecera' => 'tesorecaudotransferencia', 'union' => 'C.id_recaudo = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'retenciones de egresos' => [
            'linea' => 'pptoretencionpago', 'cabecera' => 'tesoegresos', 'union' => 'C.id_egreso = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N')", "C.tipo_mov = '201'", "D.tipo = 'egreso'", "NOT EXISTS (SELECT 1 FROM tesoegresos AS R WHERE R.id_egreso = C.id_egreso AND R.tipo_mov = '401')"],
            'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'retenciones de pagos de vigencias anteriores' => [
            'linea' => 'pptoretencionotrosegresos', 'cabecera' => 'tesopagotercerosvigant', 'union' => 'C.id_pago = D.idrecibo',
            'condiciones' => ["C.estado = 'S'", "D.tipo = 'egreso'"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'retenciones de órdenes de pago' => [
            'linea' => 'pptoretencionpago', 'cabecera' => 'tesoordenpago', 'union' => 'C.id_orden = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N')", "C.tipo_mov = '201'", "D.tipo = 'orden'", "NOT EXISTS (SELECT 1 FROM tesoordenpago AS R WHERE R.id_orden = C.id_orden AND R.tipo_mov = '401')"],
            'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'recaudos de servicios públicos' => [
            'linea' => 'srv_recaudo_factura_ppto', 'cabecera' => 'srv_recaudo_factura', 'union' => 'C.codigo_recaudo = D.codigo_recaudo',
            'condiciones' => ["NOT(C.estado = 'REVERSADO')"], 'fecha' => 'C.fecha_recaudo', 'vigencia' => true, 'cpc' => 'D.producto_servicio',
        ],
        'acuerdos de servicios públicos' => [
            'linea' => 'srv_acuerdo_ppto', 'cabecera' => 'srv_acuerdo_cab', 'union' => 'C.codigo_acuerdo = D.codigo_acuerdo',
            'condiciones' => ["NOT(C.estado_acuerdo = 'Reversado')"], 'fecha' => 'C.fecha_acuerdo', 'vigencia' => true, 'cpc' => 'D.producto_servicio',
        ],
        'retenciones de industria y comercio' => [
            'linea' => 'tesoindustriaretencione_ppto', 'cabecera' => 'tesoindustriaretenciones_cab', 'union' => 'C.id = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')", "NOT(D.tipo = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'cpc' => 'D.productoservicio',
        ],
        'recibos de servicios públicos antiguos' => [
            'linea' => 'servreciboscaja_det', 'cabecera' => 'servreciboscaja', 'union' => 'C.id_recibos = D.id_recibos',
            'condiciones' => ["C.estado = 'S'"], 'fecha' => 'C.fecha', 'vigencia' => false, 'cuenta' => 'D.cuentapres',
        ],
        'superávit' => [
            'linea' => 'tesosuperavit_det', 'cabecera' => 'tesosuperavit', 'union' => 'C.id = D.id_tesosuperavit',
            'condiciones' => ["C.estado = 'S'"], 'fecha' => 'C.fecha', 'vigencia' => false, 'cuenta' => 'D.rubro', 'clasificador' => 'D.clasificador_superavit',
        ],
        'ingresos sin recibo de servicios públicos' => [
            'linea' => 'pptosinrecibocajaspppto', 'cabecera' => 'tesosinreciboscajasp', 'union' => 'C.id_recibos = D.idrecibo',
            'condiciones' => ["C.estado = 'S'", 'C.vigencia = D.vigencia'], 'fecha' => 'C.fecha', 'vigencia' => true,
        ],
        'reservas' => [
            'linea' => 'tesoreservas_det', 'cabecera' => 'tesoreservas', 'union' => 'C.id = D.id_reserva',
            'condiciones' => ["C.estado = 'S'"], 'fecha' => 'C.fecha', 'vigencia' => false,
            'cuenta' => 'D.rubro', 'seccion' => 'D.clasificacion', 'medio' => 'D.clasificador', 'vigencia_gasto' => 'D.vigencia_gasto',
        ],
    ];

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
    }

    public function ejecucion(FiltrosIngresos $filtros): EjecucionIngresos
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
        if ($filtros->clasificador !== '') {
            $rubros = array_flip($this->rubrosDelClasificador($filtros->clasificador));
            $movimientos = array_values(array_filter($movimientos, fn (MovimientoIngreso $movimiento): bool => isset($rubros[$movimiento->cuenta.'-'.$movimiento->fuente])));
        }

        $arbol = (new ArbolEjecucionIngresos($this->catalogo($movimientos, $secciones)))->construir($movimientos, $filtros->nivel);

        return new EjecucionIngresos($filtros, $arbol['filas'], $arbol['total'], $sinLeer);
    }

    /**
     * Los movimientos de una base, ya sumados.
     *
     * @param  array<string, array<string, mixed>>  $masRecaudos  otras tablas de recaudo, con la forma de RECAUDOS; `valor` es la expresión que se suma (por defecto `D.valor`)
     * @return list<MovimientoIngreso>
     */
    public function movimientos(Connection $db, FiltrosIngresos $filtros, string $unidad = '', array $masRecaudos = []): array
    {
        $tablas = $this->tablas($db);
        $movimientos = [];
        $agregar = function (string $columna, iterable $filas, string $origen = '') use (&$movimientos, $unidad): void {
            foreach ($filas as $fila) {
                if ((string) $fila->cuenta === '') {
                    continue;
                }
                $movimientos[] = new MovimientoIngreso(
                    $columna,
                    round((float) $fila->valor, 2),
                    (string) $fila->cuenta,
                    (string) $fila->seccion,
                    (string) $fila->vigencia_gasto,
                    (string) $fila->fuente,
                    (string) $fila->medio_pago,
                    trim((string) ($fila->cpc ?? '')),
                    (string) ($fila->clasificador ?? ''),
                    $unidad,
                    $origen,
                );
            }
        };

        $inicial = $db->table('ccpetinicialing as D')->whereIn('D.vigencia', $filtros->vigencias())->where('D.valor', '<>', 0);
        $this->filtrar($inicial, $filtros, 'D.seccion_presupuestal', 'D.medio_pago', 'D.vigencia_gasto', 'D.fuente');
        $agregar('inicial', $inicial->groupBy('D.cuenta', 'D.fuente', 'D.seccion_presupuestal', 'D.vigencia_gasto', 'D.medio_pago')
            ->selectRaw('D.cuenta, D.fuente, D.seccion_presupuestal AS seccion, D.vigencia_gasto, D.medio_pago, SUM(D.valor) AS valor')->get());

        foreach (['adicion' => 'ccpet_adiciones', 'reduccion' => 'ccpet_reducciones'] as $columna => $tabla) {
            $query = $db->table($tabla.' as D')->where('D.tipo_cuenta', 'I')->where('D.estado', 'S')
                ->whereBetween('D.fecha', [$filtros->fechaInicial, $filtros->fechaFinal]);
            $this->filtrar($query, $filtros, 'D.seccion_presupuestal', 'D.medio_pago', 'D.codigo_vigenciag', 'D.fuente');
            $clasificador = $columna === 'adicion' ? 'D.clasificador' : "''";
            $agregar($columna, $query->groupBy('D.cuenta', 'D.fuente', 'D.seccion_presupuestal', 'D.codigo_vigenciag', 'D.medio_pago', ...($columna === 'adicion' ? ['D.clasificador'] : []))
                ->selectRaw("D.cuenta, D.fuente, D.seccion_presupuestal AS seccion, D.codigo_vigenciag AS vigencia_gasto, D.medio_pago, {$clasificador} AS clasificador, SUM(D.valor) AS valor")->get());
        }

        foreach ([...self::RECAUDOS, ...$masRecaudos] as $nombre => $fuente) {
            if (! isset($tablas[$fuente['linea']], $tablas[$fuente['cabecera']])) {
                continue;
            }
            try {
                $agregar('recaudo', $this->recaudos($db, $filtros, $fuente), $nombre);
            } catch (QueryException $error) {
                error_log(EjecucionIngresos::TITULO.": no se pudieron leer los {$nombre}: ".$error->getMessage());
            }
        }

        return $movimientos;
    }

    /**
     * Las listas de los filtros: las secciones presupuestales de la red
     * (`redglobal`) con sus dependencias y la que se elige por defecto,
     * vigencias del gasto, clasificadores de ingresos, niveles y vigencias.
     *
     * @return array{unidades: list<array{codigo: string, nombre: string, secciones: list<array{codigo: string, nombre: string}>}>, unidad: string, vigencias_gasto: list<array{codigo: string, nombre: string}>, clasificadores: list<array{codigo: string, nombre: string}>, niveles: list<string>, vigencias: list<string>}
     */
    public function opciones(): array
    {
        $unidades = [];
        foreach ($this->bases as $base) {
            try {
                $secciones = $base->conexion()->table('pptoseccion_presupuestal')->where('estado', 'S')
                    ->groupBy('id_seccion_presupuestal')->orderBy('id_seccion_presupuestal')
                    ->selectRaw('id_seccion_presupuestal AS codigo, MIN(nombre) AS nombre')->get()
                    ->map(fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre])->all();
            } catch (InvalidModificacion) {
                $secciones = [];
            }
            $unidades[] = ['codigo' => $base->codigo, 'nombre' => $base->nombre, 'secciones' => $secciones];
        }
        $lista = static fn (iterable $filas): array => array_values(array_map(fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre], [...$filas]));

        return [
            'unidades' => $unidades,
            'unidad' => EjecucionGastosQuery::unidadPorDefecto($this->bases),
            'vigencias_gasto' => $lista($this->propia->table('ccpet_vigenciadelgasto')
                ->whereRaw('version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto)')->orderBy('codigo')->get(['codigo', 'nombre'])),
            'clasificadores' => $lista($this->propia->table('ccpet_clasificadoringresos_cab')->orderBy('id')->get(['id AS codigo', 'nombre'])),
            'niveles' => FiltrosIngresos::NIVELES,
            'vigencias' => $this->propia->table('admbloqueoanio')->where('bloqueado', 'N')->orderByDesc('anio')->pluck('anio')
                ->map(fn (mixed $anio): string => (string) $anio)->values()->all(),
        ];
    }

    /**
     * Las fuentes con ingresos en la vigencia, con su nombre, como las listaba
     * la legacy (ccp-generarclasificadoringresos.php, eliminada): las del inicial, las
     * adiciones de ingresos, las reservas, el superávit, los recibos, los
     * ingresos sin recibo, las notas bancarias, las transferencias, las
     * retenciones y los recaudos de servicios públicos de la base propia.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(string $vigencia): array
    {
        $db = $this->propia;
        $tablas = $this->tablas($db);
        $usadas = $db->table('ccpetinicialing')->where('vigencia', $vigencia)->distinct()->pluck('fuente')
            ->merge($db->table('ccpet_adiciones')->where('vigencia', $vigencia)->where('tipo_cuenta', 'I')->where('cuenta', '!=', '')->distinct()->pluck('fuente'));
        foreach (['tesoreservas_det' => ['tesoreservas', 'id_reserva'], 'tesosuperavit_det' => ['tesosuperavit', 'id_tesosuperavit']] as $linea => [$cabecera, $id]) {
            if (isset($tablas[$linea], $tablas[$cabecera])) {
                $usadas = $usadas->merge($db->table($linea.' as D')->join($cabecera.' as C', 'C.id', '=', 'D.'.$id)
                    ->where('C.estado', 'S')->where('C.vigencia', $vigencia)->distinct()->pluck('D.fuente'));
            }
        }
        foreach (['pptorecibocajappto', 'pptosinrecibocajappto', 'pptonotasbanppto', 'pptoingtranppto', 'pptoretencionpago', 'tesoindustriaretencione_ppto', 'srv_recaudo_factura_ppto'] as $tabla) {
            if (isset($tablas[$tabla])) {
                $usadas = $usadas->merge($db->table($tabla)->where('vigencia', $vigencia)->distinct()->pluck('fuente'));
            }
        }
        $nombres = $this->nombresFuentes();

        return $usadas->map(fn (mixed $fuente): string => trim((string) $fuente))->filter()->unique()->sort()->values()
            ->map(fn (string $fuente): array => ['codigo' => $fuente, 'nombre' => $nombres[$fuente] ?? ''])->all();
    }

    /**
     * Los nombres del árbol: las cuentas de ingresos de la última versión,
     * las fuentes, las dependencias de cada base, los CPC y los
     * clasificadores que aparecen en los movimientos.
     *
     * @param  list<MovimientoIngreso>  $movimientos
     * @param  array<string, array<string, string>>  $secciones
     */
    public function catalogo(array $movimientos = [], array $secciones = []): CatalogoIngresos
    {
        $db = $this->propia;
        $cuentas = [];
        foreach ($db->table('cuentasingresosccpet')->whereRaw('version = (SELECT MAX(version) FROM cuentasingresosccpet)')->orderBy('id')
            ->selectRaw("IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, tipo")
            ->get() as $cuenta) {
            $cuentas[(string) $cuenta->codigo] ??= ['nombre' => (string) $cuenta->nombre, 'tipo' => (string) $cuenta->tipo];
        }

        $cpc = [];
        $clasificadores = [];
        foreach ($movimientos as $movimiento) {
            if ($movimiento->cpc !== '') {
                $cpc[$movimiento->cpc] = true;
            }
            if ($movimiento->clasificador !== '') {
                $clasificadores[$movimiento->cuenta][$movimiento->clasificador] = true;
            }
        }

        return new CatalogoIngresos(
            $cuentas,
            $this->nombresFuentes(),
            $secciones,
            $this->nombresCpc(array_keys($cpc)),
            $this->nombresClasificadores($clasificadores),
        );
    }

    /**
     * Los nombres de las fuentes CUIPO por código (el primero que aparece,
     * como `encontrarFuente()` de la legacy, que no miraba la versión).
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
     * Un recaudo de una de las tablas de RECAUDOS, sumado por rubro y CPC.
     *
     * @param  array{linea: string, cabecera: string, union: string, condiciones: list<string>, fecha: string, vigencia: bool, cpc?: string, cuenta?: string, seccion?: string, medio?: string, vigencia_gasto?: string, clasificador?: string, valor?: string}  $fuente
     */
    private function recaudos(Connection $db, FiltrosIngresos $filtros, array $fuente): iterable
    {
        $columnas = [
            'cuenta' => $fuente['cuenta'] ?? 'D.cuenta',
            'seccion' => $fuente['seccion'] ?? 'D.seccion_presupuestal',
            'medio' => $fuente['medio'] ?? 'D.medio_pago',
            'vigencia_gasto' => $fuente['vigencia_gasto'] ?? 'D.vigencia_gasto',
            'fuente' => 'D.fuente',
            'cpc' => $fuente['cpc'] ?? "''",
            'clasificador' => $fuente['clasificador'] ?? "''",
        ];
        $valor = $fuente['valor'] ?? 'D.valor';
        $vigencias = $filtros->vigencias();
        $query = $db->table($fuente['linea'].' as D')->join($fuente['cabecera'].' as C', fn ($join) => $join->whereRaw($fuente['union']))
            ->whereBetween($fuente['fecha'], [$filtros->fechaInicial, $filtros->fechaFinal]);
        foreach ($fuente['condiciones'] as $condicion) {
            if (str_contains($condicion, ':vigencias')) {
                $query->whereRaw(str_replace(':vigencias', implode(', ', array_fill(0, count($vigencias), '?')), $condicion), $vigencias);
            } else {
                $query->whereRaw($condicion);
            }
        }
        if ($fuente['vigencia']) {
            $query->whereIn('D.vigencia', $vigencias);
        }
        $this->filtrar($query, $filtros, $columnas['seccion'], $columnas['medio'], $columnas['vigencia_gasto'], $columnas['fuente']);
        $agrupar = array_values(array_filter([$columnas['cuenta'], $columnas['fuente'], $columnas['seccion'], $columnas['vigencia_gasto'], $columnas['medio'], $columnas['cpc'], $columnas['clasificador']], fn (string $columna): bool => $columna !== "''"));

        return $query->groupByRaw(implode(', ', $agrupar))
            ->selectRaw("{$columnas['cuenta']} AS cuenta, {$columnas['fuente']} AS fuente, {$columnas['seccion']} AS seccion, {$columnas['vigencia_gasto']} AS vigencia_gasto, {$columnas['medio']} AS medio_pago, {$columnas['cpc']} AS cpc, {$columnas['clasificador']} AS clasificador, SUM({$valor}) AS valor")
            ->get();
    }

    /**
     * Los filtros comunes, con los nombres de columna de cada tabla. Sin
     * filtro, la legacy igual pedía `LIKE '%'`, que deja fuera los valores
     * nulos: aquí también.
     */
    private function filtrar(Builder $query, FiltrosIngresos $filtros, string $seccion, string $medio, string $vigenciaGasto, string $fuente): void
    {
        foreach ([[$seccion, $filtros->seccion], [$medio, $filtros->medioPago], [$vigenciaGasto, $filtros->vigenciaGasto]] as [$columna, $valor]) {
            if ($valor !== '') {
                $query->where($columna, $valor);
            } else {
                $query->whereNotNull($columna);
            }
        }
        if ($filtros->vigenciasGasto !== []) {
            $query->whereIn($vigenciaGasto, $filtros->vigenciasGasto);
        }
        if ($filtros->fuentes !== []) {
            $query->whereIn($fuente, $filtros->fuentes);
        } else {
            $query->whereNotNull($fuente);
        }
    }

    /**
     * Las tablas de la base, para saltar los recaudos que no tiene.
     *
     * @return array<string, true>
     */
    private function tablas(Connection $db): array
    {
        $tablas = [];
        foreach ($db->select('SHOW TABLES') as $fila) {
            $tablas[(string) array_values((array) $fila)[0]] = true;
        }

        return $tablas;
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
     * empiezan por 0 a 4, de servicios si empiezan por 5 a 9.
     *
     * @param  list<string>  $codigos
     * @return array<string, string>
     */
    private function nombresCpc(array $codigos): array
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

    /**
     * Los nombres de los clasificadores de las adiciones y del superávit,
     * según el catálogo que la cuenta tiene programado
     * (`ccpetprogramarclasificadores`): 2 bienes transportables, 3
     * servicios, 4 complementario de ingresos y 5 superávit.
     *
     * @param  array<string, array<string, true>>  $usados  por cuenta
     * @return array<string, string>  por "cuenta|código"
     */
    private function nombresClasificadores(array $usados): array
    {
        if ($usados === []) {
            return [];
        }
        $programados = $this->propia->table('ccpetprogramarclasificadores')->whereIn('cuenta', array_map('strval', array_keys($usados)))
            ->pluck('clasificadores', 'cuenta')->all();
        $nombres = [];
        foreach ($usados as $cuenta => $codigos) {
            [$tabla, $codigo, $nombre, $condicion] = match ((string) ($programados[$cuenta] ?? '')) {
                '2' => ['ccpetbienestransportables', 'grupo', 'titulo', 'version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7'],
                '3' => ['ccpetservicios', 'grupo', 'titulo', 'version = (SELECT MAX(version) FROM ccpetservicios) AND LENGTH(grupo) = 5'],
                '4' => ['ccpet_catalogocomp_ingresos', 'codigo', 'nombre', '1 = 1'],
                '5' => ['ccpet_catalogo_superavit', 'codigo', 'nombre', '1 = 1'],
                default => [null, '', '', ''],
            };
            if ($tabla === null) {
                continue;
            }
            $filas = $this->propia->table($tabla)->whereRaw($condicion)->whereIn($codigo, array_map('strval', array_keys($codigos)))
                ->get([$codigo.' AS codigo', $nombre.' AS nombre']);
            foreach ($filas as $fila) {
                $nombres[$cuenta.'|'.$fila->codigo] ??= (string) $fila->nombre;
            }
        }

        return $nombres;
    }

    /**
     * Los pares cuenta-fuente de un clasificador de ingresos, como los
     * comparaba la legacy (`rubros` = "cuenta-fuente"). Una cuenta con auxiliar
     * lleva un guion: la legacy la partía mal y no la encontraba.
     *
     * @return list<string>
     */
    private function rubrosDelClasificador(string $clasificador): array
    {
        return $this->propia->table('ccpet_clasificadoringresos_det')->where('id_clasificador', $clasificador)->where('tipo', 'C')
            ->pluck('rubros')->map(fn (mixed $rubro): string => RubroClasificador::desdeCodigo((string) $rubro)->cuentaFuente())->all();
    }
}
