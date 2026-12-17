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
 *     $pdf = (new ConciliacionBancariaPdf($issuer, $lines, $criteria, Branding::logoPath(), 'jdoe', '10.0.0.1', '11/12/2026 10:30'))->build();
 *     $pdf->render()->Output(ConciliacionBancariaPdf::FILE_NAME, 'I');
 */
final readonly class ConciliacionBancariaPdf
{
    public const string FILE_NAME = 'informe_conciliacion_bancaria.pdf';

    /**
     * @param  list<ConciliacionBancariaLine>  $lines
     */
    public function __construct(
        private Issuer $issuer,
        private array $lines,
        private ConciliacionBancariaCriteria $criteria,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $date = fn (string $value): string => implode('/', array_reverse(explode('-', $value)));
        $sum = fn (callable $amount): string => ConciliacionBancariaLine::money(array_sum(array_map($amount, $this->lines)));
        $count = count($this->lines);
        $counts = ConciliacionBancariaSpreadsheet::statusCounts($this->lines);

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
            array_map(fn (int $index, ConciliacionBancariaLine $line): array => [
                (string) ($index + 1),
                $line->account,
                $line->bankName,
                ConciliacionBancariaLine::money($line->statementBalance),
                ConciliacionBancariaLine::money($line->calculatedBalance),
                ConciliacionBancariaLine::money($line->difference),
                ConciliacionBancariaLine::money($line->bookBalance),
                $line->status->label(),
            ], array_keys($this->lines), $this->lines),
            [
                'label' => $count === 1 ? 'TOTAL 1 CUENTA' : "TOTAL {$count} CUENTAS",
                'values' => [
                    $sum(fn (ConciliacionBancariaLine $line): float => $line->statementBalance),
                    $sum(fn (ConciliacionBancariaLine $line): float => $line->calculatedBalance),
                    $sum(fn (ConciliacionBancariaLine $line): float => $line->difference),
                    $sum(fn (ConciliacionBancariaLine $line): float => $line->bookBalance),
                    '',
                ],
            ],
            array_map(fn (ConciliacionBancariaStatus $status, int $statusCount): array => [
                'label' => $status->label(),
                'value' => (string) $statusCount,
                'align' => 'C',
            ], ConciliacionBancariaStatus::cases(), $counts),
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
