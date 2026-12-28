<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Identity\User;
use App\Identity\UserDirectory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los certificados de retención expedidos (`tesocertificados_retencion`) y
 * los documentos que certifican (`tesocertificados_retencion_det`).
 */
final readonly class CertificadoRetencionRepository
{
    public function __construct(
        private Connection $db,
        private UserDirectory $users,
    ) {
    }

    /**
     * Una página, del último expedido al primero, y cuántos son.
     *
     * @return array{rows: list<array{number: int, date: string, type_label: string, third_party: string, third_party_name: string, from: string, until: string, value: float, user: string, status: string, status_label: string}>, total: int}
     */
    public function search(CertificadoRetencionSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('c.estado', $search->status);
        }
        $total = (clone $query)->count();

        $query->select('c.*')->orderByDesc('c.id_certificado');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return ['rows' => $this->rows($query), 'total' => $total];
    }

    /**
     * Cuántos hay en cada estado y cuánto certifican, con los demás filtros de
     * la búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(CertificadoRetencionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(CertificadoRetencionDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('c.estado, COUNT(*) AS total, SUM(c.valor) AS amount')->groupBy('c.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    /**
     * Los vigentes del mismo tercero y tipo con algún día en común: antes de
     * generar otro, la pantalla los muestra.
     *
     * @return list<array{number: int, date: string, type_label: string, third_party: string, third_party_name: string, from: string, until: string, value: float, user: string, status: string, status_label: string}>
     */
    public function overlapping(ConsultaRetenciones $request): array
    {
        return $this->rows($this->db->table('tesocertificados_retencion as c')->select('c.*')
            ->where('c.tercero', $request->thirdParty)
            ->where('c.tipo', $request->type->value)
            ->where('c.estado', 'S')
            ->where('c.fecha_inicial', '<=', $request->until)
            ->where('c.fecha_final', '>=', $request->from)
            ->orderByDesc('c.id_certificado'));
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesocertificados_retencion')->where('id_certificado', '<', $number)->max('id_certificado');
        $next = $this->db->table('tesocertificados_retencion')->where('id_certificado', '>', $number)->min('id_certificado');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    public function find(int $number): ?CertificadoRetencionDetail
    {
        $row = $this->db->table('tesocertificados_retencion')->where('id_certificado', $number)->first();
        if ($row === null) {
            return null;
        }
        $documents = $this->db->table('tesocertificados_retencion_det')->where('id_certificado', $number)->orderBy('id_det')->get();

        return new CertificadoRetencionDetail(
            $number,
            (string) $row->fecha,
            (string) $row->estado,
            new ConsultaRetenciones(
                (string) $row->tercero,
                TipoRetencion::from((string) $row->tipo),
                (string) $row->fecha_inicial,
                (string) $row->fecha_final,
                (int) $row->id_retencion,
            ),
            (string) $row->digito_verificacion,
            (string) $row->nombre_tercero,
            (string) $row->ciudad,
            $this->userNames([(string) $row->usuario])[$row->usuario] ?? (string) $row->usuario,
            new RetencionesPracticadas(array_values($documents->map(static fn (object $document): RetencionDocumento => RetencionDocumento::fromRow((array) $document))->all())),
        );
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(CertificadoRetencionSearch $search): Builder
    {
        $query = $this->db->table('tesocertificados_retencion as c');
        if ($search->number !== null) {
            return $query->where('c.id_certificado', $search->number);
        }

        $detail = static fn (Builder $q): Builder => $q->from('tesocertificados_retencion_det as d')->selectRaw('1')->whereColumn('d.id_certificado', 'c.id_certificado');
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '<=', $search->dateTo));
        }
        if ($search->order !== null) {
            $query->whereExists(static fn (Builder $q): Builder => $detail($q)->where('d.id_orden', $search->order));
        }
        if ($search->value !== null) {
            $query->whereRaw('c.valor = ROUND(?, 2)', [$search->value]);
        }
        if ($search->type !== '') {
            $query->where('c.tipo', $search->type);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $documents = $this->documentsOfUsersNamed($search->text);
            $query->where(static fn (Builder $any): Builder => $any
                ->where('c.tercero', 'like', $like)
                ->orWhere('c.nombre_tercero', 'like', $like)
                ->orWhereIn('c.usuario', $documents)
                ->orWhereExists(static fn (Builder $q): Builder => $detail($q)
                    ->where(static fn (Builder $retention): Builder => $retention->where('d.nombre', 'like', $like)->orWhere('d.codigo', $search->text))));
        }

        return $query;
    }

    /**
     * @return list<array{number: int, date: string, type_label: string, third_party: string, third_party_name: string, from: string, until: string, value: float, user: string, status: string, status_label: string}>
     */
    private function rows(Builder $query): array
    {
        $rows = array_values($query->get()->all());
        $names = $this->userNames(array_map(static fn (object $row): string => (string) $row->usuario, $rows));

        return array_map(static fn (object $row): array => [
            'number' => (int) $row->id_certificado,
            'date' => (string) $row->fecha,
            'type_label' => TipoRetencion::tryFrom((string) $row->tipo)?->label() ?? (string) $row->tipo,
            'third_party' => (string) $row->tercero,
            'third_party_name' => (string) $row->nombre_tercero,
            'from' => (string) $row->fecha_inicial,
            'until' => (string) $row->fecha_final,
            'value' => round((float) $row->valor, 2),
            'user' => $names[$row->usuario] ?? (string) $row->usuario,
            'status' => (string) $row->estado,
            'status_label' => CertificadoRetencionDetail::STATUSES[$row->estado] ?? (string) $row->estado,
        ], $rows);
    }

    /**
     * Quienes han expedido certificados y cuyo nombre contiene el texto.
     *
     * @return list<string>
     */
    private function documentsOfUsersNamed(string $text): array
    {
        $names = $this->userNames($this->db->table('tesocertificados_retencion')->distinct()->pluck('usuario')->map(strval(...))->all());

        return array_map(strval(...), array_keys(array_filter($names, static fn (string $name): bool => mb_stripos($name, $text) !== false)));
    }

    /**
     * El nombre de cada uno; el que ya no existe no sale.
     *
     * @param  array<array-key, string>  $documents
     * @return array<array-key, string>  por documento
     */
    private function userNames(array $documents): array
    {
        $documents = array_values(array_unique(array_filter($documents, static fn (string $document): bool => $document !== '')));

        return $documents === [] ? [] : array_map(static fn (User $user): string => $user->displayName, $this->users->manyByDocuments($documents));
    }
}
