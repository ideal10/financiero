<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Modules\Planeacion\Documentos\RecursosDocumento;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;

/**
 * Lee los certificados de proyecto (docs/es/planeacion/certificado-proyecto.md).
 * A cada uno lo identifican su consecutivo y su vigencia.
 */
final readonly class CertificadoProyectoRepository
{
    /** El objeto completo; los antiguos solo tienen `descripcion`. */
    private const string OBJETO = "IF(c.observaciones = '', c.descripcion, c.observaciones)";

    public function __construct(private Connection $db)
    {
    }

    /**
     * El certificado con su solicitud, como lo leen CertificadoProyecto::fromRow()
     * y la pantalla.
     *
     * @return array<string, mixed>|null
     */
    public function documento(int $consecutivo, string $vigencia): ?array
    {
        $fila = $this->db->table('contrasolicitudproyecto as c')->where('c.consecutivo', $consecutivo)->where('c.vigencia', $vigencia)
            ->select('c.codigo', 'c.consecutivo', 'c.vigencia', 'c.fecha', 'c.estado', 'c.solicitud_id')->selectRaw(self::OBJETO.' AS objeto')->first();
        if ($fila === null) {
            return null;
        }
        $solicitud = $this->solicitud((int) $fila->solicitud_id, $this->cantidades((int) $fila->codigo));

        return [
            ...(array) $fila,
            'consecutivo' => (int) $fila->consecutivo,
            'nombre_estado' => CertificadoProyecto::ESTADOS[$fila->estado] ?? (string) $fila->estado,
            'solicitud' => $solicitud === null ? null : [...$solicitud, 'objeto' => (string) $fila->objeto],
        ];
    }

    /**
     * Una solicitud por certificar: sus recursos con el cupo de cada uno y la
     * cantidad que se propone para cada meta.
     *
     * @return array<string, mixed>|null
     */
    public function porCertificar(int $id): ?array
    {
        $solicitud = $this->solicitud($id);
        if ($solicitud === null) {
            return null;
        }
        $propuestas = $this->cantidadesPropuestas($solicitud['renglones']);
        $cupos = (new CupoQuery($this->db))->deRenglones($solicitud['renglones'], $solicitud['vigencia']);
        $pedido = Cupo::pedido($solicitud['renglones'], $cupos);
        foreach ($solicitud['detalle'] as &$proyecto) {
            foreach ($proyecto['indicadores_seleccionados'] as &$indicador) {
                foreach ($indicador['metas_seleccionadas'] as &$meta) {
                    $meta['cantidad'] = $propuestas[$meta['llave']];
                    foreach ($meta['fuentes_seleccionadas'] as &$fuente) {
                        $cupo = $cupos[$fuente['llave']];
                        $fuente += [
                            'disponible' => $cupo->disponible(),
                            'quedaria' => round($cupo->disponible() - $pedido[$cupo->rubro], 2),
                            'alcanza' => $cupo->alcanza($pedido[$cupo->rubro]),
                        ];
                    }
                    unset($fuente);
                }
                unset($meta);
            }
            unset($indicador);
        }
        unset($proyecto);

        return $solicitud;
    }

    /**
     * Las solicitudes pendientes y sin vencer, primero la que vence antes.
     * `covered` dice si el presupuesto que queda alcanza para certificarla.
     *
     * @param  string  $hoy  Y-m-d
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function solicitudesPendientes(string $texto, int $pagina, int $porPagina, string $hoy): array
    {
        $like = '%'.addcslashes($texto, '%_\\').'%';
        $query = $this->db->table('plan_solicitud_proyectos_cab as s')->leftJoin('planacareas as a', 'a.codarea', '=', 's.solicita')
            ->where('s.estado', EstadoSolicitud::Pendiente->value)->where('s.fecha_vencimiento', '>=', $hoy)
            ->whereNotExists(static fn (Builder $certificado): Builder => $certificado->selectRaw('1')->from('contrasolicitudproyecto as c')->whereColumn('c.solicitud_id', 's.id')->where('c.estado', CertificadoProyecto::VIGENTE));
        if ($texto !== '') {
            $query->where(static fn (Builder $q): Builder => $q->where('s.objeto', 'like', $like)->orWhere('a.nombrearea', 'like', $like)->orWhere('s.id', ctype_digit($texto) ? (int) $texto : 0));
        }

        $total = (clone $query)->count();
        $filas = $query->orderBy('s.fecha_vencimiento')->orderBy('s.id')->offset(($pagina - 1) * $porPagina)->limit($porPagina)
            ->get(['s.id', 's.fecha_solicitud', 's.fecha_vencimiento', 's.objeto', 's.total', 'a.nombrearea']);
        $alcanzan = $this->alcanzan($filas->mapWithKeys(static fn (\stdClass $fila): array => [(int) $fila->id => substr((string) $fila->fecha_solicitud, 0, 4)])->all());

        return [
            'total' => $total,
            'rows' => $filas
                ->map(static fn (\stdClass $fila): array => [
                    'number' => (int) $fila->id, 'date' => (string) $fila->fecha_solicitud, 'due_date' => (string) $fila->fecha_vencimiento,
                    'concept' => (string) $fila->objeto, 'area' => (string) $fila->nombrearea, 'value' => (float) $fila->total,
                    'covered' => $alcanzan[(int) $fila->id],
                ])->all(),
        ];
    }

    /**
     * Si queda presupuesto para certificar cada solicitud por separado. Lee los
     * recursos de todas a la vez, y cada proyecto una sola vez por vigencia.
     *
     * @param  array<int, string>  $solicitudes  id => vigencia
     * @return array<int, bool>
     */
    private function alcanzan(array $solicitudes): array
    {
        $renglones = $this->db->table('plan_solicitud_proyectos_det')->whereIn('solicitud_id', array_keys($solicitudes))->get()
            ->groupBy('solicitud_id')->map(static fn (Collection $filas): array => $filas->map(static fn (\stdClass $fila): Renglon => new Renglon(
                (int) $fila->banco_proyecto_id,
                (string) $fila->indicador,
                (string) $fila->meta,
                (string) $fila->fuente,
                (string) $fila->medio_pago,
                (float) $fila->valor,
            ))->all())->all();
        $alcanzan = array_fill_keys(array_keys($solicitudes), false);
        foreach (array_unique($solicitudes) as $vigencia) {
            $delAno = array_intersect_key($renglones, array_filter($solicitudes, static fn (string $otra): bool => $otra === $vigencia));
            $cupos = (new CupoQuery($this->db))->deRenglones(array_merge(...array_values($delAno)), $vigencia);
            foreach ($delAno as $id => $suyos) {
                $pedido = Cupo::pedido($suyos, $cupos);
                $alcanzan[$id] = array_all($suyos, static fn (Renglon $renglon): bool => $cupos[$renglon->llave()]->alcanza($pedido[$cupos[$renglon->llave()]->rubro]));
            }
        }

        return $alcanzan;
    }

    /**
     * @return list<array{id: int}>  los de esa vigencia
     */
    public function consecutivos(string $vigencia): array
    {
        return $this->db->table('contrasolicitudproyecto')->where('vigencia', $vigencia)->orderBy('consecutivo')->pluck('consecutivo')
            ->map(static fn (mixed $consecutivo): array => ['id' => (int) $consecutivo])->all();
    }

    /**
     * @return array{consecutivo: int, vigencia: string}|null
     */
    public function ultimo(): ?array
    {
        $fila = $this->db->table('contrasolicitudproyecto')->orderByDesc('vigencia')->orderByDesc('consecutivo')->first(['consecutivo', 'vigencia']);

        return $fila === null ? null : ['consecutivo' => (int) $fila->consecutivo, 'vigencia' => (string) $fila->vigencia];
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(CertificadoProyectoSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('c.estado', $search->status);
        }
        $total = (clone $query)->count();
        $query->leftJoin('planacareas as a', 'a.codarea', '=', 's.solicita')->orderByDesc('c.vigencia')->orderByDesc('c.consecutivo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => $query->select('c.consecutivo', 'c.vigencia', 'c.fecha', 'c.estado', 'c.solicitud_id', 's.total', 'a.nombrearea')->selectRaw(self::OBJETO.' AS objeto')->get()
                ->map(static fn (\stdClass $fila): array => [
                    'number' => (int) $fila->consecutivo,
                    'year' => (string) $fila->vigencia,
                    'date' => (string) $fila->fecha,
                    'request' => (int) $fila->solicitud_id,
                    'concept' => (string) $fila->objeto,
                    'area' => (string) $fila->nombrearea,
                    'value' => (float) $fila->total,
                    'status' => (string) $fila->estado,
                    'status_label' => CertificadoProyecto::ESTADOS[$fila->estado] ?? (string) $fila->estado,
                ])->all(),
            'total' => $total,
        ];
    }

    /**
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(CertificadoProyectoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(CertificadoProyecto::ESTADOS), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('c.estado, COUNT(*) AS total, SUM(s.total) AS valor')->groupBy('c.estado')->get() as $fila) {
            $totals[(string) $fila->estado] = ['count' => (int) $fila->total, 'amount' => (float) $fila->valor];
        }

        return $totals;
    }

    /**
     * La cantidad que se propone certificar de cada meta: la programada, en la
     * proporción de lo solicitado sobre lo asignado al indicador en el banco.
     * Se conserva que lo asignado suma todos los años y no solo el de la
     * solicitud.
     *
     * @param  list<Renglon>  $renglones
     * @return array<string, float>  por Renglon::llaveMeta()
     */
    private function cantidadesPropuestas(array $renglones): array
    {
        $solicitado = [];
        $propuestas = [];
        foreach ($renglones as $renglon) {
            $solicitado[$renglon->llaveMeta()] = ($solicitado[$renglon->llaveMeta()] ?? 0.0) + $renglon->valor;
        }
        foreach ($renglones as $renglon) {
            $asignado = (float) $this->db->table('plan_banco_proyectos_det')->where('banco_proyecto_id', $renglon->proyecto)->where('indicador', $renglon->indicador)->sum('valor');
            $propuestas[$renglon->llaveMeta()] = $asignado === 0.0 ? 0.0 : round($solicitado[$renglon->llaveMeta()] / $asignado * (float) $renglon->programada, 2);
        }

        return $propuestas;
    }

    /**
     * @return array<string, float>  por Renglon::llaveMeta()
     */
    private function cantidades(int $codigo): array
    {
        $cantidades = [];
        foreach ($this->db->table('plan_certificado_metas')->where('cab_id', $codigo)->get() as $fila) {
            $cantidades[Renglon::llaveDeMeta((int) $fila->banco_proyecto_id, (string) $fila->indicador, (string) $fila->codigo)] = (float) $fila->cantidad;
        }

        return $cantidades;
    }

    /**
     * @param  array<string, float>  $cantidades
     * @return array<string, mixed>|null
     */
    private function solicitud(int $id, array $cantidades = []): ?array
    {
        $fila = $this->db->table('plan_solicitud_proyectos_cab as s')->leftJoin('planacareas as a', 'a.codarea', '=', 's.solicita')
            ->where('s.id', $id)->first(['s.*', 'a.nombrearea as nombre_solicita']);
        if ($fila === null) {
            return null;
        }
        $vigencia = substr((string) $fila->fecha_solicitud, 0, 4);
        $recursos = (new RecursosDocumento($this->db))->deSolicitud($id, $vigencia, $cantidades);

        return [
            ...(array) $fila,
            'vigencia' => $vigencia,
            'vigencias_futuras' => $this->db->table('plan_solicitud_proyectos_cab_vigencias_futuras')->where('solicitud_id', $id)->orderBy('id')
                ->get(['vigencia', 'sector', 'fuente', 'proyecto', 'valor'])->map(static fn (\stdClass $futura): array => (array) $futura)->all(),
            'detalle' => $recursos['detalle'],
            'renglones' => $recursos['renglones'],
        ];
    }

    /** Todos los filtros menos el estado. */
    private function matching(CertificadoProyectoSearch $search): Builder
    {
        $query = $this->db->table('contrasolicitudproyecto as c')->join('plan_solicitud_proyectos_cab as s', 's.id', '=', 'c.solicitud_id');
        if ($search->number !== null) {
            return $query->where('c.consecutivo', $search->number);
        }
        $enDetalle = static fn (callable $filtro): \Closure => static function (Builder $detalle) use ($filtro): void {
            $filtro($detalle->selectRaw('1')->from('plan_solicitud_proyectos_det as d')->join('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')->whereColumn('d.solicitud_id', 's.id'));
        };
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $texto): Builder => $texto->where('c.observaciones', 'like', $like)->orWhere('c.descripcion', 'like', $like)
                ->orWhereExists($enDetalle(static fn (Builder $detalle): Builder => $detalle->where(static fn (Builder $proyecto): Builder => $proyecto->where('b.bpin', 'like', $like)->orWhere('b.objeto', 'like', $like)))));
        }
        if ($search->request !== null) {
            $query->where('c.solicitud_id', $search->request);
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
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '<=', $search->dateTo));
        }

        return $query;
    }
}
