<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\ValidarSaldos;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Contabilidad\Chip\RangoChip;

/**
 * The PDF of Validar saldos (pdfvalidarchip.php) on the shared listing layout,
 * in whole pesos as it printed them. It is not signed.
 */
final readonly class ValidarSaldosPdf
{
    public const string FILE_NAME = 'validar_saldos_chip.pdf';

    public function __construct(
        private Issuer $issuer,
        private RangoChip $range,
        private ValidarSaldosResult $result,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => '$'.number_format($value, 0, ',', '.');
        $quarter = RangoChip::quarterName($this->range->period->id);

        return new ListingPdf(
            $this->issuer,
            'Validar saldos CHIP',
            ['Trimestre' => $quarter, 'Vigencia' => (string) $this->range->year],
            [
                ['label' => 'Cuenta', 'width' => 25.0],
                ['label' => 'Nombre de la cuenta'],
                ['label' => "Saldo inicial balance {$quarter} {$this->range->year}", 'width' => 45.0, 'align' => 'R'],
                ['label' => 'Saldo final CHIP '.RangoChip::quarterName($this->result->chipQuarter).' '.$this->result->chipYear, 'width' => 45.0, 'align' => 'R'],
                ['label' => 'Diferencia', 'width' => 40.0, 'align' => 'R'],
            ],
            array_map(static fn (ValidarSaldosLine $line): array => [
                'cells' => [$line->account, $line->name, $money($line->opening), $money($line->chip), $money($line->difference)],
                'kind' => $line->isDetail ? '' : 'bold',
            ], $this->result->lines),
            null,
            [],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
        );
    }
}
