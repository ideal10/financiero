<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the Informe Conciliación screen on the shared listing layout
 * (see ListingPdf): the period in the header, a box per status with how many
 * accounts have it, one numbered row per bank account with its amounts and
 * status, and the sums of every account.
 *
 *     $pdf = (new BankReconciliationPdf($issuer, $lines, $criteria, Branding::logoPath(), 'jdoe', '10.0.0.1', '11/12/2026 10:30'))->build();
 *     $pdf->render()->Output(BankReconciliationPdf::FILE_NAME, 'I');
 */
final readonly class BankReconciliationPdf
{
    public const string FILE_NAME = 'informe_conciliacion_bancaria.pdf';

    /**
     * @param  list<BankReconciliationLine>  $lines
     */
    public function __construct(
        private Issuer $issuer,
        private array $lines,
        private BankReconciliationCriteria $criteria,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $date = fn (string $value): string => implode('/', array_reverse(explode('-', $value)));
        $sum = fn (callable $amount): string => BankReconciliationLine::money(array_sum(array_map($amount, $this->lines)));
        $count = count($this->lines);
        $counts = BankReconciliationSpreadsheet::statusCounts($this->lines);

        return new ListingPdf(
            $this->issuer,
            'Informe conciliación bancaria',
            [
                'Desde' => $date($this->criteria->dateFrom),
                'Hasta' => $date($this->criteria->dateTo),
                'Cuentas' => (string) $count,
            ],
            [
                ['label' => 'N°', 'width' => 12.0, 'align' => 'C'],
                ['label' => 'Cuenta contable', 'width' => 24.0, 'align' => 'C'],
                ['label' => 'Banco'],
                ['label' => 'Saldo extracto', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Saldo extracto calc', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Diferencia', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Saldo libros', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Estado', 'width' => 26.0, 'align' => 'C'],
            ],
            array_map(fn (int $index, BankReconciliationLine $line): array => [
                (string) ($index + 1),
                $line->account,
                $line->bankName,
                BankReconciliationLine::money($line->statementBalance),
                BankReconciliationLine::money($line->calculatedBalance),
                BankReconciliationLine::money($line->difference),
                BankReconciliationLine::money($line->bookBalance),
                $line->status->label(),
            ], array_keys($this->lines), $this->lines),
            [
                'label' => $count === 1 ? 'TOTAL 1 CUENTA' : "TOTAL {$count} CUENTAS",
                'values' => [
                    $sum(fn (BankReconciliationLine $line): float => $line->statementBalance),
                    $sum(fn (BankReconciliationLine $line): float => $line->calculatedBalance),
                    $sum(fn (BankReconciliationLine $line): float => $line->difference),
                    $sum(fn (BankReconciliationLine $line): float => $line->bookBalance),
                    '',
                ],
            ],
            array_map(fn (BankReconciliationStatus $status, int $statusCount): array => [
                'label' => $status->label(),
                'value' => (string) $statusCount,
                'align' => 'C',
            ], BankReconciliationStatus::cases(), $counts),
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
