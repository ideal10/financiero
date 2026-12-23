<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\Documentos\RecursosDocumento;

/**
 * Lee las solicitudes de proyecto (docs/es/planeacion/solicitud-proyecto.md).
 */
final readonly class SolicitudProyectoRepository
{
    /**
     * @param  string  $hoy  Y-m-d, para saber cuáles están vencidas
     */
    public function __construct(private Connection $db, private string $hoy)
    {
    }

    /**
     * La solicitud con su detalle, como la leen SolicitudProyecto::fromRow() y
     * la pantalla. Los nombres y las cantidades son los del año de la
     * solicitud, no los del actual.
     *
     * @return array<string, mixed>|null
     */
    public function documento(int $id): ?array
    {
        $fila = $this->db->table('plan_solicitud_proyectos_cab as s')
            ->leftJoin('planacareas as a', 'a.codarea', '=', 's.solicita')
            ->where('s.id', $id)->first(['s.*', 'a.nombrearea as nombre_solicita']);
        if ($fila === null) {
            return null;
        }
        $estado = EstadoSolicitud::de((string) $fila->estado, (string) $fila->fecha_vencimiento, $this->hoy);
        $certificado = $this->db->table('contrasolicitudproyecto')->where('solicitud_id', $id)->where('estado', CertificadoProyecto::VIGENTE)->first(['consecutivo', 'vigencia']);
        $recursos = (new RecursosDocumento($this->db))->deSolicitud($id, substr((string) $fila->fecha_solicitud, 0, 4));

        return [
            ...(array) $fila,
            'estado_visible' => $estado->value,
            'nombre_estado' => $estado->nombre(),
            'certificado' => $certificado === null ? null : ['consecutivo' => (int) $certificado->consecutivo, 'vigencia' => (string) $certificado->vigencia],
            'vigencias_futuras' => $this->db->table('plan_solicitud_proyectos_cab_vigencias_futuras')->where('solicitud_id', $id)->orderBy('id')
                ->get(['vigencia', 'sector', 'fuente', 'proyecto', 'valor'])->map(static fn (\stdClass $futura): array => (array) $futura)->all(),
            'detalle' => $recursos['detalle'],
            'renglones' => $recursos['renglones'],
            'actividades' => $recursos['actividades'],
        ];
    }

    /**
     * @return list<array{id: int}>
     */
    public function consecutivos(): array
    {
        return $this->db->table('plan_solicitud_proyectos_cab')->orderBy('id')->pluck('id')->map(static fn (mixed $id): array => ['id' => (int) $id])->all();
    }

    public function ultima(): int
    {
        return (int) $this->db->table('plan_solicitud_proyectos_cab')->max('id');
    }

    /**
     * Las áreas activas y, aunque ya no lo esté, la de la solicitud abierta.
     *
     * @return list<array{code: string, name: string}>
     */
    public function areas(int $actual = 0): array
    {
        return $this->db->table('planacareas')
            ->where(static fn (Builder $query): Builder => $query->where('estado', 'S')->orWhere('codarea', $actual))
            ->orderBy('nombrearea')->get(['codarea', 'nombrearea'])
            ->map(static fn (\stdClass $area): array => ['code' => (string) $area->codarea, 'name' => (string) $area->nombrearea])->all();
    }

    /**
     * Los programas que ya tienen solicitudes, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function programas(): array
    {
        $codigos = $this->db->table('plan_solicitud_proyectos_det')->where('programa', '<>', '')->distinct()->orderBy('programa')->pluck('programa');
        $nombres = $this->db->table('ccpetprogramas')->whereIn('codigo', $codigos)->pluck('nombre', 'codigo');

        return $codigos->map(static fn (string $codigo): array => ['code' => $codigo, 'name' => (string) $nombres->get($codigo)])->all();
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(SolicitudProyectoSearch $search): array
    {
        $query = $this->conEstado($this->matching($search), $search);
        $total = (clone $query)->count();
        $query->leftJoin('planacareas as a', 'a.codarea', '=', 's.solicita')
            ->leftJoin('contrasolicitudproyecto as c', static fn ($join) => $join->on('c.solicitud_id', '=', 's.id')->where('c.estado', '=', CertificadoProyecto::VIGENTE))
            ->orderByDesc('s.id');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => $query->get(['s.id', 's.objeto', 's.total', 's.fecha_solicitud', 's.fecha_vencimiento', 's.estado', 'a.nombrearea', 'c.consecutivo', 'c.vigencia'])
                ->map(function (\stdClass $fila): array {
                    $estado = EstadoSolicitud::de((string) $fila->estado, (string) $fila->fecha_vencimiento, $this->hoy);

                    return [
                        'number' => (int) $fila->id,
                        'date' => (string) $fila->fecha_solicitud,
                        'due_date' => (string) $fila->fecha_vencimiento,
                        'concept' => (string) $fila->objeto,
                        'area' => (string) $fila->nombrearea,
                        'value' => (float) $fila->total,
                        'certificate' => $fila->consecutivo === null ? null : (int) $fila->consecutivo,
                        'certificate_year' => (string) $fila->vigencia,
                        'status' => $estado->value,
                        'status_label' => $estado->nombre(),
                    ];
                })->all(),
            'total' => $total,
        ];
    }

    /**
     * Cuántas hay en cada estado y cuánto suman, con los demás filtros.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(SolicitudProyectoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(EstadoSolicitud::nombres()), ['count' => 0, 'amount' => 0.0]);
        $filas = $this->matching($search)
            ->selectRaw("IF(s.estado = 'S' AND s.fecha_vencimiento < ?, 'V', s.estado) AS visible, COUNT(*) AS total, SUM(s.total) AS valor", [$this->hoy])
            ->groupBy('visible')->get();
        foreach ($filas as $fila) {
            $totals[(string) $fila->visible] = ['count' => (int) $fila->total, 'amount' => (float) $fila->valor];
        }

        return $totals;
    }

    private function conEstado(Builder $query, SolicitudProyectoSearch $search): Builder
    {
        if ($search->number !== null || $search->status === '') {
            return $query;
        }

        return match (EstadoSolicitud::from($search->status)) {
            EstadoSolicitud::Pendiente => $query->where('s.estado', 'S')->where('s.fecha_vencimiento', '>=', $this->hoy),
            EstadoSolicitud::Vencida => $query->where('s.estado', 'S')->where('s.fecha_vencimiento', '<', $this->hoy),
            default => $query->where('s.estado', $search->status),
        };
    }

    /** Todos los filtros menos el estado. */
    private function matching(SolicitudProyectoSearch $search): Builder
    {
        $query = $this->db->table('plan_solicitud_proyectos_cab as s');
        if ($search->number !== null) {
            return $query->where('s.id', $search->number);
        }
        $enDetalle = static fn (callable $filtro): \Closure => static function (Builder $detalle) use ($filtro): void {
            $filtro($detalle->selectRaw('1')->from('plan_solicitud_proyectos_det as d')->join('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')->whereColumn('d.solicitud_id', 's.id'));
        };
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $texto): Builder => $texto->where('s.objeto', 'like', $like)
                ->orWhereExists($enDetalle(static fn (Builder $detalle): Builder => $detalle->where(static fn (Builder $proyecto): Builder => $proyecto->where('b.bpin', 'like', $like)->orWhere('b.objeto', 'like', $like)))));
        }
        if ($search->certificate !== null) {
            $query->whereExists(static fn (Builder $certificado): Builder => $certificado->selectRaw('1')->from('contrasolicitudproyecto as x')->whereColumn('x.solicitud_id', 's.id')->where('x.consecutivo', $search->certificate));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(s.total, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->area !== '') {
            $query->where('s.solicita', $search->area);
        }
        if ($search->program !== '') {
            $query->whereExists($enDetalle(static fn (Builder $detalle): Builder => $detalle->where('d.programa', $search->program)));
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('s.fecha_solicitud', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('s.fecha_solicitud', '<=', $search->dateTo));
        }

        return $query;
    }
}
