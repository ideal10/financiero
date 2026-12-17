<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;
use RuntimeException;

/**
 * Builds the Comparar liquidación ingresos, obligación - egresos, egresos -
 * obligación and nómina - egresos reports with the queries of the six legacy
 * screens (`cont-comparacion-liquidacion_ingresos.php`, `…_ingresosb.php`,
 * `…liquidacion_egreso.php`, `…egreso_liquidacion.php`,
 * `…nomina_egreso_Old.php` and `…nomina_egreso.php`): the movements of one
 * account, each voucher next to the vouchers of the document it comes from
 * or gives rise to (see ComparacionDocumentoOrigenSource and
 * docs/es/comparar-documento-origen.md).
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
    /** The voucher types the movement query never lists. */
    private const string PLAIN_TYPE_FILTER = "AND cab.tipo_comp <> '102' AND cab.tipo_comp <> '103' AND cab.tipo_comp <> '101'";

    private const string NETTED_TYPE_FILTER = 'AND cab.tipo_comp NOT IN (101, 102, 103)';

    /** Leaves out a voucher whose cancellation voucher is active (6 and 2006, 11 and 2011). */
    private const string CANCELLED_PAIRS = "AND NOT EXISTS (
        SELECT 1 FROM comprobante_cab cab2
        WHERE cab2.numerotipo = cab.numerotipo
        AND cab2.estado = '1'
        AND (
            (cab.tipo_comp = 6 AND cab2.tipo_comp = 2006)
            OR (cab.tipo_comp = 2006 AND cab2.tipo_comp = 6)
            OR (cab.tipo_comp = 11 AND cab2.tipo_comp = 2011)
            OR (cab.tipo_comp = 2011 AND cab2.tipo_comp = 11)
        )
    )";

    /** The debit and the credit of a crossed voucher on the account. */
    private const string CROSSED_SUMS = "SELECT SUM(det.valdebito) AS debit, SUM(det.valcredito) AS credit, det.numerotipo
        FROM comprobante_det det
        INNER JOIN comprobante_cab cab
        ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
        WHERE det.tipo_comp = ? AND det.numerotipo = ? AND det.cuenta = ? AND cab.estado = '1'";

    private readonly LegacyNames $names;

    /** @var array<string, array{name: string, category: string}> */
    private array $voucherTypes = [];

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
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
        foreach ($this->rows($this->movementsSql($source, $criteria), [$criteria->account, $criteria->dateFrom, $criteria->dateTo]) as $row) {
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
    private function movementsSql(ComparacionDocumentoOrigenSource $source, ComparacionDocumentoOrigenCriteria $criteria): string
    {
        $openingVouchers = (int) substr($criteria->dateFrom, 0, 4) > 2017 ? "AND cab.tipo_comp <> '7'" : '';
        $typeFilter = $source->dropsCancelledPairs() ? self::NETTED_TYPE_FILTER : self::PLAIN_TYPE_FILTER;
        $cancelledPairs = $source->dropsCancelledPairs() ? self::CANCELLED_PAIRS : '';
        $cadastralColumns = $source->usesCadastralColumns() ? ', det.bodega_ubicacion, det.cedula_catastral' : '';

        if ($criteria->grouped) {
            $grouping = 'GROUP BY cab.numerotipo, cab.tipo_comp ORDER BY cab.fecha ASC';
        } else {
            $groupKey = $source->usesCadastralColumns()
                ? "CASE WHEN det.cedula_catastral IS NOT NULL AND det.cedula_catastral != '' THEN det.cedula_catastral ELSE det.tercero END, det.id_comp"
                : 'det.tercero, det.id_comp';
            $grouping = "GROUP BY {$groupKey} HAVING COUNT(DISTINCT det.id_comp) = 1 ORDER BY cab.fecha ASC , cab.tipo_comp ASC";
        }

        return "SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, det.cuenta, det.tercero, det.centrocosto, det.detalle,
                SUM(det.valdebito) AS debit, SUM(det.valcredito) AS credit{$cadastralColumns}
            FROM comprobante_cab cab, comprobante_det det
            WHERE det.cuenta = ?
            AND cab.fecha BETWEEN ? AND ?
            AND det.tipo_comp = cab.tipo_comp
            AND det.numerotipo = cab.numerotipo
            AND cab.estado = '1'
            AND det.id_comp NOT IN ('') {$openingVouchers}
            {$typeFilter}
            AND det.centrocosto LIKE '%%'
            AND det.cuenta != ''
            {$cancelledPairs}
            {$grouping}";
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
                    $crossed = $this->crossed("SELECT id_recaudo FROM tesorecaudotransferencia WHERE idcomp = ? AND estado = 'S'", [$number], '14', $account);
                    $hover = ['14_', '14_'];
                } elseif ($type == 26) {
                    $crossed = $this->crossed("SELECT id_recibos FROM tesosinreciboscaja WHERE id_recaudo = ? AND estado = 'S'", [$number], '25', $account);
                    $hover = ['25_', '25_'];
                }
                break;
            case ComparacionDocumentoOrigenSource::IncomeSettlementReceipt:
                $receiptKind = [3 => '2', 1 => '1', 2 => '3'][$type] ?? null;
                if ($receiptKind !== null) {
                    $crossed = $this->crossed("SELECT id_recibos FROM tesoreciboscaja WHERE id_recaudo = ? AND tipo = ? AND estado = 'S'", [$number, $receiptKind], '5', $account);
                    $hover = $type == 3 ? ['14_', '5_'] : ['5_', '5_'];
                } elseif ($type == 5) {
                    $exists = $this->rows("SELECT id_recibos FROM tesoreciboscaja WHERE id_recibos = ? AND tipo = ? AND estado = 'S' LIMIT 1", [$number, $criteria->group]) !== [];
                    if (! $exists) {
                        return null;
                    }
                }
                break;
            case ComparacionDocumentoOrigenSource::PayableDisbursement:
                if ($type == 11) {
                    $crossed = $this->crossed(
                        "SELECT e.id_egreso FROM tesoegresos e
                        WHERE e.id_orden = ? AND e.estado = 'S' AND e.tipo_mov = '201'
                        AND NOT EXISTS (
                            SELECT 1 FROM tesoegresos a
                            WHERE a.id_egreso = e.id_egreso AND a.tipo_mov = '401' AND a.estado = 'S'
                        ) LIMIT 1",
                        [$number],
                        '6',
                        $account,
                    );
                    $hover = ['6_', '6_'];
                }
                break;
            case ComparacionDocumentoOrigenSource::DisbursementPayable:
                if ($type == 6) {
                    $crossed = $this->crossed(
                        "SELECT e.id_orden FROM tesoegresos e
                        WHERE e.id_egreso = ? AND e.estado = 'S' AND e.tipo_mov = '201'
                        AND NOT EXISTS (
                            SELECT 1 FROM tesoegresos a
                            WHERE a.id_egreso = e.id_egreso AND a.tipo_mov = '401' AND a.estado = 'S'
                        ) LIMIT 1",
                        [$number],
                        '11',
                        $account,
                        creditMinusDebit: true,
                    );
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
            'SELECT 1 FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ? AND fecha BETWEEN ? AND ?',
            ["20{$type}", $number, $criteria->dateFrom, $criteria->dateTo],
        ) !== [];
    }

    /**
     * The numbers of the vouchers of a type found through a source document,
     * joined by " - ", and their debit minus credit on the account (credit
     * minus debit with $creditMinusDebit). The legacy pages joined whatever
     * the voucher query returned, so a document with no voucher leaves its
     * number blank (and a dash after it when others follow).
     *
     * @param  list<string>  $parameters  of the query that finds the document ids
     * @return array{label: string, amount: float}
     */
    private function crossed(string $documentsSql, array $parameters, string $voucherType, string $account, bool $creditMinusDebit = false): array
    {
        $label = '';
        $amount = 0.0;
        foreach ($this->rows($documentsSql, $parameters) as $document) {
            $sums = $this->rows(self::CROSSED_SUMS, [$voucherType, (string) reset($document), $account])[0] ?? [];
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
            $approval = $this->rows("SELECT id_solicitud, id_aprob, id_nom, tercero FROM humnomina_aprobado WHERE id_aprob = ? AND estado = 'S'", [$movement['number']])[0] ?? [];
            $documentId = (string) (($approval['id_solicitud'] ?? null) == 0 ? ($approval['id_nom'] ?? '') : ($approval['id_aprob'] ?? ''));
        }

        $documentsSql = 'SELECT DISTINCT det.id_egreso FROM tesoegresosnomina_det det INNER JOIN tesoegresosnomina cab ON det.id_egreso = cab.id_egreso WHERE det.id_orden = ?';
        $parameters = [$documentId];
        if (! $criteria->grouped) {
            if ($isCurrent && $cadastral !== null && $cadastral !== '') {
                $documentsSql .= ' AND det.ntercero_det = ?';
                $parameters[] = $cadastral;
            } else {
                $documentsSql .= ' AND det.tercero = ?';
                $parameters[] = $movement['third'];
            }
        }
        $documentsSql .= " AND cab.estado = 'S'";

        $sumsSql = self::CROSSED_SUMS;
        if ($isCurrent) {
            $sumsSql .= " AND (det.bodega_ubicacion IS NULL OR det.bodega_ubicacion = '' OR det.bodega_ubicacion = ?)";
        }

        $label = '';
        $numbers = [];
        $amount = 0.0;
        foreach ($this->rows($documentsSql, $parameters) as $document) {
            $sumsParameters = ['17', (string) reset($document), $criteria->account];
            if ($isCurrent) {
                $sumsParameters[] = $documentId;
            }
            $sums = $this->rows($sumsSql, $sumsParameters)[0] ?? [];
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
            $row = $this->rows('SELECT nombre, id_cat FROM tipo_comprobante WHERE codigo = ? + 0', [(string) $type])[0] ?? null;
            $this->voucherTypes[$type] = ['name' => (string) ($row['nombre'] ?? ''), 'category' => (string) ($row['id_cat'] ?? '')];
        }

        return $this->voucherTypes[$type];
    }

    /**
     * A query's rows. The legacy pages ignored a failed query (a missing
     * table or column on an older entity) and went on with no rows, and so
     * does this.
     *
     * @param  list<string>  $parameters
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $parameters = []): array
    {
        try {
            return Query::select($this->entity, $sql, $parameters);
        } catch (RuntimeException) {
            return [];
        }
    }
}
