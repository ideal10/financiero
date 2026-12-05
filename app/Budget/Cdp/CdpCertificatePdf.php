<?php

declare(strict_types=1);

namespace App\Budget\Cdp;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * Lays out the budget availability certificate (CDP) in the order of the
 * legacy one: the certifying statement and the key data, the general
 * information, the budget imputation and its breakdown, the future-year
 * commitments, the budget items with their total, the sectoral codes and
 * the certifier's signature card.
 *
 *     $pdf = new CdpCertificatePdf($issuer, $certificate, Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('cdp.pdf', 'I');
 */
final class CdpCertificatePdf extends DocumentPdf
{
    /**
     * @param  list<string>  $watermarks  images laid faintly over every page
     *                                    (the reversed and voided stamps)
     */
    public function __construct(
        Issuer $issuer,
        private readonly CdpCertificate $certificate,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Certificado de disponibilidad presupuestal '.$certificate->number);
        $this->SetSubject('Certificado de disponibilidad presupuestal');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->statement();
        $this->generalInformation();
        $this->imputation();
        $this->operatingBreakdown();
        $this->investmentBreakdown();
        $this->futureYears();
        $this->items();
        $this->sectoralCodes();
        $this->signatures([$this->certificate->certifier], 'CERTIFICA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Certificado de disponibilidad presupuestal';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->certificate->number,
            'Fecha' => $this->certificate->date,
            'Vigencia' => $this->certificate->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return ['Hecho por: '.$this->certificate->madeBy, ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        foreach ($this->watermarks as $watermark) {
            if (is_file($watermark)) {
                $this->SetAlpha(0.35);
                $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
                $this->SetAlpha(1);
            }
        }
    }

    /**
     * "EL SUSCRITO … CERTIFICA", the CDP's key data and the availability
     * statement.
     */
    private function statement(): void
    {
        $top = $this->GetY();
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect(self::MARGIN, $top, $this->contentWidth(), 6, 1.5, '1111', 'F');
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetXY(self::MARGIN, $top);
        $this->Cell($this->contentWidth(), 6, 'EL SUSCRITO '.mb_strtoupper($this->certificate->certifyingPosition()).' CERTIFICA', 0, 1, 'C', false, '', 1);
        $this->SetY($top + 7.5);

        $this->fieldRow([
            ['label' => 'Consecutivo CDP', 'value' => $this->certificate->number, 'labelWidth' => 28.0, 'valueWidth' => 14.0, 'align' => 'C'],
            ['label' => 'Fecha', 'value' => $this->certificate->date, 'labelWidth' => 14.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Fecha vencimiento', 'value' => $this->certificate->expiryDate, 'labelWidth' => 30.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($this->certificate->amount), 'labelWidth' => 14.0, 'valueWidth' => $this->contentWidth() - 144.0, 'align' => 'R'],
        ]);
        $this->Ln(1.5);

        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', '', 8);
        $this->MultiCell(
            $this->contentWidth(),
            0,
            'Que de acuerdo con el Presupuesto General de Ingresos y Gastos, para la vigencia fiscal de '.$this->certificate->fiscalYear
                .', existe saldo disponible y no comprometido, para amparar el compromiso que se pretende adquirir a continuación:',
            0,
            'L',
        );
        $this->Ln(2);
    }

    private function generalInformation(): void
    {
        $certificate = $this->certificate;
        $width = $this->contentWidth();

        $this->sectionTitle('Información general');
        $this->fieldRow([
            ['label' => 'Tipo vigencia', 'value' => $certificate->validityType, 'labelWidth' => 26.0, 'valueWidth' => 30.0],
            ['label' => 'Plan compras', 'value' => $certificate->procurementPlan, 'labelWidth' => 26.0, 'valueWidth' => 22.0],
            ['label' => 'Modalidad de contratación', 'value' => $certificate->procurementMethod, 'labelWidth' => 30.0, 'valueWidth' => $width - 134.0],
        ]);
        $this->optionRow('Tipo de presupuesto asignado', 50.0, [
            'Funcionamiento' => $certificate->budgetType === CdpCertificate::OPERATING,
            'Inversión' => $certificate->budgetType === CdpCertificate::INVESTMENT,
            'Fun/Inv' => ! in_array($certificate->budgetType, [CdpCertificate::OPERATING, CdpCertificate::INVESTMENT], true),
        ]);

        if ($certificate->budgetType === CdpCertificate::OPERATING) {
            $this->fieldRow([
                ['label' => 'Tipo de gasto', 'value' => $certificate->expenseType, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
        } elseif ($certificate->budgetType === CdpCertificate::INVESTMENT) {
            $this->fieldRow([
                ['label' => 'Código sector', 'value' => $certificate->sectorCode, 'labelWidth' => 50.0, 'valueWidth' => 25.0, 'align' => 'C'],
                ['label' => 'Nombre sector', 'value' => $certificate->sectorName, 'labelWidth' => 30.0, 'valueWidth' => $width - 105.0],
            ]);
        }

        $this->optionRow('Tipo de documento', 50.0, [
            'Tipo de contrato' => $certificate->isContract,
            'Acto administrativo' => ! $certificate->isContract,
        ]);

        if ($certificate->isContract) {
            $this->fieldRow([
                ['label' => 'Tipo de contrato', 'value' => $certificate->contractType, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
        } else {
            $this->fieldRow([
                ['label' => 'Número de acto', 'value' => $certificate->actNumber, 'labelWidth' => 50.0, 'valueWidth' => 45.0, 'align' => 'C'],
                ['label' => 'Fecha de acto', 'value' => $certificate->actDate, 'labelWidth' => 30.0, 'valueWidth' => $width - 125.0, 'align' => 'C'],
            ]);
        }

        $this->fieldRow([
            ['label' => 'Objeto', 'value' => $certificate->purpose, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
        ]);
        $this->Ln(2);
    }

    private function imputation(): void
    {
        $this->sectionTitle('Imputación presupuestal');
        $this->fieldRow([
            ['label' => 'Sección', 'value' => $this->certificate->section, 'labelWidth' => 17.0, 'valueWidth' => 40.0],
            ['label' => 'Componente sección', 'value' => $this->certificate->sectionComponent, 'labelWidth' => 28.0, 'valueWidth' => 44.0],
            ['label' => 'Dependencia', 'value' => $this->certificate->dependency, 'labelWidth' => 23.0, 'valueWidth' => $this->contentWidth() - 152.0],
        ]);
        $this->Ln(2);
    }

    private function operatingBreakdown(): void
    {
        if ($this->certificate->operatingLines === []) {
            return;
        }

        $this->sectionTitle('Discriminación presupuestal');
        $this->table(
            [
                ['label' => 'Tipo presupuesto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Tipo gasto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'División gasto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Subdivisión gasto', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'CCPET', 'width' => 28.0, 'align' => 'L'],
                ['label' => 'CPC', 'width' => 22.0, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => $this->contentWidth() - 170.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 24.0, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['budgetType'],
                $line['expenseType'],
                $line['expenseDivision'],
                $line['expenseSubdivision'],
                $line['account'],
                $line['cpc'],
                $line['source'],
                $this->money($line['value']),
            ], $this->certificate->operatingLines),
            null,
            6.5,
        );
    }

    private function investmentBreakdown(): void
    {
        if ($this->certificate->investmentLines === []) {
            return;
        }

        $this->sectionTitle('Discriminación presupuestal');
        $this->table(
            [
                ['label' => 'Sector', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'Programa', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'Subprograma', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'Producto', 'width' => 17.0, 'align' => 'L'],
                ['label' => 'Indicador', 'width' => 17.0, 'align' => 'L'],
                ['label' => 'BPIN', 'width' => 40.0, 'align' => 'L'],
                ['label' => 'Meta', 'width' => 12.0, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'CCPET', 'width' => $this->contentWidth() - 178.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => 20.0, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['sector'],
                $line['program'],
                $line['subprogram'],
                $line['product'],
                $line['indicator'],
                $line['bpin'],
                $line['goal'],
                $line['source'],
                $line['account'],
                $this->money($line['value']),
            ], $this->certificate->investmentLines),
            null,
            6.0,
        );
    }

    private function futureYears(): void
    {
        $futureYears = $this->certificate->futureYears;
        if ($futureYears === null) {
            return;
        }

        $width = $this->contentWidth();
        $this->sectionTitle('Vigencias futuras');
        $this->fieldRow([['label' => 'Número de acuerdo', 'value' => $futureYears['agreementNumber'], 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0]]);
        $this->fieldRow([['label' => 'Objeto', 'value' => $futureYears['purpose'], 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0]]);
        $this->fieldRow([['label' => 'Total', 'value' => $this->money($futureYears['total']), 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0]]);
        $this->Ln(1);

        $column = $width / 5;
        $this->table(
            [
                ['label' => 'Vigencia', 'width' => $column, 'align' => 'C'],
                ['label' => 'Sector', 'width' => $column, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => $column, 'align' => 'L'],
                ['label' => 'Proyecto', 'width' => $column, 'align' => 'L'],
                ['label' => 'Valor', 'width' => $column, 'align' => 'R'],
            ],
            array_map(fn (array $row): array => [
                $row['year'],
                $row['sector'],
                $row['source'],
                $row['project'],
                $this->money($row['value']),
            ], $futureYears['rows']),
        );
    }

    private function items(): void
    {
        $this->sectionTitle('Rubros');
        $this->table(
            [
                ['label' => 'Rubro', 'width' => 62.0, 'align' => 'L'],
                ['label' => 'Descripción', 'width' => $this->contentWidth() - 92.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 30.0, 'align' => 'R'],
            ],
            array_map(fn (array $item): array => [
                $item['code'],
                $item['description'],
                $this->money($item['value']),
            ], $this->certificate->items),
            ['label' => 'VALOR TOTAL', 'values' => [$this->money($this->certificate->itemsTotal())]],
            keepAfter: $this->hasSectoralCodes() ? 0.0 : $this->signaturesHeight(1),
        );
    }

    private function sectoralCodes(): void
    {
        $width = $this->contentWidth();
        $rows = [
            ...array_map(fn (array $code): array => ['Código detalle sectorial', $code], $this->certificate->sectoralDetails),
            ...array_map(fn (array $code): array => ['Código sectorial de gasto', $code], $this->certificate->sectoralExpenses),
        ];

        $lastIndex = count($rows) - 1;
        foreach ($rows as $index => [$label, $code]) {
            $this->fieldRow([
                ['label' => $label, 'value' => $code['code'], 'labelWidth' => 50.0, 'valueWidth' => 30.0],
                ['label' => 'Nombre', 'value' => $code['name'], 'labelWidth' => 20.0, 'valueWidth' => $width - 100.0],
            ], $index === $lastIndex ? $this->signaturesHeight(1) : 0.0);
        }
    }

    private function hasSectoralCodes(): bool
    {
        return $this->certificate->sectoralDetails !== [] || $this->certificate->sectoralExpenses !== [];
    }
}
