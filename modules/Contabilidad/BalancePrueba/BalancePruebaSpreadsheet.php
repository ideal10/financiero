<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the trial balance, in the interface palette (see
 * ListingSpreadsheet): the entity, the title, the period, the account range
 * and the cost center on top, then one row per account with the amounts as
 * numbers, the accounts shorter than 9 digits (the Mayor ones) in bold as
 * the legacy Excel had them, and the report's totals at the bottom. The
 * codes are written as plain numbers (NUMBER), so a lookup against another
 * sheet matches them; a code that is not all digits stays text.
 *
 *     $spreadsheet = (new BalancePruebaSpreadsheet($issuer, $report, '11/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class BalancePruebaSpreadsheet
{
    public const string FILE_NAME = 'balance de prueba.xlsx';

    private const array COLUMNS = [
        ['title' => 'Cuenta', 'width' => 16, 'type' => ListingSpreadsheet::NUMBER],
        ['title' => 'Nombre cuenta', 'width' => 48],
        ['title' => 'Saldo inicial', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Débitos', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Créditos', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo final', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /** Accounts shorter than this show in bold. */
    public const int DETAIL_DIGITS = 9;

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private BalancePruebaReport $report,
        private string $generatedAt = '',
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (BalancePruebaLine $line): array => ListingSpreadsheet::row([
            $line->accountCode,
            $line->accountName,
            $line->openingBalance,
            $line->debits,
            $line->credits,
            $line->closingBalance,
        ], strlen($line->accountCode) < self::DETAIL_DIGITS ? ListingSpreadsheet::BOLD : ''), $this->report->lines);
        $count = count($this->report->lines);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Balance de prueba',
            $this->subtitle(),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => 'TOTALES',
                'values' => [
                    2 => $this->report->totalOpeningBalance,
                    3 => $this->report->totalDebits,
                    4 => $this->report->totalCredits,
                    5 => $this->report->totalClosingBalance,
                ],
            ],
            notes: [$count === 1 ? '1 cuenta' : "{$count} cuentas"],
            logoPath: $this->logoPath,
            sheetName: 'Balance de prueba',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * The period, the account range and the cost center of the report.
     */
    public function subtitle(): string
    {
        $parts = [];
        if ($this->report->dateFrom !== '' || $this->report->dateTo !== '') {
            $parts[] = "Del {$this->report->dateFrom} al {$this->report->dateTo}";
        }
        $parts[] = 'Cuentas: '.$this->report->accountRange();
        $parts[] = 'Centro de costo: '.($this->report->costCenter !== '' ? $this->report->costCenter : 'Todos');

        return implode('   ·   ', $parts);
    }
}
