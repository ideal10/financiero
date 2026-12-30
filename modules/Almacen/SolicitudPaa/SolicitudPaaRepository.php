<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use App\Identity\User;
use App\Identity\UserDirectory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Almacen\Adquisiciones\CertificadoPaa;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\PaaStore;
use Modules\Almacen\Adquisiciones\TextoPaa;

/**
 * Reads the requests for their screens. A requester sees only their own; the
 * reviewer, everybody's.
 */
final readonly class SolicitudPaaRepository
{
    public function __construct(private Connection $db, private UserDirectory $users)
    {
    }

    /**
     * One page of requests, the newest first.
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(SolicitudPaaSearch $search): array
    {
        $total = $this->filtered($search)->count();
        $query = $this->filtered($search)->select('s.*', 'p.codplan', 'p.descripcion as paa_descripcion', 'c.codigo as certificado')->orderByDesc('s.id');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        $rows = $query->get();
        $users = $this->users->manyByLocalIds($rows->map(static fn (object $row): int => (int) $row->usuario_id)->unique()->values()->all());

        return [
            'rows' => $rows->map(static fn (object $row): array => [
                ...SolicitudPaa::fromRow([...(array) $row, 'solicitante' => ($users[(int) $row->usuario_id] ?? null)?->displayName])->toArray(),
                'plan_number' => (string) $row->codplan,
                'plan_description' => (string) $row->paa_descripcion,
                'certificate_number' => (string) $row->certificado,
            ])->values()->all(),
            'total' => $total,
        ];
    }

    /**
     * How many requests the other filters find in each status.
     *
     * @return array<string, array{count: int}>
     */
    public function statusTotals(SolicitudPaaSearch $search): array
    {
        return $this->filtered($search, anyStatus: true)->groupBy('s.estado')->selectRaw('s.estado, COUNT(*) AS cantidad')->get()
            ->mapWithKeys(static fn (object $row): array => [(string) $row->estado => ['count' => (int) $row->cantidad]])->all();
    }

    /**
     * @param  ?int  $requesterId  null when the user may see everybody's
     */
    public function find(int $id, ?int $requesterId): ?SolicitudPaa
    {
        $row = $this->db->table('inve_solicitud_paa as s')
            ->where('s.id', $id)
            ->when($requesterId !== null, fn (Builder $query) => $query->where('s.usuario_id', $requesterId))
            ->first();

        return $row === null ? null : SolicitudPaa::fromRow([
            ...(array) $row,
            'solicitante' => $this->users->byLocalId((int) $row->usuario_id)?->displayName,
            'revisor' => $row->revisor_id === null ? null : $this->users->byLocalId((int) $row->revisor_id)?->displayName,
        ]);
    }

    /**
     * The numbers made before and after it in its year, among those the user sees.
     *
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(SolicitudPaa $request, ?int $requesterId): array
    {
        $year = fn (): Builder => $this->db->table('inve_solicitud_paa')->where('vigencia', $request->fiscalYear)
            ->when($requesterId !== null, fn (Builder $query) => $query->where('usuario_id', $requesterId));
        $previous = $year()->where('id', '<', $request->id)->orderByDesc('id')->value('consecutivo');
        $next = $year()->where('id', '>', $request->id)->orderBy('id')->value('consecutivo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * The id of the request with that number in the year, or null.
     *
     * @param  ?int  $requesterId  null when the user may see everybody's
     */
    public function idOf(string $fiscalYear, string $number, ?int $requesterId): ?int
    {
        $id = $this->db->table('inve_solicitud_paa')->where('vigencia', $fiscalYear)->where('consecutivo', $number)
            ->when($requesterId !== null, fn (Builder $query) => $query->where('usuario_id', $requesterId))
            ->max('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @return list<string>
     */
    public function codes(int $id): array
    {
        return $this->db->table('inve_solicitud_paa_codigo')->where('solicitud_id', $id)->orderBy('id')->pluck('codigo')->map(static fn (mixed $code): string => (string) $code)->values()->all();
    }

    /**
     * The certificate it issued, as it is now, or null.
     *
     * @return array{id: int, number: string, date: string, annulled: bool, warehouse: list<string>}|null
     */
    public function certificate(SolicitudPaa $request): ?array
    {
        $row = $request->certificateId === null ? null : $this->db->table('inve_certificado_paa')->where('id', $request->certificateId)->first(['id', 'codigo', 'fecha', 'estado']);

        return $row === null ? null : [
            'id' => (int) $row->id,
            'number' => (string) $row->codigo,
            'date' => (string) $row->fecha,
            'annulled' => $row->estado === CertificadoPaa::VOIDED,
            'warehouse' => $this->db->table('inve_certificado_paa_det')->where('certificado_id', $row->id)->where('ingresa_almacen', 1)->orderBy('id')
                ->pluck('codigo_aprobado')->map(static fn (mixed $code): string => (string) $code)->values()->all(),
        ];
    }

    /**
     * The entry before and after a modification: the present one against the
     * proposal, or, once approved, how it was then.
     *
     * @param  Paa  $entry  the entry as it is now
     * @return array{before: Paa, after: Paa}
     */
    public function modification(SolicitudPaa $request, Paa $entry): array
    {
        $row = (array) $this->db->table('inve_solicitud_paa_cambio')->where('solicitud_id', $request->id)->first();
        $previous = is_string($row['anterior'] ?? null) ? json_decode($row['anterior'], true) : null;
        $before = is_array($previous) ? Paa::fromRow($previous) : $entry;

        return ['before' => $before, 'after' => $before->withData(DatosModificacionPaa::fromRow($row, $this->codes($request->id), $request->reason)->entry)];
    }

    /**
     * The active entries of a year with that number or description, and what
     * each still has to certify, to choose one.
     *
     * @return list<array{id: int, number: string, description: string, responsible: string, current_year: float, available: float}>
     */
    public function entries(string $fiscalYear, string $text, int $limit): array
    {
        $like = '%'.addcslashes($text, '%_\\').'%';

        return $this->db->table('contraplancompras as p')
            ->where('p.vigencia', $fiscalYear)
            ->where('p.estado', PaaStore::ACTIVE)
            ->when($text !== '', fn (Builder $query) => $query->where(
                fn (Builder $either) => $either->where('p.codplan', $text)->orWhere('p.descripcion', 'like', $like)->orWhere('p.contacto_respon', 'like', $like),
            ))
            ->orderByRaw('p.codplan = ? DESC', [$text])
            ->orderBy('p.id')
            ->limit($limit)
            ->select('p.id', 'p.codplan', 'p.descripcion', 'p.contacto_respon', 'p.valorestvigactual')
            ->selectSub($this->db->table('inve_certificado_paa as c')->selectRaw('SUM(c.valor_solicitado)')->whereColumn('c.codigo_paa', 'p.codplan')->whereColumn('c.vigencia', 'p.vigencia')
                ->where('c.estado', '<>', CertificadoPaa::VOIDED), 'certificado')
            ->selectSub($this->db->table('inve_solicitud_paa as s')->selectRaw('SUM(s.valor)')->whereColumn('s.paa_id', 'p.id')
                ->where('s.tipo', TipoSolicitudPaa::Certificate->value)->where('s.estado', EstadoSolicitudPaa::Pending->value), 'solicitado')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'number' => (string) $row->codplan,
                'description' => (string) $row->descripcion,
                'responsible' => TextoPaa::line((string) $row->contacto_respon),
                'current_year' => (float) $row->valorestvigactual,
                'available' => (new SaldoPaa((float) $row->valorestvigactual, (float) $row->certificado, (float) $row->solicitado))->available(),
            ])
            ->values()
            ->all();
    }

    /**
     * The years with requests, newest first.
     *
     * @return list<string>
     */
    public function fiscalYears(): array
    {
        return $this->db->table('inve_solicitud_paa')->distinct()->orderByDesc('vigencia')->pluck('vigencia')->map(static fn (mixed $year): string => (string) $year)->values()->all();
    }

    private function filtered(SolicitudPaaSearch $search, bool $anyStatus = false): Builder
    {
        $like = '%'.addcslashes($search->text, '%_\\').'%';

        return $this->db->table('inve_solicitud_paa as s')
            ->leftJoin('contraplancompras as p', 'p.id', '=', 's.paa_id')
            ->leftJoin('inve_certificado_paa as c', 'c.id', '=', 's.certificado_id')
            ->when($search->requesterId !== null, fn (Builder $query) => $query->where('s.usuario_id', $search->requesterId))
            ->when($search->fiscalYear !== '', fn (Builder $query) => $query->where('s.vigencia', $search->fiscalYear))
            ->when($search->type !== null, fn (Builder $query) => $query->where('s.tipo', $search->type?->value))
            ->when($search->status !== null && ! $anyStatus, fn (Builder $query) => $query->where('s.estado', $search->status?->value))
            ->when($search->text !== '', fn (Builder $query) => $query->where(
                fn (Builder $either) => $either->where('s.consecutivo', $search->text)->orWhere('p.codplan', $search->text)->orWhere('p.descripcion', 'like', $like)->orWhere('s.solicitante_nombre', 'like', $like)->orWhereIn('s.usuario_id', $this->requestersNamed($search->text)),
            ));
    }

    /**
     * The users with requests whose name has that text. The directory has no
     * search by name, and few users make requests.
     *
     * @return list<int>
     */
    private function requestersNamed(string $text): array
    {
        $ids = $this->db->table('inve_solicitud_paa')->distinct()->pluck('usuario_id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $named = array_filter($this->users->manyByLocalIds($ids), static fn (User $user): bool => mb_stripos($user->displayName, $text) !== false);

        return array_values(array_map(static fn (User $user): int => $user->localId, $named));
    }
}
