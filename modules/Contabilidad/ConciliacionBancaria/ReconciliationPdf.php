<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Pdf\Signatory;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * The PDF of the Conciliación bancaria screen, with what the legacy
 * ConciliacionExportController::exportPdf() printed: the period, the account
 * and the balances as the screen shows them; the not reconciled vouchers, or
 * the reconciled ones when the "Exportar conciliados" switch is on; every
 * note of the account; and the first two signers set up for it.
 *
 *     $pdf = new ReconciliationPdf($issuer, $export, $notes, $signatories, '11/12/2026', 'Ana Pérez', Branding::logoPath(), 'ana', '10.0.0.1');
 *     $pdf->render()->Output('conciliacion_bancaria.pdf', 'I');
 */
final class ReconciliationPdf extends DocumentPdf
{
    /** The signers the legacy PDF printed. */
    private const int SIGNERS = 2;

    private const float LABEL_WIDTH = 32.0;

    /**
     * @param  list<array{date: string, type: string, voucher_name: string, voucher_number: string, note: string, debit: float, credit: float}>  $notes
     * @param  list<Signatory>  $signatories
     * @param  string  $printedOn  d/m/Y
     * @param  string  $madeBy  the name of the user who printed it
     */
    public function __construct(
        Issuer $issuer,
        private readonly ReconciliationExport $export,
        private readonly array $notes,
        private readonly array $signatories,
        private readonly string $printedOn,
        private readonly string $madeBy = '',
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Conciliación bancaria');
        $this->SetSubject('Contabilidad');
    }

    public function render(): self
    {
        $export = $this->export;
        $this->AddPage();

        $width = $this->contentWidth();
        $this->fieldRow([['label' => 'Fecha', 'value' => $export->periodLabel(), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH]]);
        $this->fieldRow([['label' => 'Cuenta', 'value' => $export->account.'-'.$export->accountName, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH]]);
        $this->amountRow(['Saldo extracto bancario' => $this->money($export->statementBalance), 'Saldo I libros' => $this->money($export->openingBalance), 'Saldo F libros' => $this->money($export->closingBalance)]);
        $this->amountRow(['Débito no conciliados' => $this->money($export->pendingDebit), 'Crédito no conciliados' => $this->money($export->pendingCredit)]);
        $this->amountRow(['Débito conciliados' => $this->money($export->reconciledDebit), 'Crédito conciliados' => $this->money($export->reconciledCredit)]);
        $this->amountRow(['Saldo extracto calculado' => $this->money($export->calculatedStatementBalance), 'Diferencia' => $this->money($export->difference), 'Estado' => $export->statusLabel()]);
        $this->Ln(3);

        $pending = $export->pendingSection();
        if ($pending !== []) {
            $this->entriesTable('No conciliados', $pending);
        }
        $reconciled = $export->reconciledSection();
        if ($reconciled !== []) {
            $this->entriesTable('Conciliados', $reconciled);
        }

        $signatories = array_slice($this->signatories, 0, self::SIGNERS);
        if ($this->notes !== []) {
            $this->sectionTitle('Observaciones');
            $this->table(
                [
                    ['label' => 'No', 'width' => 10.0, 'align' => 'C'],
                    ['label' => 'Fecha', 'width' => 18.0, 'align' => 'C'],
                    ['label' => 'Nombre comp', 'width' => 32.0, 'align' => 'L'],
                    ['label' => 'Número', 'width' => 16.0, 'align' => 'C'],
                    ['label' => 'Descripción', 'width' => $width - 124.0, 'align' => 'L'],
                    ['label' => 'Débito', 'width' => 24.0, 'align' => 'R'],
                    ['label' => 'Crédito', 'width' => 24.0, 'align' => 'R'],
                ],
                array_map(fn (int $index, array $note): array => [
                    (string) ($index + 1),
                    $note['date'],
                    $note['type'] === 'G' ? 'Observación General' : $note['voucher_name'],
                    $note['voucher_number'],
                    $note['note'],
                    $this->money($note['debit']),
                    $this->money($note['credit']),
                ], array_keys($this->notes), $this->notes),
                null,
                6.5,
                $signatories !== [] ? $this->signaturesHeight(count($signatories)) : 0.0,
            );
        }

        if ($signatories !== []) {
            $this->signatures($signatories);
        }

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Conciliación bancaria';
    }

    protected function headerFields(): array
    {
        return [
            'Desde' => ReconciliationExport::displayDate($this->export->dateFrom),
            'Hasta' => ReconciliationExport::displayDate($this->export->dateTo),
            'Fecha' => $this->printedOn,
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->madeBy !== '' ? ['Hecho por: '.$this->madeBy] : []), ...parent::footerPeople()];
    }

    /**
     * A row of labelled amounts sharing the content width.
     *
     * @param  array<string, string>  $amounts  label => value
     */
    private function amountRow(array $amounts): void
    {
        $pairWidth = $this->contentWidth() / count($amounts);
        $this->fieldRow(array_map(fn (string $label, string $value): array => [
            'label' => $label,
            'value' => $value,
            'labelWidth' => self::LABEL_WIDTH,
            'valueWidth' => $pairWidth - self::LABEL_WIDTH,
            'align' => 'R',
        ], array_keys($amounts), $amounts));
    }

    /**
     * @param  list<ReconciliationEntry>  $entries
     */
    private function entriesTable(string $title, array $entries): void
    {
        $this->sectionTitle($title);
        $this->table(
            [
                ['label' => 'Id', 'width' => 12.0, 'align' => 'C'],
                ['label' => 'Fecha', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Nombre comp', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Nro', 'width' => 11.0, 'align' => 'C'],
                ['label' => 'C.C', 'width' => 10.0, 'align' => 'C'],
                ['label' => 'Tercero', 'width' => 26.0, 'align' => 'L'],
                ['label' => 'Detalle', 'width' => $this->contentWidth() - 164.0, 'align' => 'L'],
                ['label' => 'Fecha conciliación', 'width' => 21.0, 'align' => 'C'],
                ['label' => 'Débito', 'width' => 22.0, 'align' => 'R'],
                ['label' => 'Crédito', 'width' => 22.0, 'align' => 'R'],
            ],
            array_map(fn (ReconciliationEntry $entry): array => [
                $entry->lineId,
                ReconciliationEntry::displayDate($entry->date),
                $entry->voucherTypeName,
                $entry->voucherNumber,
                $entry->costCenter,
                $entry->thirdPartyName,
                $entry->concept,
                $entry->reconciliationDate,
                $this->money($entry->debit),
                $this->money($entry->credit),
            ], $entries),
            [
                'label' => 'Total',
                'values' => [
                    $this->money(array_sum(array_map(fn (ReconciliationEntry $entry): float => $entry->debit, $entries))),
                    $this->money(array_sum(array_map(fn (ReconciliationEntry $entry): float => $entry->credit, $entries))),
                ],
            ],
            6.5,
        );
    }
}
