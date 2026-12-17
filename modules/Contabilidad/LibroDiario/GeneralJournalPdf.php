<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the Libro diario on the shared listing layout (see
 * ListingPdf): the month, the year and the order in the header, a band per
 * date, voucher type or account over its lines (voucher, account, cost
 * center, third party, detail, debits and credits), the running totals
 * between the dates in the date order, and the month's totals. It replaces
 * the legacy pdflibrodiario.php, which printed the rows the screen posted.
 *
 *     $pdf = (new GeneralJournalPdf($issuer, $result, $criteria, 'MARZO', 'Fecha', Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output(GeneralJournalPdf::FILE_NAME, 'I');
 */
final readonly class GeneralJournalPdf
{
    public const string FILE_NAME = 'libro_diario.pdf';

    public function __construct(
        private Issuer $issuer,
        private GeneralJournalResult $journal,
        private GeneralJournalCriteria $criteria,
        private string $monthName,
        private string $orderName,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $date = fn (string $value): string => $value === '' ? '' : implode('/', array_reverse(explode('-', $value)));
        $money = fn (float $value): string => number_format($value, 2);

        $rows = [];
        foreach ($this->journal->entries as $index => $entry) {
            if (GeneralJournalSpreadsheet::showsRunningTotal($this->criteria, $index, $entry)) {
                $rows[] = ['cells' => ['', '', '', '', '', 'Acumulado', $money($entry->debitsBefore), $money($entry->creditsBefore)], 'kind' => 'subtotal'];
            }
            if ($entry->startsGroup) {
                $rows[] = ['cells' => [GeneralJournalSpreadsheet::bandLabel($this->criteria, $entry)], 'kind' => 'group'];
            }
            $rows[] = [
                $date($entry->date),
                trim($entry->voucherTypeName.' '.$entry->voucherNumber),
                trim($entry->account.' '.$entry->accountName),
                $entry->costCenter,
                trim($entry->thirdParty.' '.$entry->thirdPartyName),
                $entry->detail,
                $money($entry->debit),
                $money($entry->credit),
            ];
        }

        return new ListingPdf(
            $this->issuer,
            'Libro diario',
            [
                'Periodo' => $this->monthName !== '' ? $this->monthName : (string) $this->criteria->month,
                'Vigencia' => (string) $this->criteria->year,
                'Ordenado por' => trim(($this->orderName !== '' ? $this->orderName : (string) $this->criteria->order->value).($this->criteria->summarized ? ' (resumido)' : '')),
            ],
            [
                ['label' => 'Fecha', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Comprobante', 'width' => 32.0],
                ['label' => 'Cuenta', 'width' => 52.0],
                ['label' => 'CC', 'width' => 8.0, 'align' => 'C'],
                ['label' => 'Tercero', 'width' => 44.0],
                ['label' => 'Detalle'],
                ['label' => 'Débitos', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Créditos', 'width' => 24.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'TOTAL', 'values' => [$money($this->journal->totalDebits), $money($this->journal->totalCredits)]],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
