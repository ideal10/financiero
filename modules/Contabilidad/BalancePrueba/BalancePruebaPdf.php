<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Pdf\TitleCase;

/**
 * The PDF of the trial balance on the shared listing layout (see
 * ListingPdf): the period in the header, the account range and the cost
 * center as summary boxes, one row per account and the report's totals
 * kept with the last row. pdfbalance.php, which the legacy balance screens
 * post their rows to, prints it too.
 *
 *     $pdf = (new BalancePruebaPdf($issuer, $report, Branding::logoPath(), 'jdoe', '10.0.0.1', '04/12/2026 14:30'))->build();
 *     $pdf->render()->Output(BalancePruebaPdf::FILE_NAME, 'I');
 */
final readonly class BalancePruebaPdf
{
    public const string FILE_NAME = 'balance_de_prueba.pdf';

    public function __construct(
        private Issuer $issuer,
        private BalancePruebaReport $report,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $rows = array_map(fn (BalancePruebaLine $line): array => [
            'cells' => [
                $line->accountCode,
                TitleCase::convert($line->accountName),
                self::amount($line->openingBalance),
                self::amount($line->debits),
                self::amount($line->credits),
                self::amount($line->closingBalance),
            ],
            'kind' => strlen($line->accountCode) < BalancePruebaSpreadsheet::DETAIL_DIGITS ? 'bold' : '',
        ], $this->report->lines);

        return new ListingPdf(
            $this->issuer,
            'Balance de prueba',
            ['Desde' => $this->report->dateFrom, 'Hasta' => $this->report->dateTo],
            self::columns(),
            $rows,
            [
                'label' => 'TOTALES',
                'values' => [
                    self::amount($this->report->totalOpeningBalance),
                    self::amount($this->report->totalDebits),
                    self::amount($this->report->totalCredits),
                    self::amount($this->report->totalClosingBalance),
                ],
            ],
            [
                ['label' => 'Cuentas', 'value' => $this->report->accountRange()],
                ['label' => 'Centro de costo', 'value' => $this->report->costCenter !== '' ? $this->report->costCenter : 'Todos'],
            ],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
        );
    }

    /**
     * The columns of the balance PDFs: code, name and the four amounts.
     *
     * @return list<array{label: string, width?: float, align?: string}>
     */
    public static function columns(string $codeLabel = 'Código', string $nameLabel = 'Nombre de la cuenta'): array
    {
        return [
            ['label' => $codeLabel, 'width' => 26.0, 'align' => 'L'],
            ['label' => $nameLabel],
            ['label' => 'Saldo anterior', 'width' => 32.0, 'align' => 'R'],
            ['label' => 'Débitos', 'width' => 32.0, 'align' => 'R'],
            ['label' => 'Créditos', 'width' => 32.0, 'align' => 'R'],
            ['label' => 'Saldo final', 'width' => 32.0, 'align' => 'R'],
        ];
    }

    /**
     * Formatted as the balance PDFs have printed it: 1.234.567,89.
     */
    public static function amount(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }
}
