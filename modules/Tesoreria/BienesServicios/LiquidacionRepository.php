<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;

/**
 * Reads and annuls goods and services settlements (`tesobienesservicios`) as
 * teso-liquidabienesserviciosbuscar.php and teso-liquidabienesserviciosver.php
 * did.
 */
final class LiquidacionRepository
{
    /** Whether `tesobienesservicios_det` has the `iva` column, checked once. */
    private ?bool $linesHaveVat = null;

    /**
     * @param  LegacyNames  $names  and $auditLog read and write over mysqli, as the vouchers' transactions do
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
        private readonly AuditLog $auditLog,
    ) {
    }

    /**
     * The settlements that match, newest first, with the receipt that
     * collected each (`teso_ingreso_bienes_servicios`) and whether it can be
     * annulled, and its amounts: the value without VAT and the VAT of its
     * lines, their sum and the withholdings saved with it.
     *
     * @return list<array{number: string, third_party: string, third_party_name: string, date: string, concept: string, value: float, vat: float, total: float, withholdings: float, receipt: string, status: string, annulment: string}>
     */
    public function search(LiquidacionSearch $search): array
    {
        if ($search->number !== '' && $search->concept !== '') {
            // The legacy screen joined both conditions without AND: the query failed and listed nothing.
            return [];
        }

        $vat = $this->linesHaveVat() ? 'COALESCE((SELECT SUM(d.iva) FROM tesobienesservicios_det d WHERE d.id_recaudo = b.id_recaudo), 0)' : '0';
        $query = $this->db->table('tesobienesservicios as b')
            ->select('b.*')
            ->selectRaw('COALESCE((SELECT SUM(d.valor) FROM tesobienesservicios_det d WHERE d.id_recaudo = b.id_recaudo), 0) AS line_value')
            ->selectRaw("{$vat} AS line_vat")
            ->selectRaw('COALESCE((SELECT SUM(r.valor) FROM tesobienesservicios_retenciones r WHERE r.id_orden = b.id_recaudo), 0) AS withholding_total');
        match (true) {
            $search->number !== '' => $query->where('b.id_recaudo', 'like', $search->number),
            $search->concept !== '' => $query->where('b.concepto', 'like', $search->concept),
            default => $query->whereBetween('b.fecha', [$search->dateFrom, $search->dateTo]),
        };
        $rows = $this->rows($query->orderByDesc('b.id_recaudo'));

        return array_map(function (array $row): array {
            $number = $this->number($row['id_recaudo']);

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
                'status' => (string) $row['estado'],
                ...$this->collection($number, (string) $row['estado']),
            ];
        }, $rows);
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
     * Marks the settlement annulled, unless it was collected or already
     * annulled.
     *
     * The legacy screen also meant to annul its voucher, but that UPDATE
     * separated its conditions with a comma and never ran, so the voucher
     * stays active, as it did.
     */
    public function annul(string $number, ?AuditContext $audit = null): void
    {
        $annulment = $this->annulment($number);
        if ($annulment === null) {
            throw new InvalidLiquidacion("La liquidación {$number} no existe.");
        }
        if ($annulment['annulment'] === 'collected') {
            throw new InvalidLiquidacion("La liquidación {$number} ya tiene el recaudo {$annulment['receipt']} y no se puede anular.");
        }
        if ($annulment['annulment'] === 'annulled') {
            throw new InvalidLiquidacion("La liquidación {$number} ya está anulada.");
        }

        $this->db->table('tesobienesservicios')->where('id_recaudo', $number)->update(['estado' => 'N']);
        if ($audit !== null) {
            $row = $this->rows($this->db->table('tesobienesservicios')->select('fecha', 'tercero', 'concepto')->selectRaw('CAST(valortotal AS CHAR) AS valortotal')->where('id_recaudo', $number))[0];
            $thirdParty = (string) $row['tercero'];
            $this->auditLog->record(LiquidacionAudit::annulled($audit, $number, [
                'date' => (string) $row['fecha'],
                'third_party' => trim($thirdParty.' - '.$this->names->thirdParty($thirdParty), ' -'),
                'concept' => (string) $row['concepto'],
                'total' => (string) $row['valortotal'],
            ]));
        }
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

    /**
     * @return array{receipt: string, annulment: 'collected'|'allowed'|'annulled'}
     */
    private function collection(string $number, string $status): array
    {
        $receipt = $this->first($this->db->table('teso_ingreso_bienes_servicios')->select('id_recibos', 'estado')->where('id_recaudo', $number)->limit(1));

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
