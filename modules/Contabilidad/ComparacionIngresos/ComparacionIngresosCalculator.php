<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionIngresos;

use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use App\Query;
use mysqli;
use RuntimeException;

/**
 * Builds the Comparar ingresos internos, recaudo por clasificar, recaudo por
 * transferencias, otros recaudos, retenciones ICA, liquidación ingresos
 * internos and liquidación recaudo transferencia - contabilidad reports with
 * the queries of the legacy screens
 * (`cont-comparacion-ingresosInternos-contabilidad.php` and its siblings):
 * each income document of the period next to the bank value of its accounting
 * voucher, found by voucher type (see ComparacionIngresosSource) and document
 * number. One query per document reads the detail total, another the voucher
 * concept and another the voucher sums.
 *
 * Whatever the source: the documents are the active ones (`estado = 'S'`; the
 * other collections and the two liquidations, every one but `N`) dated between
 * both days, from the first id to the last; the income is the sum of the
 * active detail lines, zero when it has none; the bank value is the debit
 * minus the credit of the voucher's lines of accounts starting with 11 (the
 * other collections and the two liquidations: the lines with a debit); and the
 * difference is the income minus the bank value. The concept is the voucher's,
 * except in the collections to classify and by transfer, which carry their
 * own. The status and the rounding of what the screen prints depend on the
 * source (see ComparacionIngresosStatus and
 * ComparacionIngresosSource::shownDecimals()).
 *
 * The legacy quirks are kept (see docs/es/comparar-ingresos-contabilidad.md);
 * each has its own test.
 */
final class ComparacionIngresosCalculator
{
    /** The prefix of the accounts the voucher lines are read from. */
    private const string BANK_ACCOUNTS_CONDITION = 'LEFT(cuenta, 2) = \'11\'';

    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * @return list<ComparacionIngresosEntry>
     */
    public function calculate(ComparacionIngresosSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        $voucherCategory = $this->voucherCategory($source);

        return array_map(
            fn (array $document): ComparacionIngresosEntry => $this->entry($source, $voucherCategory, $document),
            $this->documents($source, $criteria),
        );
    }

    /**
     * The documents of the period. Not every entity has every column (an old
     * collection by transfer has no `mediopago`): the legacy pages ignored the
     * failed query and listed nothing, and so does this.
     *
     * @return list<array<string, mixed>> id, date and, per source, concept and mediopago
     */
    private function documents(ComparacionIngresosSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        try {
            return $this->documentsQuery($source, $criteria);
        } catch (RuntimeException) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documentsQuery(ComparacionIngresosSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        $period = [$criteria->dateFrom, $criteria->dateTo];

        return match ($source) {
            ComparacionIngresosSource::InternalIncome => Query::select($this->entity, "SELECT id_recibos AS id, fecha FROM tesosinreciboscaja WHERE estado = 'S' AND fecha BETWEEN ? AND ? ORDER BY id_recibos ASC", $period),
            ComparacionIngresosSource::UnclassifiedCollection => Query::select($this->entity, "SELECT id_recaudo AS id, fecha, concepto FROM tesosinidentificar WHERE estado = 'S' AND fecha BETWEEN ? AND ? ORDER BY id_recaudo ASC", $period),
            ComparacionIngresosSource::TransferCollection => Query::select($this->entity, "SELECT id_recaudo AS id, fecha, concepto, mediopago FROM tesorecaudotransferencia WHERE estado = 'S' AND fecha BETWEEN ? AND ? ORDER BY id_recaudo ASC", $period),
            ComparacionIngresosSource::OtherCollection => Query::select($this->entity, "SELECT id_recaudo AS id, fecha FROM tesorecaudos WHERE estado != 'N' AND fecha BETWEEN ? AND ? ORDER BY id_recaudo ASC", $period),
            ComparacionIngresosSource::IcaWithholding => Query::select($this->entity, "SELECT id, fecha FROM tesoindustriaretenciones_cab WHERE estado = 'S' AND fecha BETWEEN ? AND ? ORDER BY id ASC", $period),
            ComparacionIngresosSource::InternalIncomeLiquidation => Query::select($this->entity, "SELECT id_recaudo AS id, fecha FROM tesosinrecaudos WHERE estado != 'N' AND fecha BETWEEN ? AND ? ORDER BY id_recaudo ASC", $period),
            ComparacionIngresosSource::TransferCollectionLiquidation => Query::select($this->entity, "SELECT id_recaudo AS id, fecha FROM tesorecaudotransferencialiquidar WHERE estado != 'N' AND fecha BETWEEN ? AND ? ORDER BY id_recaudo ASC", $period),
        };
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function entry(ComparacionIngresosSource $source, string $voucherCategory, array $document): ComparacionIngresosEntry
    {
        $documentId = (string) $document['id'];

        $concept = $this->hasOwnConcept($source) ? (string) ($document['concepto'] ?? '') : $this->voucherConcept($source, $documentId);
        $income = $this->income($source, $documentId);
        [$debit, $credit] = $this->voucherSums($source, $documentId);

        $voucherAmount = $debit - $credit;
        $difference = $income - $voucherAmount;
        $paymentMethod = $source->hasPaymentMethod() ? ($document['mediopago'] == 1 ? 'CSF' : 'SSF') : null;
        $decimals = $source->shownDecimals();

        return new ComparacionIngresosEntry(
            documentId: $documentId,
            date: (string) $document['fecha'],
            paymentMethod: $paymentMethod,
            concept: $concept,
            incomeAmount: round($income, $decimals),
            voucherAmount: $voucherAmount,
            difference: round($difference, $decimals),
            status: ComparacionIngresosStatus::resolve($source, $difference, $paymentMethod, $concept),
            voucherType: $source->voucherType(),
            voucherCategory: $voucherCategory,
        );
    }

    /**
     * Whether the voucher's bank value counts the lines with a debit instead
     * of the lines of accounts starting with 11.
     */
    private function countsOnlyDebitLines(ComparacionIngresosSource $source): bool
    {
        return $source === ComparacionIngresosSource::OtherCollection
            || $source === ComparacionIngresosSource::InternalIncomeLiquidation
            || $source === ComparacionIngresosSource::TransferCollectionLiquidation;
    }

    private function hasOwnConcept(ComparacionIngresosSource $source): bool
    {
        return $source === ComparacionIngresosSource::UnclassifiedCollection || $source === ComparacionIngresosSource::TransferCollection;
    }

    /**
     * The category the voucher screen opens the vouchers of the type by; blank
     * when the type is not catalogued, as the legacy double click then did
     * nothing.
     */
    private function voucherCategory(ComparacionIngresosSource $source): string
    {
        $type = Query::select($this->entity, 'SELECT id_cat FROM tipo_comprobante WHERE codigo = ?', [$source->voucherType()])[0] ?? null;

        return (string) ($type['id_cat'] ?? '');
    }

    /**
     * The concept of the first header of the voucher, blank when it has none.
     */
    private function voucherConcept(ComparacionIngresosSource $source, string $documentId): string
    {
        $header = Query::select($this->entity, 'SELECT concepto FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ?', [$source->voucherType(), $documentId])[0] ?? null;

        return (string) ($header['concepto'] ?? '');
    }

    /**
     * The sum of the document's active detail lines; zero when it has none.
     */
    private function income(ComparacionIngresosSource $source, string $documentId): float
    {
        $table = match ($source) {
            ComparacionIngresosSource::InternalIncome => 'tesosinreciboscaja_det WHERE id_recibos',
            ComparacionIngresosSource::UnclassifiedCollection => 'tesosinidentificar_det WHERE id_recaudo',
            ComparacionIngresosSource::TransferCollection => 'tesorecaudotransferencia_det WHERE id_recaudo',
            ComparacionIngresosSource::OtherCollection => 'tesorecaudos_det WHERE id_recaudo',
            ComparacionIngresosSource::IcaWithholding => 'tesoindustriaretenciones_det WHERE id_cab',
            ComparacionIngresosSource::InternalIncomeLiquidation => 'tesosinrecaudos_det WHERE id_recaudo',
            ComparacionIngresosSource::TransferCollectionLiquidation => 'tesorecaudotransferencialiquidar_det WHERE id_recaudo',
        };

        $detail = Query::select($this->entity, "SELECT SUM(valor) AS total FROM {$table} = ? AND estado = 'S'", [$documentId])[0] ?? [];

        return (float) ($detail['total'] ?? 0);
    }

    /**
     * The debit and the credit of the voucher's lines that count as bank; a
     * blank sum is zero.
     *
     * @return array{0: float, 1: float}
     */
    private function voucherSums(ComparacionIngresosSource $source, string $documentId): array
    {
        $condition = $this->countsOnlyDebitLines($source) ? 'valdebito > 0' : self::BANK_ACCOUNTS_CONDITION;

        $sums = Query::select(
            $this->entity,
            "SELECT SUM(valdebito) AS debit, SUM(valcredito) AS credit FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND {$condition}",
            [$source->voucherType(), $documentId],
        )[0] ?? [];

        return [(float) ($sums['debit'] ?? 0), (float) ($sums['credit'] ?? 0)];
    }
}
