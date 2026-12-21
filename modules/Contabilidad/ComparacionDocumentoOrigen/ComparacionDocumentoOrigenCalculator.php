<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\QueryException;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the Comparar liquidación ingresos, obligación - egresos, egresos -
 * obligación and nómina - egresos reports with the queries of the six legacy
 * screens (`cont-comparacion-liquidacion_ingresos.php`, `…_ingresosb.php`,
 * `…liquidacion_egreso.php`, `…egreso_liquidacion.php`,
 * `…nomina_egreso_Old.php` and `…nomina_egreso.php`): the movements of one
 * account, each voucher next to the vouchers of the document it comes from
 * or gives rise to (see ComparacionDocumentoOrigenSource and
 * docs/es/contabilidad/comparar-documento-origen.md).
 *
 * The movements are the active vouchers' lines of the account dated between
 * both days, in the order of the legacy query: one row per voucher (grouped)
 * or per voucher and third party. Whichever the source, a row of a voucher
 * type that is crossed lists the numbers of the vouchers of the other type
 * found through the source document, their debit minus credit (or credit
 * minus debit) on the account, and the difference with the movement.
 *
 * The legacy quirks are kept; each has its own test. The opening balance
 * queries of the legacy pages (a typo in their SQL, or a result never
 * printed) are not reproduced: nothing they read reached the screen.
 */
final class ComparacionDocumentoOrigenCalculator
{
    /** The voucher types the movement query never lists, outside the netted sources. */
    private const array PLAIN_EXCLUDED_TYPES = ['102', '103', '101'];

    /** The voucher types the netted sources' movement query never lists. */
    private const array NETTED_EXCLUDED_TYPES = [101, 102, 103];

    /** The pairs of vouchers that cancel each other: the voucher type and the type of its cancellation. */
    private const array CANCELLED_PAIRS = [[6, 2006], [2006, 6], [11, 2011], [2011, 11]];

    /** @var array<string, array{name: string, category: string}> */
    private array $voucherTypes = [];

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    /**
     * @return list<ComparacionDocumentoOrigenEntry>
     */
    public function calculate(ComparacionDocumentoOrigenSource $source, ComparacionDocumentoOrigenCriteria $criteria): array
    {
        $entries = [];
        foreach ($this->movements($source, $criteria) as $position => $movement) {
            $entry = $source->isPayroll()
                ? $this->payrollEntry($source, $criteria, $position, $movement)
                : $this->documentEntry($source, $criteria, $position, $movement);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * The movements of the account in the legacy query's order, with the
     * running balance the payroll screens print (from zero, over every
     * movement found, listed or not).
     *
     * @return list<array{type: int, number: string, date: string, costCenter: string, third: string, thirdName: string, detail: string, debit: float, credit: float, balanceBefore: float, balanceAfter: float, typeName: string, category: string, cadastral: ?string}>
     */
    private function movements(ComparacionDocumentoOrigenSource $source, ComparacionDocumentoOrigenCriteria $criteria): array
    {
        $movements = [];
        $balance = 0.0;
        foreach ($this->rows($this->movementsQuery($source, $criteria)) as $row) {
            $type = (int) $row['tipo_comp'];
            $debit = (float) ($row['debit'] ?? 0);
            $credit = (float) ($row['credit'] ?? 0);
            $balanceAfter = $balance + $debit - $credit;
            $voucherType = $this->voucherType($type);

            $movements[] = [
                'type' => $type,
                'number' => (string) $row['numerotipo'],
                'date' => (string) $row['fecha'],
                'costCenter' => (string) ($row['centrocosto'] ?? ''),
                'third' => (string) ($row['tercero'] ?? ''),
                'thirdName' => $this->names->thirdParty((string) ($row['tercero'] ?? '')),
                'detail' => (string) ($row['detalle'] ?? ''),
                'debit' => $debit,
                'credit' => $credit,
                'balanceBefore' => $balance,
                'balanceAfter' => $balanceAfter,
                'typeName' => $voucherType['name'],
                'category' => $voucherType['category'],
                'cadastral' => isset($row['cedula_catastral']) ? (string) $row['cedula_catastral'] : null,
            ];
            $balance = $balanceAfter;
        }

        return $movements;
    }

    /**
     * The legacy movements query. A year after 2017 also leaves out the
     * opening vouchers (type 7); the cost center filter is the legacy
     * `LIKE '%%'`, which drops a line with no cost center, and the
     * reversal condition `NOT IN ('')`, which drops a line with no voucher
     * id.
     */
    private function movementsQuery(ComparacionDocumentoOrigenSource $source, ComparacionDocumentoOrigenCriteria $criteria): Builder
    {
        $query = $this->db->query()
            ->fromRaw('comprobante_cab cab, comprobante_det det')
            ->select('cab.numerotipo', 'cab.tipo_comp', 'cab.fecha', 'cab.concepto', 'det.cuenta', 'det.tercero', 'det.centrocosto', 'det.detalle')
            ->selectRaw('SUM(det.valdebito) AS debit, SUM(det.valcredito) AS credit')
            ->when($source->usesCadastralColumns(), fn (Builder $query): Builder => $query->addSelect('det.bodega_ubicacion', 'det.cedula_catastral'))
            ->where('det.cuenta', $criteria->account)
            ->whereBetween('cab.fecha', [$criteria->dateFrom, $criteria->dateTo])
            ->whereColumn('det.tipo_comp', 'cab.tipo_comp')
            ->whereColumn('det.numerotipo', 'cab.numerotipo')
            ->where('cab.estado', '1')
            ->whereNotIn('det.id_comp', [''])
            ->when((int) substr($criteria->dateFrom, 0, 4) > 2017, fn (Builder $query): Builder => $query->where('cab.tipo_comp', '<>', '7'));

        if ($source->dropsCancelledPairs()) {
            $query->whereNotIn('cab.tipo_comp', self::NETTED_EXCLUDED_TYPES);
        } else {
            foreach (self::PLAIN_EXCLUDED_TYPES as $type) {
                $query->where('cab.tipo_comp', '<>', $type);
            }
        }

        $query->where('det.centrocosto', 'like', '%%')->where('det.cuenta', '!=', '');

        if ($source->dropsCancelledPairs()) {
            $query->whereNotExists(function (Builder $cancellation): void {
                $cancellation->from('comprobante_cab as cab2')
                    ->whereColumn('cab2.numerotipo', 'cab.numerotipo')
                    ->where('cab2.estado', '1')
                    ->where(function (Builder $pairs): void {
                        foreach (self::CANCELLED_PAIRS as [$type, $cancellationType]) {
                            $pairs->orWhere(fn (Builder $pair): Builder => $pair->where('cab.tipo_comp', $type)->where('cab2.tipo_comp', $cancellationType));
                        }
                    });
            });
        }

        if ($criteria->grouped) {
            return $query->groupBy('cab.numerotipo', 'cab.tipo_comp')->orderBy('cab.fecha');
        }

        $groupKey = $source->usesCadastralColumns()
            ? "CASE WHEN det.cedula_catastral IS NOT NULL AND det.cedula_catastral != '' THEN det.cedula_catastral ELSE det.tercero END, det.id_comp"
            : 'det.tercero, det.id_comp';

        return $query->groupByRaw($groupKey)->havingRaw('COUNT(DISTINCT det.id_comp) = 1')->orderBy('cab.fecha')->orderBy('cab.tipo_comp');
    }

    /**
     * The row of a movement of the settlement, obligation and disbursement
     * screens, or null when the screen leaves it out: its type is not in the
     * Tipo group, it is a reversed settlement, or (receipts, type 5) its
     * receipt is not of the chosen kind.
     *
     * @param  array<string, mixed>  $movement
     */
    private function documentEntry(ComparacionDocumentoOrigenSource $source, ComparacionDocumentoOrigenCriteria $criteria, int $position, array $movement): ?ComparacionDocumentoOrigenEntry
    {
        $type = $movement['type'];
        $number = $movement['number'];
        $account = $criteria->account;

        if (! in_array($type, $source->groups()[$criteria->group]['types'] ?? [])) {
            return null;
        }

        if ($source === ComparacionDocumentoOrigenSource::IncomeSettlement && ($type == 26 || $type == 28) && $this->isReversed($type, $number, $criteria)) {
            return null;
        }

        $crossed = null;
        $hover = ['', ''];
        switch ($source) {
            case ComparacionDocumentoOrigenSource::IncomeSettlement:
                if ($type == 28) {
                    $crossed = $this->crossed($this->db->table('tesorecaudotransferencia')->select('id_recaudo')->where('idcomp', $number)->where('estado', 'S'), '14', $account);
                    $hover = ['14_', '14_'];
                } elseif ($type == 26) {
                    $crossed = $this->crossed($this->db->table('tesosinreciboscaja')->select('id_recibos')->where('id_recaudo', $number)->where('estado', 'S'), '25', $account);
                    $hover = ['25_', '25_'];
                }
                break;
            case ComparacionDocumentoOrigenSource::IncomeSettlementReceipt:
                $receiptKind = [3 => '2', 1 => '1', 2 => '3'][$type] ?? null;
                if ($receiptKind !== null) {
                    $crossed = $this->crossed($this->db->table('tesoreciboscaja')->select('id_recibos')->where('id_recaudo', $number)->where('tipo', $receiptKind)->where('estado', 'S'), '5', $account);
                    $hover = $type == 3 ? ['14_', '5_'] : ['5_', '5_'];
                } elseif ($type == 5) {
                    $exists = $this->rows($this->db->table('tesoreciboscaja')->select('id_recibos')->where('id_recibos', $number)->where('tipo', $criteria->group)->where('estado', 'S')->limit(1)) !== [];
                    if (! $exists) {
                        return null;
                    }
                }
                break;
            case ComparacionDocumentoOrigenSource::PayableDisbursement:
                if ($type == 11) {
                    $crossed = $this->crossed($this->activeDisbursements('id_egreso', 'id_orden', $number), '6', $account);
                    $hover = ['6_', '6_'];
                }
                break;
            case ComparacionDocumentoOrigenSource::DisbursementPayable:
                if ($type == 6) {
                    $crossed = $this->crossed($this->activeDisbursements('id_orden', 'id_egreso', $number), '11', $account, creditMinusDebit: true);
                    $hover = ['11_', '11_'];
                }
                break;
            default:
                break;
        }

        if ($crossed === null) {
            return $this->entry($source, $position, $movement, $movement['detail'], null, null, null);
        }

        $difference = $source === ComparacionDocumentoOrigenSource::DisbursementPayable
            ? $movement['debit'] - $movement['credit'] - $crossed['amount']
            : $movement['credit'] - $movement['debit'] - $crossed['amount'];

        return $this->entry($source, $position, $movement, $movement['detail'], $crossed, $difference, null, $hover[0].$crossed['label'], $hover[1].$crossed['label']);
    }

    /**
     * Whether the reversal voucher (20 followed by the type: 2026, 2028) of
     * the settlement exists on the period, whatever its status.
     *
     * @param  int  $type  26 or 28
     */
    private function isReversed(int $type, string $number, ComparacionDocumentoOrigenCriteria $criteria): bool
    {
        return $this->rows(
            $this->db->table('comprobante_cab')
                ->selectRaw('1')
                ->where('tipo_comp', "20{$type}")
                ->where('numerotipo', $number)
                ->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo]),
        ) !== [];
    }

    /**
     * The first disbursement of a payment order (or the order of a
     * disbursement) that is active and has no active reversal, selecting the
     * column of the other document.
     *
     * @param  string  $column  the column read
     * @param  string  $key  the column of the document the number belongs to
     */
    private function activeDisbursements(string $column, string $key, string $number): Builder
    {
        return $this->db->table('tesoegresos as e')
            ->select("e.{$column}")
            ->where("e.{$key}", $number)
            ->where('e.estado', 'S')
            ->where('e.tipo_mov', '201')
            ->whereNotExists(function (Builder $reversal): void {
                $reversal->selectRaw('1')
                    ->from('tesoegresos as a')
                    ->whereColumn('a.id_egreso', 'e.id_egreso')
                    ->where('a.tipo_mov', '401')
                    ->where('a.estado', 'S');
            })
            ->limit(1);
    }

    /**
     * The numbers of the vouchers of a type found through a source document,
     * joined by " - ", and their debit minus credit on the account (credit
     * minus debit with $creditMinusDebit). The legacy pages joined whatever
     * the voucher query returned, so a document with no voucher leaves its
     * number blank (and a dash after it when others follow).
     *
     * @param  Builder  $documents  the query that finds the document ids
     * @return array{label: string, amount: float}
     */
    private function crossed(Builder $documents, string $voucherType, string $account, bool $creditMinusDebit = false): array
    {
        $label = '';
        $amount = 0.0;
        foreach ($this->rows($documents) as $document) {
            $sums = $this->rows($this->crossedSums($voucherType, (string) reset($document), $account))[0] ?? [];
            $amount += $creditMinusDebit
                ? (float) ($sums['credit'] ?? 0) - (float) ($sums['debit'] ?? 0)
                : (float) ($sums['debit'] ?? 0) - (float) ($sums['credit'] ?? 0);
            $number = isset($sums['numerotipo']) ? (string) $sums['numerotipo'] : null;
            $label = $label == '' ? (string) $number : $label.' - '.$number;
        }

        return ['label' => $label, 'amount' => $amount];
    }

    /**
     * The row of a movement of the payroll - egresos screens: every movement
     * is listed; a payroll settlement (type 4) is compared with the payroll
     * disbursements (type 17) paid against it, and a movement of any other
     * type but 17 is marked.
     *
     * @param  array<string, mixed>  $movement
     */
    private function payrollEntry(ComparacionDocumentoOrigenSource $source, ComparacionDocumentoOrigenCriteria $criteria, int $position, array $movement): ComparacionDocumentoOrigenEntry
    {
        $detail = $movement['detail'];
        $isCurrent = $source === ComparacionDocumentoOrigenSource::PayrollDisbursement;
        $cadastral = $movement['cadastral'];
        if ($isCurrent && $cadastral !== null && $cadastral !== '' && $cadastral !== '0') {
            $detail .= ' - '.$this->names->thirdParty($cadastral);
        }

        if ($movement['type'] != 4) {
            return $this->entry($source, $position, $movement, $detail, null, null, ComparacionDocumentoOrigenStatus::forPayrollType($movement['type']));
        }

        $documentId = $movement['number'];
        if ($isCurrent) {
            $approval = $this->rows($this->db->table('humnomina_aprobado')->select('id_solicitud', 'id_aprob', 'id_nom', 'tercero')->where('id_aprob', $movement['number'])->where('estado', 'S'))[0] ?? [];
            $documentId = (string) (($approval['id_solicitud'] ?? null) == 0 ? ($approval['id_nom'] ?? '') : ($approval['id_aprob'] ?? ''));
        }

        $documents = $this->db->table('tesoegresosnomina_det as det')
            ->distinct()
            ->select('det.id_egreso')
            ->join('tesoegresosnomina as cab', 'det.id_egreso', '=', 'cab.id_egreso')
            ->where('det.id_orden', $documentId);
        if (! $criteria->grouped) {
            if ($isCurrent && $cadastral !== null && $cadastral !== '') {
                $documents->where('det.ntercero_det', $cadastral);
            } else {
                $documents->where('det.tercero', $movement['third']);
            }
        }
        $documents->where('cab.estado', 'S');

        $label = '';
        $numbers = [];
        $amount = 0.0;
        foreach ($this->rows($documents) as $document) {
            $sums = $this->rows($this->crossedSums('17', (string) reset($document), $criteria->account, $isCurrent ? $documentId : null))[0] ?? [];
            $amount += (float) ($sums['debit'] ?? 0) - (float) ($sums['credit'] ?? 0);
            if (! empty($sums['numerotipo'])) {
                $number = (string) $sums['numerotipo'];
                $label = $label == '' ? $number : $label.' - '.$number;
                $numbers[] = '17_'.$number;
            }
        }

        $difference = $movement['credit'] - $movement['debit'] - $amount;

        return $this->entry($source, $position, $movement, $detail, ['label' => $label, 'amount' => $amount], $difference, ComparacionDocumentoOrigenStatus::Matching, toggleIds: $numbers);
    }

    /**
     * @param  array<string, mixed>  $movement
     * @param  array{label: string, amount: float}|null  $crossed
     * @param  list<string>  $toggleIds
     */
    private function entry(
        ComparacionDocumentoOrigenSource $source,
        int $position,
        array $movement,
        string $detail,
        ?array $crossed,
        ?float $difference,
        ?ComparacionDocumentoOrigenStatus $status,
        string $hoverOn = '',
        string $hoverOff = '',
        array $toggleIds = [],
    ): ComparacionDocumentoOrigenEntry {
        return new ComparacionDocumentoOrigenEntry(
            position: $position,
            date: $movement['date'],
            voucherTypeCode: (string) $movement['type'],
            voucherTypeLabel: $source->showsPosition() ? "{$position} {$movement['type']} - {$movement['typeName']}" : $movement['typeName'],
            voucherNumber: $movement['number'],
            costCenter: $movement['costCenter'],
            thirdPartyName: $movement['thirdName'],
            detail: $detail,
            debit: $movement['debit'],
            credit: $movement['credit'],
            balanceBefore: $source->hasBalances() ? $movement['balanceBefore'] : null,
            balanceAfter: $source->hasBalances() ? $movement['balanceAfter'] : null,
            isCrossed: $crossed !== null,
            crossedNumbers: $crossed['label'] ?? '',
            amount: $crossed['amount'] ?? null,
            difference: $difference,
            status: $status ?? ComparacionDocumentoOrigenStatus::Matching,
            voucherCategory: $movement['category'],
            hoverOn: $hoverOn,
            hoverOff: $hoverOff,
            toggleIds: $toggleIds,
        );
    }

    /**
     * The name and the category (what the voucher screen opens the type by)
     * of a voucher type, compared as a number as the legacy `codigo = $tipo`
     * was. A type with no row has no name and no category.
     *
     * @return array{name: string, category: string}
     */
    private function voucherType(int $type): array
    {
        if (! isset($this->voucherTypes[$type])) {
            $row = $this->rows($this->db->table('tipo_comprobante')->select('nombre', 'id_cat')->whereRaw('codigo = ? + 0', [(string) $type]))[0] ?? null;
            $this->voucherTypes[$type] = ['name' => (string) ($row['nombre'] ?? ''), 'category' => (string) ($row['id_cat'] ?? '')];
        }

        return $this->voucherTypes[$type];
    }

    /**
     * A query's rows. The legacy pages ignored a failed query (a missing
     * table or column on an older entity) and went on with no rows, and so
     * does this.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        try {
            return $query->get()->map(fn (object $row): array => (array) $row)->all();
        } catch (QueryException) {
            return [];
        }
    }

    /**
     * The debit and the credit of a crossed voucher on the account, with the
     * header active; the current payroll screen also keeps only the lines of
     * the warehouse (`bodega_ubicacion`) of the document, or of none.
     */
    private function crossedSums(string $voucherType, string $documentId, string $account, ?string $warehouse = null): Builder
    {
        return $this->db->table('comprobante_det as det')
            ->selectRaw('SUM(det.valdebito) AS debit, SUM(det.valcredito) AS credit')
            ->addSelect('det.numerotipo')
            ->join('comprobante_cab as cab', function (JoinClause $join): void {
                $join->on('det.numerotipo', '=', 'cab.numerotipo')->on('det.tipo_comp', '=', 'cab.tipo_comp');
            })
            ->where('det.tipo_comp', $voucherType)
            ->where('det.numerotipo', $documentId)
            ->where('det.cuenta', $account)
            ->where('cab.estado', '1')
            ->when($warehouse !== null, fn (Builder $query): Builder => $query->where(
                fn (Builder $location): Builder => $location->whereNull('det.bodega_ubicacion')->orWhere('det.bodega_ubicacion', '')->orWhere('det.bodega_ubicacion', $warehouse),
            ));
    }
}
