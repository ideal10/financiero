<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the Libro mayor y balances on the shared listing layout (see
 * ListingPdf): the month, the year and the level in the header, the cost
 * center and the options over the table, one row per account (the parents
 * in bold) and the totals of the accounts at the report's level. It
 * replaces the legacy pdfmayorybalance.php, which printed the rows the
 * screen posted.
 *
 *     $pdf = (new GeneralLedgerPdf($issuer, $result, $criteria, 'MARZO', '01 - Principal', Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output(GeneralLedgerPdf::FILE_NAME, 'I');
 */
final readonly class GeneralLedgerPdf
{
    public const string FILE_NAME = 'libro_mayor_y_balances.pdf';

    /**
     * @param  string  $monthName  the month as the `meses` table names it
     * @param  string  $costCenterName  the chosen cost center, blank for all
     */
    public function __construct(
        private Issuer $issuer,
        private GeneralLedgerResult $ledger,
        private GeneralLedgerCriteria $criteria,
        private string $monthName,
        private string $costCenterName = '',
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = fn (float $value): string => number_format($value, 2);

        $rows = [];
        foreach ($this->ledger->lines as $line) {
            $cells = [
                $line->accountCode,
                $line->accountName,
                $money($line->openingDebits),
                $money($line->openingCredits),
                $money($line->debits),
                $money($line->credits),
                $money($line->closingDebit),
                $money($line->closingCredit),
            ];
            $rows[] = $line->isReportLevel ? $cells : ['cells' => $cells, 'kind' => 'bold'];
        }

        return new ListingPdf(
            $this->issuer,
            'Libro mayor y balances',
            [
                'Periodo' => $this->monthName !== '' ? $this->monthName : (string) $this->criteria->month,
                'Vigencia' => (string) $this->criteria->year,
                'Nivel' => (string) $this->criteria->level,
            ],
            [
                ['label' => 'Cuenta', 'width' => 20.0],
                ['label' => 'Nombre cuenta'],
                ['label' => 'Saldo anterior débito', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Saldo anterior crédito', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Débitos', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Créditos', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Saldo final débito', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Saldo final crédito', 'width' => 25.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'TOTALES', 'values' => array_map($money, array_values($this->ledger->totals))],
            [
                ['label' => 'Centro de costo', 'value' => GeneralLedgerSpreadsheet::costCenterLabel($this->criteria, $this->costCenterName)],
                ['label' => 'Opciones', 'value' => GeneralLedgerSpreadsheet::optionsLabel($this->criteria)],
            ],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
