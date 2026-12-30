<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the annual procurement plan for its search and view screens.
 */
final readonly class PaaRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * One page of entries, in the order they were registered, with how many
     * there are and what they all add up to.
     *
     * @return array{rows: list<array<string, mixed>>, total: int, estimated: float, current_year: float}
     */
    public function search(PaaSearch $search): array
    {
        $totals = $this->filtered($search)->selectRaw('COUNT(*) AS cantidad, SUM(p.valortotalest) AS estimado, SUM(p.valorestvigactual) AS vigente')->first();
        $query = $this->withNames($this->filtered($search))->orderBy('p.id')->selectRaw(
            "EXISTS (SELECT 1 FROM inve_certificado_paa c WHERE c.codigo_paa = p.codplan AND c.vigencia = p.vigencia AND c.estado <> 'N')
                OR EXISTS (SELECT 1 FROM inve_solicitud_paa s WHERE s.paa_id = p.id AND s.estado IN ('P', 'D')) AS en_uso",
        );
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => $query->get()->map(static fn (object $row): array => [
                ...Paa::fromRow((array) $row)->toArray(),
                'responsible' => TextoPaa::line((string) $row->contacto_respon),
                'in_use' => (bool) $row->en_uso,
            ])->values()->all(),
            'total' => (int) $totals->cantidad,
            'estimated' => (float) $totals->estimado,
            'current_year' => (float) $totals->vigente,
        ];
    }

    /**
     * How many entries the other filters find in each status.
     *
     * @return array<string, array{count: int}>
     */
    public function statusTotals(PaaSearch $search): array
    {
        return $this->filtered($search, anyStatus: true)->groupBy('p.estado')->selectRaw('p.estado, COUNT(*) AS cantidad')->get()
            ->mapWithKeys(static fn (object $row): array => [(string) $row->estado => ['count' => (int) $row->cantidad]])->all();
    }

    /**
     * Every entry the filters find, to export.
     */
    public function listing(PaaSearch $search): ListadoPaa
    {
        return ListadoPaa::fromScreen($this->withNames($this->filtered($search))->orderBy('p.id')->get()->map(static fn (object $row): array => [
            'codigo' => $row->codplan,
            'descripcion' => $row->descripcion,
            'fecha' => $row->fechaestinicio,
            'duracion_estimada' => $row->duracionest,
            'dias' => $row->dias,
            'nombre_modalidad' => $row->metodo,
            'nombre_fuente' => $row->origen,
            'valor_estimado' => $row->valortotalest,
            'valor_vigencia' => $row->valorestvigactual,
            'contacto_respon' => $row->contacto_respon,
            'codigos_unspsc' => $row->codigosunspsc,
        ])->values()->all());
    }

    public function find(int $id): ?Paa
    {
        $row = $this->withNames($this->db->table('contraplancompras as p'))->where('p.id', $id)->first();

        return $row === null ? null : Paa::fromRow((array) $row);
    }

    /**
     * The numbers registered before and after it in its year.
     *
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(Paa $entry): array
    {
        $year = fn (): Builder => $this->db->table('contraplancompras')->where('vigencia', $entry->fiscalYear);
        $previous = $year()->where('id', '<', $entry->id)->orderByDesc('id')->value('codplan');
        $next = $year()->where('id', '>', $entry->id)->orderBy('id')->value('codplan');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * The id of the entry with that number in the year, or null.
     */
    public function idOf(string $fiscalYear, string $number): ?int
    {
        $id = $this->db->table('contraplancompras')->where('vigencia', $fiscalYear)->where('codplan', $number)->max('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The years with entries, newest first.
     *
     * @return list<string>
     */
    public function fiscalYears(): array
    {
        return $this->db->table('contraplancompras')->distinct()->orderByDesc('vigencia')->pluck('vigencia')->map(static fn (mixed $year): string => (string) $year)->values()->all();
    }

    /**
     * Who signs the procurement plan's certificates on that date, and so its
     * registration statements. Unlike a certificate, a statement is not
     * recorded as a signed document.
     *
     * @param  string  $date  Y-m-d
     * @return list<Signatory>
     */
    public function signatories(string $date): array
    {
        return $this->db->table('adm_firma_det as d')
            ->join('adm_firma as f', 'f.id', '=', 'd.firma_id')
            ->join('usuarios as u', 'u.id_usu', '=', 'd.usuario')
            ->where('d.firma_id', CertificadoPaa::SIGNATURE)
            ->where('f.estado', 1)
            ->where('d.fecha_inicial', '<=', $date)
            ->where('d.fecha_final', '>=', $date)
            ->orderBy('d.orden')
            ->get(['u.nom_usu as nombre', 'd.cargo'])
            ->map(static fn (object $row): Signatory => Signatory::fromSignedDocumentRow((array) $row))
            ->values()
            ->all();
    }

    private function filtered(PaaSearch $search, bool $anyStatus = false): Builder
    {
        $like = static fn (string $text): string => '%'.addcslashes($text, '%_\\').'%';

        return $this->db->table('contraplancompras as p')
            ->where('p.vigencia', $search->fiscalYear)
            ->when(! $anyStatus, fn (Builder $query) => $query->where('p.estado', $search->status))
            ->when($search->text !== '', fn (Builder $query) => $query->where(
                fn (Builder $either) => $either->where('p.codplan', 'like', $like($search->text))->orWhere('p.descripcion', 'like', $like($search->text)),
            ))
            ->when($search->method !== '', fn (Builder $query) => $query->where('p.modalidad', $search->method))
            ->when($search->source !== '', fn (Builder $query) => $query->where('p.fuente', $search->source))
            ->when($search->responsible !== '', fn (Builder $query) => $query->where('p.contacto_respon', 'like', $like($search->responsible)));
    }

    private function withNames(Builder $query): Builder
    {
        return $query->leftJoin('plan_modalidad_seleccion as m', 'm.codigo', '=', 'p.modalidad')
            ->leftJoin('plan_fuentes_paa as f', 'f.codigo', '=', 'p.fuente')
            ->select('p.*', 'm.nombre as metodo', 'f.nombre as origen');
    }
}
