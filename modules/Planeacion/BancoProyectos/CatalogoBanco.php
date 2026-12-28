<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lo que se puede elegir en un proyecto del banco. Lo usa el formulario para
 * mostrarlo y BancoProyectosRecorder para revisar lo que llega.
 */
final readonly class CatalogoBanco
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los planes de desarrollo activos y, aunque ya no lo esté, el del proyecto abierto.
     *
     * @return list<array{id: int, nombre: string, desde: int, hasta: int}>
     */
    public function planes(int $actual = 0): array
    {
        return $this->db->table('plan_pdt as p')->join('para_periodos_gobierno as g', 'g.id', '=', 'p.periodo_gobierno_id')
            ->where(static fn (Builder $query): Builder => $query->where('p.estado', 'S')->orWhere('p.id', $actual))
            ->orderByDesc('p.id')->get(['p.id', 'p.nombre_pdt', 'g.vigencia_inicial', 'g.vigencia_final'])
            ->map(static fn (\stdClass $plan): array => ['id' => (int) $plan->id, 'nombre' => (string) $plan->nombre_pdt, 'desde' => (int) $plan->vigencia_inicial, 'hasta' => (int) $plan->vigencia_final])->all();
    }

    /**
     * Los programas con plan indicativo activo. El subprograma no se elige: es
     * el del catálogo, con el código del programa delante.
     *
     * @return list<array{plan: int, codigo: string, nombre: string, sector: string, nombre_sector: string, subprograma: string, nombre_subprograma: string}>
     */
    public function programas(): array
    {
        $programas = $this->db->table('ccpetprogramas')->orderBy('id')->get(['codigo', 'nombre', 'codigo_subprograma', 'nombre_subprograma'])->unique('codigo')->keyBy('codigo');
        $sectores = $this->db->table('ccpetsectores')->pluck('nombre', 'codigo');

        return $this->db->table('plan_indicativo_cab')->where('estado', 'S')->orderBy('programa')->orderBy('id')->get(['pdt_id', 'sector', 'programa'])
            ->unique(static fn (\stdClass $fila): string => $fila->pdt_id.'|'.$fila->programa)
            ->map(static function (\stdClass $fila) use ($programas, $sectores): array {
                $programa = $programas->get($fila->programa);

                return [
                    'plan' => (int) $fila->pdt_id,
                    'codigo' => (string) $fila->programa,
                    'nombre' => (string) $programa?->nombre,
                    'sector' => (string) $fila->sector,
                    'nombre_sector' => (string) $sectores->get($fila->sector),
                    'subprograma' => $programa === null ? '' : $programa->codigo.$programa->codigo_subprograma,
                    'nombre_subprograma' => (string) $programa?->nombre_subprograma,
                ];
            })->values()->all();
    }

    /**
     * Los indicadores del programa en el plan indicativo activo, con sus metas y
     * la cantidad que cada una programa por año.
     *
     * @return list<array{codigo: string, nombre: string, unidad: string, metas: list<array{codigo: string, nombre: string, programado: array<string, float>}>}>
     */
    public function indicadores(int $plan, string $programa): array
    {
        $deEste = fn (string $tabla): Builder => $this->db->table($tabla.' as d')->join('plan_indicativo_cab as c', 'c.id', '=', 'd.plan_id')
            ->where('c.estado', 'S')->where('c.pdt_id', $plan)->where('c.programa', $programa)->orderBy('d.id');
        $metas = $deEste('plan_indicativo_det_metas')->get(['d.indicador', 'd.codigo', 'd.nombre', 'd.cuatrenio'])
            ->unique(static fn (\stdClass $meta): string => trim((string) $meta->indicador).'|'.trim((string) $meta->codigo))->groupBy('indicador');

        return $deEste('plan_indicativo_det_indicadores')->get(['d.codigo', 'd.nombre', 'd.unidad'])->unique('codigo')
            ->map(static fn (\stdClass $indicador): array => [
                'codigo' => (string) $indicador->codigo,
                'nombre' => trim((string) $indicador->nombre),
                'unidad' => (string) $indicador->unidad,
                'metas' => collect($metas->get($indicador->codigo, []))->map(static fn (\stdClass $meta): array => [
                    'codigo' => trim((string) $meta->codigo),
                    'nombre' => trim((string) $meta->nombre),
                    'programado' => self::programado((string) $meta->cuatrenio),
                ])->values()->all(),
            ])->values()->all();
    }

    /**
     * Los códigos de las metas del programa tal como están en el plan
     * indicativo, casi siempre con un espacio al final: así los guarda el banco.
     *
     * @return array<string, string>  "indicador|meta" sin espacios => código
     */
    public function metas(int $plan, string $programa): array
    {
        $metas = [];
        foreach ($this->db->table('plan_indicativo_det_metas as d')->join('plan_indicativo_cab as c', 'c.id', '=', 'd.plan_id')
            ->where('c.estado', 'S')->where('c.pdt_id', $plan)->where('c.programa', $programa)->orderBy('d.id')->get(['d.indicador', 'd.codigo']) as $meta) {
            $metas[trim((string) $meta->indicador).'|'.trim((string) $meta->codigo)] ??= (string) $meta->codigo;
        }

        return $metas;
    }

    /**
     * Las fuentes CUIPO de la última versión del catálogo.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(): array
    {
        return $this->db->table('ccpet_fuentes_cuipo')->where('version', $this->db->table('ccpet_fuentes_cuipo')->max('version'))
            ->orderBy('codigo_fuente')->get(['codigo_fuente', 'nombre'])
            ->map(static fn (\stdClass $fuente): array => ['codigo' => (string) $fuente->codigo_fuente, 'nombre' => (string) $fuente->nombre])->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function secciones(): array
    {
        return self::opciones($this->db->table('pptouniejecu')->where('estado', 'S')->orderBy('id_cc'), 'id_cc', 'nombre');
    }

    /**
     * @param  string  $vigencia  las dependencias son de cada año
     * @return list<array{code: string, name: string}>
     */
    public function dependencias(string $seccion, string $vigencia): array
    {
        return self::opciones($this->db->table('pptoseccion_presupuestal')->where('estado', 'S')->where('id_unidad_ejecutora', $seccion)->where('vigencia', $vigencia)->orderBy('id'), 'id_seccion_presupuestal', 'nombre');
    }

    /**
     * Las áreas activas y, aunque ya no lo esté, la del proyecto abierto.
     *
     * @return list<array{code: string, name: string}>
     */
    public function areas(int $actual = 0): array
    {
        return self::opciones(
            $this->db->table('planacareas')->where(static fn (Builder $query): Builder => $query->where('estado', 'S')->orWhere('codarea', $actual))->orderBy('nombrearea'),
            'codarea',
            'nombrearea',
        );
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    private static function opciones(Builder $query, string $codigo, string $nombre): array
    {
        return $query->get([$codigo, $nombre])->map(static fn (\stdClass $fila): array => ['code' => (string) $fila->{$codigo}, 'name' => (string) $fila->{$nombre}])->all();
    }

    /**
     * @return array<string, float>  año => cantidad
     */
    private static function programado(string $cuatrenio): array
    {
        $periodos = json_decode($cuatrenio, true);
        $programado = [];
        foreach (is_array($periodos) ? $periodos : [] as $periodo) {
            $programado[(string) ($periodo['periodo'] ?? '')] = (float) ($periodo['cantidad'] ?? 0);
        }

        return $programado;
    }
}
