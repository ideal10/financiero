<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Libro mayor y balances, in the interface palette (see
 * ListingSpreadsheet): the entity, the title and the filters on top, one
 * row per account with the amounts as numbers (the parents of the report's
 * level in bold, as on the screen) and the totals at the bottom. The legacy
 * button opened cont-balancepruebaexcel.php with nothing posted, which gave
 * an empty trial balance.
 *
 *     $spreadsheet = (new GeneralLedgerSpreadsheet($issuer, $result, $criteria, 'MARZO', '', '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class GeneralLedgerSpreadsheet
{
    public const string FILE_NAME = 'libro_mayor_y_balances.xlsx';

    private const array COLUMNS = [
        ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::NUMBER],
        ['title' => 'Nombre cuenta', 'width' => 44],
        ['title' => 'Saldo anterior débito', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo anterior crédito', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Débitos', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Créditos', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo final débito', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo final crédito', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $monthName  the month as the `meses` table names it
     * @param  string  $costCenterName  the chosen cost center, blank for all
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private GeneralLedgerResult $ledger,
        private GeneralLedgerCriteria $criteria,
        private string $monthName,
        private string $costCenterName,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The cost center the report covers, e.g. "01 - Administración", or
     * "Todos (consolidado)".
     */
    public static function costCenterLabel(GeneralLedgerCriteria $criteria, string $costCenterName): string
    {
        if ($criteria->consolidated) {
            return 'Todos (consolidado)';
        }
        if ($criteria->costCenter === '') {
            return 'Todos';
        }

        return $costCenterName !== '' ? "{$criteria->costCenter} - {$costCenterName}" : $criteria->costCenter;
    }

    /**
     * The options on: "Consolidado, con cierre", or "Ninguna".
     */
    public static function optionsLabel(GeneralLedgerCriteria $criteria): string
    {
        $options = array_keys(array_filter(['Consolidado' => $criteria->consolidated, 'Con cierre' => $criteria->includeClosing]));

        return $options === [] ? 'Ninguna' : implode(', ', $options);
    }

    /**
     * The filters as the Excel prints them, e.g. "Periodo: MARZO 2026   ·
     * Nivel: 5   ·   Centro de costo: Todos   ·   Opciones: Ninguna".
     */
    public function subtitle(): string
    {
        return implode('   ·   ', [
            'Periodo: '.trim(($this->monthName !== '' ? $this->monthName : (string) $this->criteria->month).' '.$this->criteria->year),
            'Nivel: '.$this->criteria->level,
            'Centro de costo: '.self::costCenterLabel($this->criteria, $this->costCenterName),
            'Opciones: '.self::optionsLabel($this->criteria),
        ]);
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (GeneralLedgerLine $line): array => ListingSpreadsheet::row([
            $line->accountCode,
            $line->accountName,
            $line->openingDebits,
            $line->openingCredits,
            $line->debits,
            $line->credits,
            $line->closingDebit,
            $line->closingCredit,
        ], $line->isReportLevel ? '' : ListingSpreadsheet::BOLD), $this->ledger->lines);
        $count = count($this->ledger->lines);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Libro mayor y balances',
            $this->subtitle(),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => 'TOTALES',
                'values' => array_combine(range(2, 7), array_values($this->ledger->totals)),
            ],
            notes: [$count === 1 ? '1 cuenta' : "{$count} cuentas"],
            logoPath: $this->logoPath,
            sheetName: 'Libro mayor',
            subject: 'Contabilidad',
        ))->build();
    }
}
