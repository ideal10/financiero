<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the source document screens, in the interface palette (see
 * ListingSpreadsheet): one row per movement with the screen's columns (and
 * its status, on the payroll screens), the filters under the title and the
 * totals of the debit, the credit, the crossed value and the difference.
 *
 *     (new ComparacionDocumentoOrigenSpreadsheet($issuer, ComparacionDocumentoOrigenSource::PayableDisbursement, $criteria, '1110', $entries, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class ComparacionDocumentoOrigenSpreadsheet
{
    /**
     * @param  string  $accountName  the account's name, blank when it has none
     * @param  list<ComparacionDocumentoOrigenEntry>  $entries
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ComparacionDocumentoOrigenSource $source,
        private ComparacionDocumentoOrigenCriteria $criteria,
        private string $accountName,
        private array $entries,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $hasBalances = $this->source->hasBalances();
        $hasStatus = $this->source->statuses() !== [];

        $rows = array_map(fn (ComparacionDocumentoOrigenEntry $entry): array => ListingSpreadsheet::row([
            $entry->date,
            $entry->voucherTypeLabel,
            $entry->voucherNumber,
            $entry->costCenter,
            $entry->thirdPartyName,
            $entry->detail,
            ...($hasBalances ? [$entry->balanceBefore] : []),
            $entry->debit,
            $entry->credit,
            ...($hasBalances ? [$entry->balanceAfter] : []),
            $entry->isCrossed ? $entry->crossedNumbers : '-',
            $entry->isCrossed ? $entry->amount : '-',
            $entry->isCrossed ? $entry->difference : '-',
            ...($hasStatus ? [$entry->status->label()] : []),
        ]), $this->entries);

        $firstTotal = $hasBalances ? 7 : 6;
        $crossedTotal = $hasBalances ? 10 : 8;

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->source->title(),
            $this->filters(),
            $this->columns($hasBalances, $hasStatus),
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                $firstTotal => array_sum(array_map(fn (ComparacionDocumentoOrigenEntry $entry): float => $entry->debit, $this->entries)),
                $firstTotal + 1 => array_sum(array_map(fn (ComparacionDocumentoOrigenEntry $entry): float => $entry->credit, $this->entries)),
                $crossedTotal + 1 => array_sum(array_map(fn (ComparacionDocumentoOrigenEntry $entry): float => (float) $entry->amount, $this->entries)),
                $crossedTotal + 2 => array_sum(array_map(fn (ComparacionDocumentoOrigenEntry $entry): float => (float) $entry->difference, $this->entries)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Comparación',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * Sends the Excel as a download and ends the request.
     */
    public function download(): never
    {
        $spreadsheet = $this->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$this->source->fileName().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }

    /**
     * The filters under the title: the period, the account, whether it is
     * grouped and the Tipo group.
     */
    private function filters(): string
    {
        $account = trim($this->criteria->account.' '.$this->accountName);
        $parts = [
            'Del '.ComparacionDocumentoOrigenEntry::displayDate($this->criteria->dateFrom).' al '.ComparacionDocumentoOrigenEntry::displayDate($this->criteria->dateTo),
            'Cuenta: '.($account === '' ? '-' : $account),
            'Agrupado: '.($this->criteria->grouped ? 'SI' : 'NO'),
        ];
        $group = $this->source->groups()[$this->criteria->group]['label'] ?? null;
        if ($group !== null) {
            $parts[] = 'Tipo: '.$group;
        }

        return implode('   ·   ', $parts);
    }

    /**
     * @return list<array{title: string, width: int, type?: string}>
     */
    private function columns(bool $hasBalances, bool $hasStatus): array
    {
        return [
            ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Tipo comp', 'width' => 30],
            ['title' => 'No comp', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'CC', 'width' => 6, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 30],
            ['title' => 'Detalle', 'width' => 40],
            ...($hasBalances ? [['title' => 'Saldo anterior', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT]] : []),
            ['title' => 'Débito', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Crédito', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ...($hasBalances ? [['title' => 'Saldo final', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT]] : []),
            ['title' => $this->source->crossedLabel(), 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Diferencia', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ...($hasStatus ? [['title' => 'Estado', 'width' => 16]] : []),
        ];
    }
}
