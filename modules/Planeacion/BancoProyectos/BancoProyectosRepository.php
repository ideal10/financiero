<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * Lee los proyectos del banco (docs/es/planeacion/banco-proyectos.md). Un
 * código que ya no está en su catálogo sale sin nombre; el proyecto no se
 * esconde.
 */
final readonly class BancoProyectosRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * El proyecto con sus recursos y actividades, como lo muestra la pantalla.
     *
     * @return array<string, mixed>|null
     */
    public function documento(int $id): ?array
    {
        $fila = $this->conNombres($this->db->table('plan_banco_proyectos as b')->where('b.id', $id))
            ->first(['b.*', 'p.nombre as nombre_programa', 'x.nombre as nombre_sector', 'u.nombre as nombre_seccion', 'd.nombre as nombre_dependencia', 'a.nombrearea as nombre_responsable']);
        if ($fila === null) {
            return null;
        }
        $estado = EstadoProyecto::de((string) $fila->estado, (bool) $fila->inscrito);
        $inscripcion = $this->db->table('plan_inscripcion_proyectos')->where('banco_proyecto_id', $id)->where('estado', 'S')->orderByDesc('id')->first(['id', 'valor', 'vigencia']);

        return [
            'id' => $id,
            'bpin' => (string) $fila->bpin,
            'objeto' => (string) $fila->objeto,
            'plan' => (int) $fila->pdt_id,
            'programa' => [
                'plan' => (int) $fila->pdt_id, 'codigo' => (string) $fila->programa, 'nombre' => (string) $fila->nombre_programa,
                'sector' => (string) $fila->sector, 'nombre_sector' => (string) $fila->nombre_sector,
                'subprograma' => (string) $fila->subprograma, 'nombre_subprograma' => $this->nombreSubprograma((string) $fila->subprograma),
            ],
            'seccion' => ['code' => (string) $fila->seccion, 'name' => (string) $fila->nombre_seccion],
            'dependencia' => ['code' => (string) $fila->dependencia, 'name' => (string) $fila->nombre_dependencia],
            'responsable' => ['code' => (string) $fila->responsable, 'name' => (string) $fila->nombre_responsable],
            'viabilidad' => (string) $fila->estado_proyecto,
            'fecha' => (string) $fila->fecha_registro,
            'actualizacion' => (string) $fila->fecha_actualizacion,
            'estado' => $estado->value,
            'nombre_estado' => $estado->nombre(),
            'inscripcion' => $inscripcion === null ? null : ['id' => (int) $inscripcion->id, 'valor' => (float) $inscripcion->valor, 'vigencia' => (string) $inscripcion->vigencia],
            'recursos' => $this->recursos($id),
            'actividades' => $this->db->table('plan_banco_proyectos_det_actividades')->where('banco_proyecto_id', $id)->orderBy('id')->get(['indicador', 'descripcion'])
                ->map(static fn (\stdClass $actividad): array => (array) $actividad)->all(),
        ];
    }

    /**
     * @return list<array{id: int}>
     */
    public function consecutivos(): array
    {
        return $this->db->table('plan_banco_proyectos')->orderBy('id')->pluck('id')->map(static fn (mixed $id): array => ['id' => (int) $id])->all();
    }

    public function ultimo(): int
    {
        return (int) $this->db->table('plan_banco_proyectos')->max('id');
    }

    /**
     * Los programas que ya tienen proyectos, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function programas(): array
    {
        return $this->usados('programa', 'ccpetprogramas', 'codigo');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function dependencias(): array
    {
        return $this->usados('dependencia', CatalogoDependencias::UNA_POR_CODIGO, 'id_seccion_presupuestal');
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(BancoProyectosSearch $search): array
    {
        $query = $this->conEstado($this->matching($search), $search);
        $total = (clone $query)->count();
        $query = $this->conNombres($query)->orderByDesc('b.id');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => $query->select(['b.id', 'b.bpin', 'b.objeto', 'b.programa', 'b.dependencia', 'b.estado_proyecto', 'b.estado', 'b.inscrito', 'b.fecha_registro', 'p.nombre as nombre_programa', 'd.nombre as nombre_dependencia', 'a.nombrearea'])
                ->selectSub($this->valor(), 'valor')->get()
                ->map(static function (\stdClass $fila): array {
                    $estado = EstadoProyecto::de((string) $fila->estado, (bool) $fila->inscrito);

                    return [
                        'number' => (int) $fila->id,
                        'date' => (string) $fila->fecha_registro,
                        'bpin' => (string) $fila->bpin,
                        'name' => (string) $fila->objeto,
                        'program' => (string) $fila->programa,
                        'program_name' => (string) $fila->nombre_programa,
                        'dependency' => (string) $fila->dependencia,
                        'dependency_name' => (string) $fila->nombre_dependencia,
                        'area' => (string) $fila->nombrearea,
                        'viability' => ucfirst((string) $fila->estado_proyecto),
                        'value' => (float) $fila->valor,
                        'status' => $estado->value,
                        'status_label' => $estado->nombre(),
                    ];
                })->all(),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(BancoProyectosSearch $search): array
    {
        $totals = array_fill_keys(array_keys(EstadoProyecto::nombres()), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->select(['b.estado', 'b.inscrito'])->selectSub($this->valor(), 'valor')->get() as $fila) {
            $estado = EstadoProyecto::de((string) $fila->estado, (bool) $fila->inscrito)->value;
            $totals[$estado]['count']++;
            $totals[$estado]['amount'] = round($totals[$estado]['amount'] + (float) $fila->valor, 2);
        }

        return $totals;
    }

    /**
     * Los recursos del proyecto, estén o no en el plan indicativo de hoy, con lo
     * que se certificó de cada uno.
     *
     * @return list<array<string, mixed>>
     */
    private function recursos(int $id): array
    {
        $usos = (new SolicitudesDelBanco($this->db))->deProyecto($id);
        $filas = $this->db->table('plan_banco_proyectos_det')->where('banco_proyecto_id', $id)->orderBy('vigencia')->orderBy('id')->get();
        $fuentes = $this->db->table('ccpet_fuentes_cuipo')->whereIn('codigo_fuente', $filas->pluck('fuente')->unique())->orderBy('version')->pluck('nombre', 'codigo_fuente');

        return $filas->map(static function (\stdClass $fila) use ($usos, $fuentes): array {
            $uso = $usos[RecursosBanco::llave((array) $fila)] ?? ['solicitud' => 0, 'certificado' => 0.0];

            return [
                'indicador' => (string) $fila->indicador,
                'meta' => trim((string) $fila->meta),
                'fuente' => (string) $fila->fuente,
                'nombre_fuente' => (string) $fuentes->get($fila->fuente),
                'medio_pago' => (string) $fila->medio_pago,
                'vigencia' => (string) $fila->vigencia,
                ...RecursosBanco::partes(RecursosBanco::valores($fila)),
                'valor' => (float) $fila->valor,
                ...$uso,
            ];
        })->all();
    }

    private function valor(): Builder
    {
        return $this->db->table('plan_banco_proyectos_det as v')->selectRaw('COALESCE(SUM(v.valor), 0)')->whereColumn('v.banco_proyecto_id', 'b.id');
    }

    /** Los nombres de sus códigos, una fila por proyecto aunque el catálogo repita el código. */
    private function conNombres(Builder $query): Builder
    {
        $unico = fn (string $tabla, string $codigo): Builder => $this->db->table($tabla)->select($codigo)->selectRaw('MIN(nombre) AS nombre')->groupBy($codigo);

        return $query->leftJoinSub($unico('ccpetprogramas', 'codigo'), 'p', 'p.codigo', '=', 'b.programa')
            ->leftJoinSub($unico('ccpetsectores', 'codigo'), 'x', 'x.codigo', '=', 'b.sector')
            ->leftJoinSub($unico('pptouniejecu', 'id_cc'), 'u', 'u.id_cc', '=', 'b.seccion')
            ->leftJoin($this->db->raw(CatalogoDependencias::UNA_POR_CODIGO.' as d'), 'd.id_seccion_presupuestal', '=', 'b.dependencia')
            ->leftJoin('planacareas as a', 'a.codarea', '=', 'b.responsable');
    }

    private function nombreSubprograma(string $codigo): string
    {
        return (string) $this->db->table('ccpetprogramas')->whereRaw('CONCAT(codigo, codigo_subprograma) = ?', [$codigo])->orderBy('id')->value('nombre_subprograma');
    }

    /**
     * Los códigos de una columna del banco, con su nombre en el catálogo.
     *
     * @return list<array{code: string, name: string}>
     */
    private function usados(string $columna, string $catalogo, string $llave): array
    {
        $codigos = $this->db->table('plan_banco_proyectos')->where($columna, '<>', '')->distinct()->orderBy($columna)->pluck($columna);
        $nombres = $this->db->table($this->db->raw($catalogo.' as c'))->whereIn($llave, $codigos)->pluck('nombre', $llave);

        return $codigos->map(static fn (string $codigo): array => ['code' => $codigo, 'name' => (string) $nombres->get($codigo)])->all();
    }

    private function conEstado(Builder $query, BancoProyectosSearch $search): Builder
    {
        if ($search->number !== null || $search->status === '') {
            return $query;
        }

        return match (EstadoProyecto::from($search->status)) {
            EstadoProyecto::Anulado => $query->where('b.estado', '<>', 'S'),
            EstadoProyecto::Inscrito => $query->where('b.estado', 'S')->where('b.inscrito', '<>', 0),
            EstadoProyecto::SinInscribir => $query->where('b.estado', 'S')->where('b.inscrito', 0),
        };
    }

    /** Todos los filtros menos el estado. */
    private function matching(BancoProyectosSearch $search): Builder
    {
        $query = $this->db->table('plan_banco_proyectos as b');
        if ($search->number !== null) {
            return $query->where('b.id', $search->number);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $texto): Builder => $texto->where('b.bpin', 'like', $like)->orWhere('b.objeto', 'like', $like));
        }
        if ($search->request !== null) {
            $query->whereExists(static fn (Builder $solicitud): Builder => $solicitud->selectRaw('1')->from('plan_solicitud_proyectos_det as s')->whereColumn('s.banco_proyecto_id', 'b.id')->where('s.solicitud_id', $search->request));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(('.$this->valor()->toSql().'), 2) = ROUND(?, 2)', [$search->value]);
        }
        foreach (['b.programa' => $search->program, 'b.dependencia' => $search->dependency, 'b.estado_proyecto' => $search->viability] as $columna => $valor) {
            $query->when($valor !== '', static fn (Builder $q): Builder => $q->where($columna, $valor));
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('b.fecha_registro', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('b.fecha_registro', '<=', $search->dateTo));
        }

        return $query;
    }
}
