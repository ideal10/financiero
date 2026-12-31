<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * Las lecturas de Presupuesto > Captura de presupuesto inicial > Inicial de
 * inversión, como las hacía InversionInicialModel: los rubros de inversión
 * salen del plan indicativo del plan de desarrollo y del banco de proyectos,
 * y su valor de `ccpproyectospresupuesto` / `ccpproyectospresupuesto_presupuesto`.
 *
 * Se conserva de la legacy, cada cosa con su prueba:
 * - las líneas del plan indicativo del PDT, en orden de línea estratégica,
 *   sector y programa; de cada una, sus indicadores (los de
 *   `plan_indicativo_det_indicadores` y los de sus metas, sin vacíos) o, si
 *   la entidad maneja metas (`configbasica.meta` = 1), sus metas;
 * - los proyectos son los activos e inscritos del programa de la línea
 *   (no del plan), filtrados por sección y dependencia, en el orden de su
 *   inscripción;
 * - las fuentes son las de `plan_banco_proyectos_det` del proyecto, la
 *   vigencia y el indicador (y la meta), con su valor inicial de planeación,
 *   sin las adiciones ni los traslados;
 * - el valor de presupuesto suma con y sin situación de fondos de los
 *   proyectos activos con ese BPIN en la vigencia, de cualquier
 *   dependencia, y solo sus filas activas (`estado` S); sin metas, solo
 *   las filas con meta vacía o 0;
 * - el código del rubro en la pantalla es
 *   sector.programa.subprograma.producto.indicador-bpin[-meta]-fuente.
 *
 * Diferencia deliberada (en docs/es/presupuesto/presupuesto-inicial-inversion.md): un
 * plan indicativo en dos líneas estratégicas, o un proyecto inscrito dos
 * veces, daba el mismo rubro dos veces (y el PDF lo sumaba dos veces); ahora
 * cada rubro va una vez, con sus líneas juntas.
 */
final class InversionInicialQuery
{
    /** Los sectores con detalle sectorial propio (`ppto_codigos_sectoriales.sector`). */
    private const array SECTORES_DETALLE = ['19' => 'SALUD', '22' => 'EDUCACION'];

    private const string SIN_DETALLE = 'NO APLICA';

    /** El sector de salud, el único con sectorial del gasto (`cuipo_sec_prog_gastos`). */
    private const string SECTOR_SALUD = '19';

    private ?bool $usaMeta = null;

    private const string VIGENCIA_ACTUAL = '1';

    public function __construct(private readonly Connection $db)
    {
    }

    /** Si la entidad maneja metas en los rubros de inversión (`configbasica.meta` = 1). */
    public function usaMeta(): bool
    {
        return $this->usaMeta ??= (int) ($this->db->table('configbasica')->value('meta') ?? 0) === 1;
    }

    /**
     * Las listas de la pantalla.
     *
     * @return array{
     *     pdts: list<array{codigo: string, nombre: string}>,
     *     vigencias: list<string>,
     *     secciones: list<array{codigo: string, nombre: string}>,
     *     dependencias: list<array{codigo: string, nombre: string}>,
     *     vigencias_gasto: list<array{codigo: string, nombre: string}>,
     *     politicas_publicas: list<array{codigo: string, nombre: string}>,
     *     usa_meta: bool
     * }
     */
    public function datosIniciales(): array
    {
        $pares = fn (Builder $query, string $codigo, string $nombre): array => array_map(
            fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre],
            $query->get(["{$codigo} AS codigo", "{$nombre} AS nombre"])->all(),
        );

        return [
            'pdts' => $pares($this->db->table('plan_pdt')->where('estado', 'S')->orderBy('id'), 'id', 'nombre_pdt'),
            'vigencias' => $this->db->table('admbloqueoanio')->where('bloqueado', 'N')->orderBy('anio')->pluck('anio')
                ->map(fn ($anio): string => (string) $anio)->all(),
            'secciones' => $pares($this->db->table('pptouniejecu')->where('estado', 'S')->orderBy('id'), 'id_cc', 'nombre'),
            'dependencias' => (new CatalogoDependencias($this->db))->activasPorCreacion(),
            'vigencias_gasto' => $pares($this->db->table('ccpet_vigenciadelgasto')->orderBy('id'), 'codigo', 'nombre'),
            'politicas_publicas' => $pares($this->db->table('ccpet_politicapublica')->orderBy('codigo'), 'codigo', 'nombre'),
            'usa_meta' => $this->usaMeta(),
        ];
    }

    /**
     * Los rubros de inversión del filtro, cada uno una vez, con su valor de
     * planeación y de presupuesto (null si no tiene filas de presupuesto).
     *
     * @return list<array{
     *     clave: string, rubro: string, lineas: list<string>,
     *     sector: string, nombre_sector: string, programa: string, nombre_programa: string,
     *     subprograma: string, nombre_subprograma: string, producto: string, nombre_producto: string,
     *     indicador: string, nombre_indicador: string, meta: string, nombre_meta: string,
     *     bpin: string, proyecto: string, dependencia: string, fuente: string, nombre_fuente: string,
     *     valor_planeacion: float, valor_presupuesto: float|null, valor_csf: float, valor_ssf: float, vigencia_gasto: string
     * }>
     */
    public function rubros(FiltroInversionInicial $filtro): array
    {
        $usaMeta = $this->usaMeta();
        $lineas = $this->db->table('plan_indicativo_det_lineas AS l')
            ->join('plan_indicativo_cab AS c', 'l.plan_id', '=', 'c.id')
            ->join('plan_eje_estrategico AS e', 'l.linea_id', '=', 'e.id')
            ->join('ccpetsectores AS s', 'c.sector', '=', 's.codigo')
            ->join('ccpetprogramas AS p', 'c.programa', '=', 'p.codigo')
            ->where('c.pdt_id', $filtro->pdt)
            ->orderBy('l.linea_id')->orderBy('c.sector')->orderBy('c.programa')->orderBy('l.id')
            ->get([
                'c.id AS plan', 'e.nombre AS linea', 'c.sector', 's.nombre AS nombre_sector', 'c.programa', 'p.nombre AS nombre_programa',
                'p.codigo_subprograma AS subprograma', 'p.nombre_subprograma',
            ])->all();
        if ($lineas === []) {
            return [];
        }
        $planes = array_values(array_unique(array_map(fn (object $l): int => (int) $l->plan, $lineas)));
        $indicadores = $this->indicadoresPorPlan($planes);

        $proyectos = $this->db->table('plan_banco_proyectos AS b')
            ->whereIn('b.programa', array_values(array_unique(array_map(fn (object $l): string => (string) $l->programa, $lineas))))
            ->where('b.estado', 'S')
            ->whereExists(fn (Builder $q) => $q->from('plan_inscripcion_proyectos AS i')->whereColumn('i.banco_proyecto_id', 'b.id')->where('i.estado', 'S'))
            ->when($filtro->seccion !== '', fn (Builder $q) => $q->where('b.seccion', $filtro->seccion))
            ->when($filtro->dependencia !== '', fn (Builder $q) => $q->where('b.dependencia', $filtro->dependencia))
            ->orderByRaw("(SELECT MIN(i.id) FROM plan_inscripcion_proyectos AS i WHERE i.banco_proyecto_id = b.id AND i.estado = 'S')")->orderBy('b.id')
            ->get(['b.id', 'b.bpin', 'b.objeto', 'b.dependencia', 'b.programa'])->all();
        $proyectosPorPrograma = [];
        foreach ($proyectos as $proyecto) {
            $proyectosPorPrograma[(string) $proyecto->programa][] = $proyecto;
        }
        $fuentes = $this->fuentesPlaneacion(array_map(fn (object $p): int => (int) $p->id, $proyectos), $filtro->vigencia);
        $presupuesto = $this->presupuestoPorRubro($filtro->vigencia);
        $nombres = $this->nombresProductos();
        $nombresFuente = $this->nombresFuente();

        $rubros = [];
        foreach ($lineas as $linea) {
            foreach ($indicadores[(int) $linea->plan] ?? [] as $indicador) {
                $codigoIndicador = $indicador['indicador'];
                $producto = substr($codigoIndicador, 0, 7);
                foreach ($proyectosPorPrograma[(string) $linea->programa] ?? [] as $proyecto) {
                    foreach ($fuentes[(int) $proyecto->id][$codigoIndicador] ?? [] as $fuente) {
                        if ($usaMeta && rtrim($fuente['meta']) !== rtrim($indicador['meta'])) {
                            continue;
                        }
                        $meta = $usaMeta ? $indicador['meta'] : '';
                        $clave = implode('|', [(string) $proyecto->bpin, $codigoIndicador, $meta, $fuente['fuente']]);
                        if (isset($rubros[$clave])) {
                            if (! in_array((string) $linea->linea, $rubros[$clave]['lineas'], true)) {
                                $rubros[$clave]['lineas'][] = (string) $linea->linea;
                            }

                            continue;
                        }
                        $valores = $presupuesto[self::llavePresupuesto((string) $proyecto->bpin, $codigoIndicador, $meta, $fuente['fuente'])] ?? null;
                        $rubros[$clave] = [
                            'clave' => $clave,
                            'rubro' => self::codigoPantalla((string) $linea->sector, (string) $linea->programa, (string) $linea->subprograma, $codigoIndicador, (string) $proyecto->bpin, $meta, $fuente['fuente']),
                            'lineas' => [(string) $linea->linea],
                            'sector' => (string) $linea->sector,
                            'nombre_sector' => (string) $linea->nombre_sector,
                            'programa' => (string) $linea->programa,
                            'nombre_programa' => (string) $linea->nombre_programa,
                            'subprograma' => (string) $linea->subprograma,
                            'nombre_subprograma' => (string) $linea->nombre_subprograma,
                            'producto' => $producto,
                            'nombre_producto' => $nombres['productos'][$producto] ?? '',
                            'indicador' => $codigoIndicador,
                            'nombre_indicador' => $nombres['indicadores'][$codigoIndicador] ?? '',
                            'meta' => $meta,
                            'nombre_meta' => $usaMeta ? $indicador['nombre_meta'] : '',
                            'bpin' => (string) $proyecto->bpin,
                            'proyecto' => (string) $proyecto->objeto,
                            'dependencia' => (string) $proyecto->dependencia,
                            'fuente' => $fuente['fuente'],
                            'nombre_fuente' => $nombresFuente[$fuente['fuente']] ?? '',
                            'valor_planeacion' => $fuente['valor'],
                            'valor_presupuesto' => $valores === null ? null : $valores['csf'] + $valores['ssf'],
                            'valor_csf' => $valores['csf'] ?? 0.0,
                            'valor_ssf' => $valores['ssf'] ?? 0.0,
                            'vigencia_gasto' => $valores['vigencia_gasto'] ?? '',
                        ];
                    }
                }
            }
        }

        return array_values($rubros);
    }

    /**
     * El rubro del plan con ese proyecto, indicador, meta y fuente, de
     * cualquier sección y dependencia.
     *
     * @return array<string, mixed>|null una fila de rubros()
     */
    public function rubro(int $pdt, string $vigencia, string $bpin, string $indicador, string $meta, string $fuente): ?array
    {
        $clave = implode('|', [$bpin, $indicador, $this->usaMeta() ? $meta : '', $fuente]);
        foreach ($this->rubros(new FiltroInversionInicial($pdt, $vigencia)) as $rubro) {
            if ($rubro['clave'] === $clave) {
                return $rubro;
            }
        }

        return null;
    }

    /**
     * Lo guardado de un rubro en una situación de fondos y una vigencia del
     * gasto, como getValorPresupuestoInversion(): la suma del valor y los
     * atributos de la última fila; null si no tiene filas.
     *
     * @return array{valor: float, vigencia_gasto: string, politica_publica: string, detalle_sectorial: string, sectorial_gasto: string}|null
     */
    public function presupuesto(string $vigencia, string $bpin, string $indicador, string $meta, string $fuente, string $medioPago, string $vigenciaGasto): ?array
    {
        $columna = $medioPago === 'CSF' ? 'det.valorcsf' : 'det.valorssf';
        $fila = $this->filasPresupuesto($vigencia, $bpin, $fuente, $meta)
            ->where('det.indicador_producto', $indicador)->where('det.medio_pago', $medioPago)
            ->whereIn('det.vigencia_gasto', self::codigosVigenciaGasto($vigenciaGasto))
            ->havingRaw('COUNT(*) > 0')
            ->selectRaw("SUM({$columna}) AS valor, MAX(det.vigencia_gasto) AS vigencia_gasto, MAX(det.politicas_publicas) AS politica_publica,
                MAX(det.detalle_sectorial) AS detalle_sectorial, MAX(det.sectorial_gasto) AS sectorial_gasto")
            ->first();

        return $fila === null ? null : [
            'valor' => (float) $fila->valor,
            'vigencia_gasto' => $vigenciaGasto,
            'politica_publica' => (string) $fila->politica_publica,
            'detalle_sectorial' => (string) $fila->detalle_sectorial,
            'sectorial_gasto' => (string) $fila->sectorial_gasto,
        ];
    }

    /**
     * Las vigencias del gasto en que un rubro tiene valor guardado en una
     * situación de fondos, con su valor, en orden de código.
     *
     * @return list<array{codigo: string, valor: float}>
     */
    public function vigenciasGuardadas(string $vigencia, string $bpin, string $indicador, string $meta, string $fuente, string $medioPago): array
    {
        $columna = $medioPago === 'CSF' ? 'valorcsf' : 'valorssf';
        $valores = [];
        foreach ($this->filasPresupuesto($vigencia, $bpin, $fuente, $meta)->where('det.indicador_producto', $indicador)->where('det.medio_pago', $medioPago)
            ->get(['det.vigencia_gasto', "det.{$columna} AS valor"]) as $fila) {
            $codigo = (string) $fila->vigencia_gasto === '' ? self::VIGENCIA_ACTUAL : (string) $fila->vigencia_gasto;
            $valores[$codigo] = ($valores[$codigo] ?? 0.0) + (float) $fila->valor;
        }
        ksort($valores);

        return array_map(static fn (int|string $codigo): array => ['codigo' => (string) $codigo, 'valor' => $valores[$codigo]], array_keys($valores));
    }

    /**
     * Los códigos con que está guardada una vigencia del gasto: lo viejo sin
     * vigencia del gasto es de la vigencia actual.
     *
     * @return list<string>
     */
    public static function codigosVigenciaGasto(string $vigenciaGasto): array
    {
        return $vigenciaGasto === self::VIGENCIA_ACTUAL ? [self::VIGENCIA_ACTUAL, ''] : [$vigenciaGasto];
    }

    /**
     * El detalle sectorial y el sectorial del gasto que admite un sector,
     * como getSectores(): salud (19) y educación (22) tienen sus códigos y
     * "No aplica" (0); salud además tiene todo el sectorial del gasto; los
     * demás solo "No aplica".
     *
     * @return array{detalles_sectorial: list<array{codigo: string, nombre: string}>, sectoriales_gasto: list<array{codigo: string, nombre: string}>}
     */
    public function listasSectoriales(string $sector): array
    {
        $pares = fn (iterable $filas): array => array_values(array_map(
            fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre],
            is_array($filas) ? $filas : iterator_to_array($filas),
        ));
        $grupo = self::SECTORES_DETALLE[$sector] ?? self::SIN_DETALLE;

        return [
            'detalles_sectorial' => $pares($this->db->table('ppto_codigos_sectoriales')
                ->where(fn (Builder $q) => $q->where('sector', $grupo)->orWhere('codigo', '0'))
                ->orderBy('codigo')->get(['codigo', 'concepto AS nombre'])->all()),
            'sectoriales_gasto' => $pares($this->db->table('cuipo_sec_prog_gastos')
                ->when($sector !== self::SECTOR_SALUD, fn (Builder $q) => $q->where('codigo', '0'))
                ->orderByRaw('CAST(codigo AS UNSIGNED)')->get(['codigo', 'concepto AS nombre'])->all()),
        ];
    }

    public function nombreVigenciaGasto(string $codigo): ?string
    {
        $nombre = $this->db->table('ccpet_vigenciadelgasto')->where('codigo', $codigo)->value('nombre');

        return $nombre === null ? null : (string) $nombre;
    }

    public function nombrePdt(int $pdt): ?string
    {
        $nombre = $this->db->table('plan_pdt')->where('id', $pdt)->value('nombre_pdt');

        return $nombre === null ? null : (string) $nombre;
    }

    /**
     * El PDF y el Excel: todo el presupuesto de inversión guardado en la
     * vigencia (o el de la sección y la dependencia del filtro), por unidad
     * ejecutora y dependencia del proyecto, el árbol sector > programa >
     * subprograma > producto > indicador con un rubro por proyecto, meta,
     * fuente, vigencia del gasto y situación de fondos.
     *
     * Sale de lo guardado y no de rubros(): partir de la planeación omitía el
     * presupuesto sin planeación, y repetía uno que estuviera en varias
     * dependencias. El plan de desarrollo solo va en el encabezado.
     */
    public function reporte(FiltroInversionInicial $filtro): ReporteInversionInicial
    {
        $usaMeta = $this->usaMeta();
        $filas = $this->db->table('ccpproyectospresupuesto AS cab')
            ->join('ccpproyectospresupuesto_presupuesto AS det', 'cab.id', '=', 'det.codproyecto')
            ->where('cab.vigencia', $filtro->vigencia)->where('cab.estado', 'S')->where('det.estado', 'S')
            ->when($filtro->dependencia !== '', fn (Builder $q) => $q->where('cab.idunidadej', $filtro->dependencia))
            ->groupBy('cab.idunidadej', 'cab.codigo', 'det.id_fuente', 'det.indicador_producto', 'det.vigencia_gasto', ...($usaMeta ? ['det.metas'] : []))
            ->havingRaw('SUM(det.valorcsf) <> 0 OR SUM(det.valorssf) <> 0')
            ->orderByRaw('CAST(cab.idunidadej AS UNSIGNED), cab.idunidadej, det.indicador_producto, '.($usaMeta ? 'det.metas, ' : '').'MIN(cab.id), det.id_fuente, det.vigencia_gasto')
            ->selectRaw('cab.idunidadej AS dependencia, cab.codigo AS bpin, det.id_fuente AS fuente, det.indicador_producto AS indicador, '.($usaMeta ? 'det.metas' : "''").' AS meta,
                det.vigencia_gasto, SUM(det.valorcsf) AS csf, SUM(det.valorssf) AS ssf')
            ->get();

        $catalogo = new CatalogoRubros($this->db);
        $dependencias = (new CatalogoDependencias($this->db))->paraVigencia($filtro->vigencia);
        $unidades = $this->db->table('pptouniejecu')->pluck('nombre', 'id_cc')->all();
        $sectores = $this->db->table('ccpetsectores')->pluck('nombre', 'codigo')->all();
        $programas = $this->db->table('ccpetprogramas')->get(['codigo', 'nombre', 'codigo_subprograma', 'nombre_subprograma'])->keyBy('codigo')->all();
        ['productos' => $productos, 'indicadores' => $indicadores] = $this->nombresProductos();

        $secciones = [];
        $vigenciasGasto = [];
        foreach ($filas as $fila) {
            $codigoDependencia = (string) $fila->dependencia;
            $datos = $dependencias[$codigoDependencia] ?? ['codigo' => $codigoDependencia, 'nombre' => ReportePresupuestoInicial::SIN_CONFIGURAR, 'unidad' => ''];
            $unidad = $datos['unidad'];
            if ($filtro->seccion !== '' && $unidad !== $filtro->seccion) {
                continue;
            }
            $valorFila = (float) $fila->csf + (float) $fila->ssf;
            $secciones[$unidad] ??= ['codigo' => $unidad, 'nombre' => (string) ($unidades[$unidad] ?? $datos['nombre']), 'total' => 0.0, 'dependencias' => []];
            $secciones[$unidad]['total'] += $valorFila;
            $secciones[$unidad]['dependencias'][$codigoDependencia] ??= ['codigo' => $codigoDependencia, 'nombre' => $datos['nombre'], 'total' => 0.0, 'sectores' => []];
            $secciones[$unidad]['dependencias'][$codigoDependencia]['total'] += $valorFila;

            $indicador = (string) $fila->indicador;
            $sector = substr($indicador, 0, 2);
            $programa = substr($indicador, 0, 4);
            $producto = substr($indicador, 0, 7);
            $nodo = &$secciones[$unidad]['dependencias'][$codigoDependencia]['sectores'];
            foreach ([
                ['sector', $sector, $sectores[$sector] ?? ''],
                ['programa', $programa, $programas[$programa]->nombre ?? ''],
                ['subprograma', (string) ($programas[$programa]->codigo_subprograma ?? ''), $programas[$programa]->nombre_subprograma ?? ''],
                ['producto', $producto, $productos[$producto] ?? ''],
                ['indicador', $indicador, $indicadores[$indicador] ?? ''],
            ] as [$nivel, $codigo, $nombre]) {
                $nodo[$codigo] ??= ['nivel' => $nivel, 'codigo' => $codigo, 'nombre' => (string) $nombre, 'valor' => 0.0, 'hijos' => []];
                $nodo[$codigo]['valor'] += $valorFila;
                $nodo = &$nodo[$codigo]['hijos'];
            }

            $meta = (string) $fila->meta;
            foreach (['CSF' => (float) $fila->csf, 'SSF' => (float) $fila->ssf] as $medioPago => $valor) {
                if ($valor == 0.0) {
                    continue;
                }
                $vigenciasGasto[(string) $fila->vigencia_gasto] = true;
                $clave = implode('|', [$fila->bpin, $meta, $fila->fuente, $fila->vigencia_gasto, $medioPago]);
                if (! isset($nodo[$clave])) {
                    $linea = $catalogo->describir(new LineaModificacion(
                        $unidad,
                        LineaModificacion::GASTO,
                        '',
                        $codigoDependencia,
                        (string) $fila->vigencia_gasto,
                        $medioPago,
                        '',
                        (string) $fila->fuente,
                        (string) $fila->bpin,
                        $indicador,
                        $meta,
                        $valor,
                    ));
                    $nodo[$clave] = ['nivel' => 'rubro', 'codigo' => $linea->nombres['rubro'], 'nombre' => $linea->nombres['nombre_rubro'], 'valor' => 0.0, 'hijos' => []];
                }
                $nodo[$clave]['valor'] += $valor;
            }
            unset($nodo);
        }

        $nombresVigencia = [];
        foreach (array_keys($vigenciasGasto) as $codigo) {
            $nombre = (string) ($this->nombreVigenciaGasto((string) $codigo) ?? '');
            $nombresVigencia[] = $nombre === '' ? (string) $codigo : $codigo.' - '.$nombre;
        }
        sort($nombresVigencia);

        return new ReporteInversionInicial(
            (string) ($this->nombrePdt($filtro->pdt) ?? ''),
            $filtro->vigencia,
            $filtro->seccion === '' ? 'Todas' : implode(' - ', [$filtro->seccion, (string) ($unidades[$filtro->seccion] ?? '')]),
            $nombresVigencia,
            array_map(fn (array $s): array => ['dependencias' => array_values($s['dependencias'])] + $s, array_values($secciones)),
        );
    }

    /**
     * La ejecución presupuestal que ya tiene un rubro de inversión en la
     * vigencia, como InversionInicialModel::getMovimientosPresupuestales():
     * adiciones y reducciones de gasto, traslados, disponibilidades y
     * compromisos (201), órdenes de pago no anuladas ni reversadas y
     * egresos de nómina activos del año, de la dependencia, el BPIN, la
     * fuente, la situación de fondos y la vigencia del gasto, por el
     * indicador o su producto (y la meta, si la entidad maneja metas).
     *
     * @return list<string> cada clase de documento con su cantidad, p. ej. "Disponibilidades / CDP (2)"
     */
    public function ejecucion(string $vigencia, string $dependencia, string $bpin, string $indicador, string $producto, string $meta, string $fuente, string $medioPago, string $vigenciaGasto): array
    {
        $indicadores = array_values(array_unique(array_filter([$indicador, $producto], fn (string $codigo): bool => $codigo !== '')));
        $meta = $this->usaMeta() ? $meta : '';
        $rubro = function (Builder $query, string $columnaBpin, string $columnaIndicador, string $columnaVigencia = 'codigo_vigenciag') use ($dependencia, $bpin, $indicadores, $meta, $fuente, $medioPago, $vigenciaGasto): Builder {
            $query->where('det.seccion_presupuestal', $dependencia)->where("det.{$columnaBpin}", $bpin)->where('det.fuente', $fuente)
                ->whereIn("det.{$columnaIndicador}", $indicadores)->where('det.medio_pago', $medioPago)
                ->whereIn("det.{$columnaVigencia}", self::codigosVigenciaGasto($vigenciaGasto));
            if ($meta !== '') {
                $query->where('det.meta', $meta);
            }

            return $query;
        };
        $documento = fn (string $tabla): Builder => $rubro($this->db->table("{$tabla}_detalle AS det")
            ->join("{$tabla} AS cab", fn ($join) => $join->on('cab.consvigencia', '=', 'det.consvigencia')->on('cab.vigencia', '=', 'det.vigencia'))
            ->where('det.vigencia', $vigencia)->where('cab.tipo_mov', '201')->where('det.tipo_mov', '201'), 'bpim', 'indicador_producto');

        $consultas = [
            'Adiciones' => $rubro($this->db->table('ccpet_adiciones AS det')->where('det.vigencia', $vigencia)->where('det.tipo_cuenta', 'G'), 'bpim', 'programatico'),
            'Reducciones' => $rubro($this->db->table('ccpet_reducciones AS det')->where('det.vigencia', $vigencia)->where('det.tipo_cuenta', 'G'), 'bpim', 'programatico'),
            'Traslados' => $rubro($this->db->table('ccpet_traslados AS det')->where('det.vigencia', $vigencia), 'bpim', 'programatico'),
            'Disponibilidades / CDP' => $documento('ccpetcdp'),
            'Compromisos / RP' => $documento('ccpetrp'),
            'Órdenes de pago' => $rubro($this->db->table('tesoordenpago_det AS det')->join('tesoordenpago AS cab', 'cab.id_orden', '=', 'det.id_orden')
                ->where('det.vigencia', $vigencia)->whereNotIn('cab.estado', ['R', 'N']), 'bpim', 'indicador_producto'),
            'Egresos de nómina' => $rubro($this->db->table('tesoegresosnomina_det AS det')->join('tesoegresosnomina AS cab', 'cab.id_egreso', '=', 'det.id_egreso')
                ->whereYear('cab.fecha', $vigencia)->where('cab.estado', 'S'), 'bpin', 'indicador_producto', 'vigencia_gasto'),
        ];
        $ejecucion = [];
        foreach ($consultas as $nombre => $consulta) {
            $cantidad = $consulta->count();
            if ($cantidad > 0) {
                $ejecucion[] = "{$nombre} ({$cantidad})";
            }
        }

        return $ejecucion;
    }

    /**
     * El código del rubro como lo armaba el JS de la pantalla legacy:
     * "12.06.0800.005.00-202500000039941-1.2.4.3.03".
     */
    public static function codigoPantalla(string $sector, string $programa, string $subprograma, string $indicador, string $bpin, string $meta, string $fuente): string
    {
        $codigo = $sector.'.'.substr($programa, 2, 2).'.'.$subprograma.'.'.substr($indicador, 4, 3);
        $parteIndicador = substr($indicador, 7, 2);
        if ($parteIndicador !== '') {
            $codigo .= '.'.$parteIndicador;
        }
        $codigo .= '-'.$bpin;
        if ($meta !== '') {
            $codigo .= '-'.$meta;
        }

        return $codigo.'-'.$fuente;
    }

    /**
     * Los indicadores (o las metas) de cada plan indicativo.
     *
     * @param  list<int>  $planes
     * @return array<int, list<array{indicador: string, meta: string, nombre_meta: string}>>
     */
    private function indicadoresPorPlan(array $planes): array
    {
        $porPlan = [];
        if ($this->usaMeta()) {
            foreach ($this->db->table('plan_indicativo_det_metas')->whereIn('plan_id', $planes)->orderBy('codigo')->orderBy('id')
                ->get(['plan_id', 'codigo', 'nombre', 'indicador']) as $meta) {
                $porPlan[(int) $meta->plan_id][] = ['indicador' => (string) $meta->indicador, 'meta' => (string) $meta->codigo, 'nombre_meta' => (string) $meta->nombre];
            }

            return $porPlan;
        }
        $filas = $this->db->table('plan_indicativo_det_indicadores')->whereIn('plan_id', $planes)->get(['plan_id', 'codigo AS indicador'])
            ->merge($this->db->table('plan_indicativo_det_metas')->whereIn('plan_id', $planes)->get(['plan_id', 'indicador']));
        foreach ($filas as $fila) {
            $indicador = (string) $fila->indicador;
            if ($indicador !== '') {
                $porPlan[(int) $fila->plan_id][$indicador] = ['indicador' => $indicador, 'meta' => '', 'nombre_meta' => ''];
            }
        }
        foreach ($porPlan as &$indicadores) {
            ksort($indicadores, SORT_STRING);
            $indicadores = array_values($indicadores);
        }

        return $porPlan;
    }

    /**
     * Las fuentes de planeación de cada proyecto e indicador en la vigencia,
     * por código de fuente; sin metas, sumadas por fuente.
     *
     * @param  list<int>  $proyectos
     * @return array<int, array<string, list<array{fuente: string, meta: string, valor: float}>>>
     */
    private function fuentesPlaneacion(array $proyectos, string $vigencia): array
    {
        if ($proyectos === []) {
            return [];
        }
        $usaMeta = $this->usaMeta();
        $filas = $this->db->table('plan_banco_proyectos_det')->whereIn('banco_proyecto_id', $proyectos)->where('vigencia', $vigencia)
            ->orderBy('fuente')->orderBy('id')->get(['banco_proyecto_id', 'indicador', 'fuente', 'meta', 'inicial as valor']);
        $fuentes = [];
        foreach ($filas as $fila) {
            $lista = &$fuentes[(int) $fila->banco_proyecto_id][(string) $fila->indicador];
            $lista ??= [];
            if ($usaMeta) {
                $lista[] = ['fuente' => (string) $fila->fuente, 'meta' => (string) $fila->meta, 'valor' => (float) $fila->valor];
            } else {
                $lista[(string) $fila->fuente] ??= ['fuente' => (string) $fila->fuente, 'meta' => '', 'valor' => 0.0];
                $lista[(string) $fila->fuente]['valor'] += (float) $fila->valor;
            }
            unset($lista);
        }
        foreach ($fuentes as &$porIndicador) {
            foreach ($porIndicador as &$lista) {
                $lista = array_values($lista);
            }
        }

        return $fuentes;
    }

    /**
     * El presupuesto de la vigencia por BPIN, indicador, meta y fuente.
     *
     * @return array<string, array{csf: float, ssf: float, vigencia_gasto: string}>
     */
    private function presupuestoPorRubro(string $vigencia): array
    {
        $usaMeta = $this->usaMeta();
        $filas = $this->db->table('ccpproyectospresupuesto AS cab')
            ->join('ccpproyectospresupuesto_presupuesto AS det', 'cab.id', '=', 'det.codproyecto')
            ->where('cab.vigencia', $vigencia)->where('cab.estado', 'S')->where('det.estado', 'S')
            ->when(! $usaMeta, fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereIn('det.metas', ['0', ''])->orWhereNull('det.metas')))
            ->groupBy('cab.codigo', 'det.indicador_producto', 'det.id_fuente', 'det.metas')
            ->selectRaw('cab.codigo, det.indicador_producto, det.id_fuente, det.metas, SUM(det.valorcsf) AS csf, SUM(det.valorssf) AS ssf, MAX(det.vigencia_gasto) AS vigencia_gasto')
            ->get();
        $presupuesto = [];
        foreach ($filas as $fila) {
            $llave = self::llavePresupuesto((string) $fila->codigo, (string) $fila->indicador_producto, $usaMeta ? (string) $fila->metas : '', (string) $fila->id_fuente);
            $actual = $presupuesto[$llave] ?? ['csf' => 0.0, 'ssf' => 0.0, 'vigencia_gasto' => ''];
            $presupuesto[$llave] = [
                'csf' => $actual['csf'] + (float) $fila->csf,
                'ssf' => $actual['ssf'] + (float) $fila->ssf,
                'vigencia_gasto' => max($actual['vigencia_gasto'], (string) $fila->vigencia_gasto),
            ];
        }

        return $presupuesto;
    }

    /** MySQL compara sin mayúsculas ni espacios al final; la llave hace lo mismo. */
    private static function llavePresupuesto(string $bpin, string $indicador, string $meta, string $fuente): string
    {
        return mb_strtoupper(implode('|', array_map('rtrim', [$bpin, $indicador, $meta, $fuente])));
    }

    /**
     * @return \Illuminate\Database\Query\Builder las filas de presupuesto de un rubro, sin el indicador ni el medio de pago
     */
    private function filasPresupuesto(string $vigencia, string $bpin, string $fuente, string $meta): Builder
    {
        return $this->db->table('ccpproyectospresupuesto AS cab')
            ->join('ccpproyectospresupuesto_presupuesto AS det', 'cab.id', '=', 'det.codproyecto')
            ->where('cab.codigo', $bpin)->where('cab.vigencia', $vigencia)->where('cab.estado', 'S')->where('det.estado', 'S')->where('det.id_fuente', $fuente)
            ->where(fn (Builder $q) => $this->usaMeta()
                ? $q->where('det.metas', $meta)
                : $q->whereIn('det.metas', ['0', ''])->orWhereNull('det.metas'));
    }

    /**
     * El nombre de cada producto y de cada indicador (`ccpetproductos`), el
     * primero que aparece.
     *
     * @return array{productos: array<string, string>, indicadores: array<string, string>}
     */
    private function nombresProductos(): array
    {
        $productos = [];
        $indicadores = [];
        foreach ($this->db->table('ccpetproductos')->orderBy('id')->get(['cod_producto', 'producto', 'codigo_indicador', 'indicador_producto']) as $fila) {
            $productos[(string) $fila->cod_producto] ??= (string) $fila->producto;
            $indicadores[(string) $fila->codigo_indicador] ??= (string) $fila->indicador_producto;
        }

        return ['productos' => $productos, 'indicadores' => $indicadores];
    }

    /** @return array<string, string> */
    private function nombresFuente(): array
    {
        $nombres = [];
        foreach ($this->db->table('ccpet_fuentes_cuipo')->orderBy('id')->get(['codigo_fuente', 'nombre']) as $fila) {
            $nombres[(string) $fila->codigo_fuente] ??= (string) $fila->nombre;
        }

        return $nombres;
    }
}
