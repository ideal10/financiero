<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionIngresos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;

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
 * The legacy quirks are kept (see docs/es/contabilidad/comparar-ingresos-contabilidad.md);
 * each has its own test.
 */
final class ComparacionIngresosCalculator
{
    /** The prefix of the accounts the voucher lines are read from. */
    private const string BANK_ACCOUNTS_CONDITION = 'LEFT(cuenta, 2) = \'11\'';

    public function __construct(private readonly Connection $db)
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
        } catch (QueryException) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documentsQuery(ComparacionIngresosSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        [$table, $columns, $statusOperator, $key] = match ($source) {
            ComparacionIngresosSource::InternalIncome => ['tesosinreciboscaja', ['id_recibos as id', 'fecha'], '=', 'id_recibos'],
            ComparacionIngresosSource::UnclassifiedCollection => ['tesosinidentificar', ['id_recaudo as id', 'fecha', 'concepto'], '=', 'id_recaudo'],
            ComparacionIngresosSource::TransferCollection => ['tesorecaudotransferencia', ['id_recaudo as id', 'fecha', 'concepto', 'mediopago'], '=', 'id_recaudo'],
            ComparacionIngresosSource::OtherCollection => ['tesorecaudos', ['id_recaudo as id', 'fecha'], '!=', 'id_recaudo'],
            ComparacionIngresosSource::IcaWithholding => ['tesoindustriaretenciones_cab', ['id', 'fecha'], '=', 'id'],
            ComparacionIngresosSource::InternalIncomeLiquidation => ['tesosinrecaudos', ['id_recaudo as id', 'fecha'], '!=', 'id_recaudo'],
            ComparacionIngresosSource::TransferCollectionLiquidation => ['tesorecaudotransferencialiquidar', ['id_recaudo as id', 'fecha'], '!=', 'id_recaudo'],
        };

        return $this->db->table($table)
            ->select($columns)
            ->where('estado', $statusOperator, $statusOperator === '=' ? 'S' : 'N')
            ->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo])
            ->orderBy($key)
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();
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
        $type = $this->db->table('tipo_comprobante')->select('id_cat')->where('codigo', $source->voucherType())->get()->first();

        return (string) ($type->id_cat ?? '');
    }

    /**
     * The concept of the first header of the voucher, blank when it has none.
     */
    private function voucherConcept(ComparacionIngresosSource $source, string $documentId): string
    {
        $header = $this->db->table('comprobante_cab')
            ->select('concepto')
            ->where('tipo_comp', $source->voucherType())
            ->where('numerotipo', $documentId)
            ->get()
            ->first();

        return (string) ($header->concepto ?? '');
    }

    /**
     * The sum of the document's active detail lines; zero when it has none.
     */
    private function income(ComparacionIngresosSource $source, string $documentId): float
    {
        [$table, $key] = match ($source) {
            ComparacionIngresosSource::InternalIncome => ['tesosinreciboscaja_det', 'id_recibos'],
            ComparacionIngresosSource::UnclassifiedCollection => ['tesosinidentificar_det', 'id_recaudo'],
            ComparacionIngresosSource::TransferCollection => ['tesorecaudotransferencia_det', 'id_recaudo'],
            ComparacionIngresosSource::OtherCollection => ['tesorecaudos_det', 'id_recaudo'],
            ComparacionIngresosSource::IcaWithholding => ['tesoindustriaretenciones_det', 'id_cab'],
            ComparacionIngresosSource::InternalIncomeLiquidation => ['tesosinrecaudos_det', 'id_recaudo'],
            ComparacionIngresosSource::TransferCollectionLiquidation => ['tesorecaudotransferencialiquidar_det', 'id_recaudo'],
        };

        $detail = $this->db->table($table)
            ->selectRaw('SUM(valor) AS total')
            ->where($key, $documentId)
            ->where('estado', 'S')
            ->get()
            ->first();

        return (float) ($detail->total ?? 0);
    }

    /**
     * The debit and the credit of the voucher's lines that count as bank; a
     * blank sum is zero.
     *
     * @return array{0: float, 1: float}
     */
    private function voucherSums(ComparacionIngresosSource $source, string $documentId): array
    {
        $sums = $this->db->table('comprobante_det')
            ->selectRaw('SUM(valdebito) AS debit, SUM(valcredito) AS credit')
            ->where('tipo_comp', $source->voucherType())
            ->where('numerotipo', $documentId)
            ->when(
                $this->countsOnlyDebitLines($source),
                fn (Builder $query): Builder => $query->where('valdebito', '>', 0),
                fn (Builder $query): Builder => $query->whereRaw(self::BANK_ACCOUNTS_CONDITION),
            )
            ->get()
            ->first();

        return [(float) ($sums->debit ?? 0), (float) ($sums->credit ?? 0)];
    }
}
