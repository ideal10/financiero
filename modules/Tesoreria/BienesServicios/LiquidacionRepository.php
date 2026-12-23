<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;

/**
 * Reads goods and services settlements (`tesobienesservicios`) as
 * teso-liquidabienesserviciosbuscar.php and teso-liquidabienesserviciosver.php
 * did. LiquidacionAnnulment annuls them.
 */
final class LiquidacionRepository
{
    /** Si la liquidación `b` tiene un recibo activo. */
    private const string IS_COLLECTED = "EXISTS (SELECT 1 FROM teso_ingreso_bienes_servicios i WHERE i.id_recaudo = b.id_recaudo AND i.estado = 'S')";

    /** Lo que suman las líneas de `b`, sin IVA. */
    private const string LINE_VALUE = 'COALESCE((SELECT SUM(d.valor) FROM tesobienesservicios_det d WHERE d.id_recaudo = b.id_recaudo), 0)';

    /** Whether `tesobienesservicios_det` has the `iva` column, checked once. */
    private ?bool $linesHaveVat = null;

    /**
     * @param  LegacyNames  $names  read over mysqli
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
    ) {
    }

    /**
     * Una página de las liquidaciones encontradas, de la más nueva a la más
     * vieja, y cuántas son. Cada una con el recibo que la recaudó
     * (`teso_ingreso_bienes_servicios`), si se puede anular y sus valores: el
     * de sus líneas sin IVA, el IVA, su suma y las retenciones guardadas.
     *
     * @return array{rows: list<array{number: string, third_party: string, third_party_name: string, date: string, concept: string, value: float, vat: float, total: float, withholdings: float, status: string, receipt: string, annulment: string, collection: string|null, status_label: string}>, total: int}
     */
    public function search(LiquidacionSearch $search): array
    {
        $query = $this->filtered($search)
            ->select('b.*')
            ->selectRaw(self::LINE_VALUE.' AS line_value')
            ->selectRaw($this->lineVat().' AS line_vat')
            ->selectRaw('COALESCE((SELECT SUM(r.valor) FROM tesobienesservicios_retenciones r WHERE r.id_orden = b.id_recaudo), 0) AS withholding_total')
            ->orderByDesc('b.id_recaudo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return ['rows' => array_map(function (array $row): array {
            $number = $this->number($row['id_recaudo']);
            $status = (string) $row['estado'];
            $collection = $this->collection($number, $status);
            $isCollected = $status === 'S' && $collection['annulment'] === 'collected';

            return [
                'number' => $number,
                'third_party' => (string) $row['tercero'],
                'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
                'date' => (string) $row['fecha'],
                'concept' => (string) $row['concepto'],
                'value' => (float) $row['line_value'],
                'vat' => (float) $row['line_vat'],
                'total' => (float) $row['line_value'] + (float) $row['line_vat'],
                'withholdings' => (float) $row['withholding_total'],
                'status' => $status,
                ...$collection,
                'collection' => $isCollected ? $collection['receipt'] : null,
                'status_label' => LiquidacionSearch::STATUSES[$isCollected ? LiquidacionSearch::COLLECTED : $status] ?? LiquidacionSearch::STATUSES[LiquidacionSearch::ANNULLED],
            ];
        }, $this->rows($query)), 'total' => $this->filtered($search)->count()];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda. Una activa con un recibo activo cuenta como recaudada.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(LiquidacionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(LiquidacionSearch::STATUSES), ['count' => 0, 'amount' => 0.0]);
        $found = $this->matching($search)
            ->selectRaw("IF(b.estado = 'S' AND ".self::IS_COLLECTED.", 'P', b.estado) AS shown")
            ->selectRaw(self::LINE_VALUE.' + '.$this->lineVat().' AS total');
        foreach ($this->db->query()->fromSub($found, 'f')->selectRaw('f.shown, COUNT(*) AS quantity, SUM(f.total) AS amount')->groupBy('f.shown')->get() as $row) {
            $totals[(string) $row->shown] = ['count' => (int) $row->quantity, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * The receipt that collected the settlement and whether it can be
     * annulled, or null when the settlement does not exist.
     *
     * @return array{receipt: string, annulment: 'collected'|'allowed'|'annulled'}|null
     */
    public function annulment(string $number): ?array
    {
        $status = $this->first($this->db->table('tesobienesservicios')->select('estado')->where('id_recaudo', $number))['estado'] ?? null;

        return $status === null ? null : $this->collection($number, (string) $status);
    }

    /**
     * The settlements before and after this number, for the arrows of the
     * Ver screen, or null at either end.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = (array) $this->db->query()
            ->selectSub(fn (Builder $previous): Builder => $previous->from('tesobienesservicios')->selectRaw('MAX(id_recaudo)')->where('id_recaudo', '<', $number), 'previous')
            ->selectSub(fn (Builder $next): Builder => $next->from('tesobienesservicios')->selectRaw('MIN(id_recaudo)')->where('id_recaudo', '>', $number), 'next')
            ->get()
            ->first();

        return [
            'previous' => $row['previous'] === null ? null : $this->number($row['previous']),
            'next' => $row['next'] === null ? null : $this->number($row['next']),
        ];
    }

    /**
     * The settlement as the Ver screen showed it, or null when it does not
     * exist.
     *
     * The legacy screen named every line after the first line's income,
     * labelled each line's cost center with the name of the previous line's
     * cost center (the first one with the income's name), showed Causación
     * contable from whether that income is taxed, and looked the withholding
     * names up by code with the withholding's id. All of that is kept.
     *
     * @param  list<RetencionLiquidacion>  $defaultWithholdings  added after the saved ones, as the screen did
     */
    public function find(string $number, array $defaultWithholdings = []): ?LiquidacionDetail
    {
        $header = $this->first($this->db->table('tesobienesservicios')->where('id_recaudo', $number));
        if ($header === null) {
            return null;
        }

        // The amounts are read as text, as the legacy screen read them (15 significant digits), so the totals and the words match.
        $vat = $this->linesHaveVat() ? 'CAST(iva AS CHAR)' : "'0'";
        $details = $this->rows($this->db->table('tesobienesservicios_det')
            ->select('ingreso')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->addSelect('cc', 'fuente')
            ->selectRaw("{$vat} AS iva")
            ->where('id_recaudo', $number)
            ->orderBy('id_det'));
        $income = isset($details[0])
            ? $this->first($this->db->table('tesoingresos_ventas')->select('nombre', 'gravado')->where('codigo', (string) $details[0]['ingreso'])->where('estado', 'S')->orderBy('codigo')->limit(1))
            : null;
        $incomeName = (string) ($income['nombre'] ?? '');

        $lines = [];
        $previousName = $incomeName;
        foreach ($details as $detail) {
            $value = (float) $detail['valor'];
            $vat = (float) $detail['iva'];
            $lines[] = [
                'income_code' => (string) $detail['ingreso'],
                'income_name' => $incomeName,
                'cost_center' => $detail['cc'].' - '.$previousName,
                'source' => (string) $detail['fuente'],
                'value' => $value,
                'vat' => $vat,
                'total' => $value + $vat,
            ];
            $previousName = (string) ($this->first($this->db->table('centrocosto')->select('nombre')->where('estado', 'S')->where('id_cc', (string) $detail['cc'])->limit(1))['nombre'] ?? '');
        }

        $withholdings = [];
        foreach ($this->rows($this->db->table('tesobienesservicios_retenciones')->select('id_retencion', 'porcentaje')->selectRaw('CAST(valor AS CHAR) AS valor')->where('id_orden', $number)) as $row) {
            $code = strlen((string) $row['id_retencion']) > 1 ? (string) $row['id_retencion'] : '0'.$row['id_retencion'];
            $name = $this->first($this->db->table('tesoretenciones')->select('nombre')->where('codigo', $code)->limit(1))['nombre'] ?? '';
            $withholdings[] = new RetencionLiquidacion($code, (string) $name, (string) $row['porcentaje'], (float) $row['valor']);
        }

        return new LiquidacionDetail(
            $this->number($header['id_recaudo']),
            (string) $header['fecha'],
            (string) $header['vigencia'],
            $income !== null && $income['gravado'] !== 'N',
            (string) $header['concepto'],
            (string) $header['tercero'],
            $this->names->thirdParty((string) $header['tercero']),
            (string) $header['estado'],
            $lines,
            [...$withholdings, ...$defaultWithholdings],
        );
    }

    private function filtered(LiquidacionSearch $search): Builder
    {
        $query = $this->matching($search);

        return match ($search->number === null ? $search->status : '') {
            '' => $query,
            LiquidacionSearch::PENDING => $query->where('b.estado', 'S')->whereRaw('NOT '.self::IS_COLLECTED),
            LiquidacionSearch::COLLECTED => $query->where('b.estado', 'S')->whereRaw(self::IS_COLLECTED),
            default => $query->where('b.estado', $search->status),
        };
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(LiquidacionSearch $search): Builder
    {
        $query = $this->db->table('tesobienesservicios as b');
        if ($search->number !== null) {
            return $query->where('b.id_recaudo', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('b.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('b.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(fn (Builder $match): Builder => $match
                ->where('b.concepto', 'like', $like)
                ->orWhere('b.tercero', 'like', $like)
                ->orWhereRaw("EXISTS (SELECT 1 FROM terceros t WHERE t.cedulanit = b.tercero AND CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, '')) LIKE ?)", [$like]));
        }

        return $query->when($search->receipt !== null, fn (Builder $by): Builder => $by->whereRaw('EXISTS (SELECT 1 FROM teso_ingreso_bienes_servicios i WHERE i.id_recaudo = b.id_recaudo AND i.id_recibos = ?)', [$search->receipt]))
            ->when($search->value !== null, fn (Builder $by): Builder => $by->whereRaw('ROUND('.self::LINE_VALUE.' + '.$this->lineVat().', 2) = ROUND(?, 2)', [$search->value]));
    }

    /**
     * El IVA que suman las líneas de `b`.
     */
    private function lineVat(): string
    {
        return $this->linesHaveVat() ? 'COALESCE((SELECT SUM(d.iva) FROM tesobienesservicios_det d WHERE d.id_recaudo = b.id_recaudo), 0)' : '0';
    }

    /**
     * El recibo activo o, si no hay, uno de los otros.
     *
     * @return array{receipt: string, annulment: 'collected'|'allowed'|'annulled'}
     */
    private function collection(string $number, string $status): array
    {
        $receipt = $this->first($this->db->table('teso_ingreso_bienes_servicios')->select('id_recibos', 'estado')->where('id_recaudo', $number)->orderByRaw("estado = 'S' DESC")->limit(1));

        return [
            'receipt' => $receipt === null ? '0' : $this->number($receipt['id_recibos']),
            'annulment' => match (true) {
                $receipt !== null && $receipt['estado'] === 'S' => 'collected',
                $status === 'S' => 'allowed',
                default => 'annulled',
            },
        ];
    }

    /**
     * Some entities (cubarral_alcal, san_juan_alcal…) have the older
     * `tesobienesservicios_det` without `iva` and `cod_iva`; there the lines
     * are read with no VAT, as the legacy Ver screen (SELECT *) did.
     */
    private function linesHaveVat(): bool
    {
        return $this->linesHaveVat ??= $this->db->getSchemaBuilder()->hasColumn('tesobienesservicios_det', 'iva');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * The first row the query gives, or null; the query keeps its own limit.
     *
     * @return array<string, mixed>|null
     */
    private function first(Builder $query): ?array
    {
        $row = $query->get()->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * The FLOAT ids as the legacy screens printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
