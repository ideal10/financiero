<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The goods and services settlement PDF, with the data of the legacy
 * teso-liquidabienesserviciosverPdf.php: the concept and the taxpayer, the
 * incomes with their net value, the total with VAT in words and the
 * withholdings shown on the Ver screen. The amount in the box is the total
 * less those withholdings, as the legacy header showed it.
 *
 *     $pdf = new LiquidacionPdf($issuer, $settlement, 'CIENTO ONCE MIL PESOS', Branding::logoPath(), 'jdoe', '10.0.0.1');
 *     $pdf->render()->Output('liquidacion.pdf', 'I');
 */
final class LiquidacionPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 32.0;

    /**
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly LiquidacionDetail $settlement,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Liquidación bienes y servicios '.$settlement->number);
        $this->SetSubject('Liquidación bienes y servicios');
    }

    public function render(): self
    {
        $settlement = $this->settlement;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Contribuyente', 'value' => trim($settlement->thirdPartyName) !== '' ? $settlement->thirdPartyName : '-'],
            ['label' => 'C.C. o NIT', 'value' => $settlement->thirdParty !== '' ? $settlement->thirdParty : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Total', 'value' => $this->money($settlement->total() - $this->withholdingsTotal()), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $settlement->concept, 'labelWidth' => 25.0, 'valueWidth' => $width - 25.0],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Detalle');
        $this->table(
            [
                ['label' => 'Código', 'width' => 18.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => ($width - 18.0 - 30.0 - self::AMOUNT_WIDTH) * 0.55, 'align' => 'L'],
                ['label' => 'Centro de costo', 'width' => ($width - 18.0 - 30.0 - self::AMOUNT_WIDTH) * 0.45, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => 30.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['income_code'],
                mb_strtoupper($line['income_name']),
                mb_strtoupper($line['cost_center']),
                $line['source'],
                $this->money($line['value']),
            ], $settlement->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($settlement->total())]],
        );
        $this->fieldRow([
            ['label' => 'Son', 'value' => $this->amountInWords, 'labelWidth' => 25.0, 'valueWidth' => $width - 25.0],
        ]);
        $this->Ln(2);

        if ($settlement->withholdings !== []) {
            $this->sectionTitle('Retenciones');
            $this->table(
                [
                    ['label' => 'Código', 'width' => 18.0, 'align' => 'C'],
                    ['label' => 'Retención', 'width' => $width - 18.0 - 25.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Porcentaje', 'width' => 25.0, 'align' => 'C'],
                    ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (RetencionLiquidacion $withholding): array => [
                    $withholding->id,
                    $withholding->name,
                    $withholding->percentage.'%',
                    $this->money($withholding->value),
                ], $settlement->withholdings),
                ['label' => 'TOTAL', 'values' => [$this->money($this->withholdingsTotal())]],
            );
        }

        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Liquidación bienes y servicios';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->settlement->number,
            'Fecha' => $this->settlement->date,
            'Vigencia' => $this->settlement->fiscalYear,
        ];
    }

    private function withholdingsTotal(): float
    {
        return array_sum(array_map(fn (RetencionLiquidacion $withholding): float => $withholding->value, $this->settlement->withholdings));
    }
}
