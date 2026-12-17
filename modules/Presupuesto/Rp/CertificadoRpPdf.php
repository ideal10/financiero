<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Modules\Presupuesto\DiscriminacionPresupuestalTables;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * Lays out the budget registration certificate (RP) in the order of the
 * legacy one: the certifying statement and the key data, the general
 * information with the beneficiary and any contract assignee, the budget
 * imputation and its breakdown, the budget items with their total, the
 * sectoral codes and the certifier's signature card.
 *
 *     $pdf = new CertificadoRpPdf($issuer, $certificate, Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('certificado_rp.pdf', 'I');
 */
final class CertificadoRpPdf extends DocumentPdf
{
    use DiscriminacionPresupuestalTables;

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page
     *                                    (the reversed and voided stamps)
     */
    public function __construct(
        Issuer $issuer,
        private readonly CertificadoRp $certificate,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Registro presupuestal de compromiso '.$certificate->number);
        $this->SetSubject('Registro presupuestal de compromiso');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->statement();
        $this->generalInformation();
        $this->assignee();
        $this->imputation();
        $this->operatingBreakdown($this->certificate->operatingLines);
        $this->investmentBreakdown($this->certificate->investmentLines);
        $this->items();
        $this->sectoralCodes();
        $this->signatures([$this->certificate->certifier], 'CERTIFICA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Registro presupuestal de compromiso';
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
     * "EL … CERTIFICA" and the RP's key data.
     */
    private function statement(): void
    {
        $top = $this->GetY();
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect(self::MARGIN, $top, $this->contentWidth(), 6, 1.5, '1111', 'F');
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetXY(self::MARGIN, $top);
        $this->Cell($this->contentWidth(), 6, 'EL '.mb_strtoupper($this->certificate->certifyingPosition()).' CERTIFICA', 0, 1, 'C', false, '', 1);
        $this->SetY($top + 7.5);

        $this->fieldRow([
            ['label' => 'Consecutivo RP', 'value' => $this->certificate->number, 'labelWidth' => 28.0, 'valueWidth' => 14.0, 'align' => 'C'],
            ['label' => 'Fecha', 'value' => $this->certificate->date, 'labelWidth' => 14.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Consecutivo CDP', 'value' => $this->certificate->cdpNumber, 'labelWidth' => 28.0, 'valueWidth' => 14.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($this->certificate->amount), 'labelWidth' => 14.0, 'valueWidth' => $this->contentWidth() - 134.0, 'align' => 'R'],
        ]);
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
            'Funcionamiento' => $certificate->budgetType === CertificadoRp::OPERATING,
            'Inversión' => $certificate->budgetType === CertificadoRp::INVESTMENT,
            'Fun/Inv' => ! in_array($certificate->budgetType, [CertificadoRp::OPERATING, CertificadoRp::INVESTMENT], true),
        ]);

        if ($certificate->budgetType === CertificadoRp::OPERATING) {
            $this->fieldRow([
                ['label' => 'Tipo de gasto', 'value' => $certificate->expenseType, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
        } elseif ($certificate->budgetType === CertificadoRp::INVESTMENT) {
            $this->fieldRow([
                ['label' => 'Código sector', 'value' => $certificate->sectorCode, 'labelWidth' => 50.0, 'valueWidth' => 25.0, 'align' => 'C'],
                ['label' => 'Nombre sector', 'value' => $certificate->sectorName, 'labelWidth' => 30.0, 'valueWidth' => $width - 105.0],
            ]);
        }

        $this->optionRow('Tipo de documento', 50.0, [
            'Tipo de contrato' => $certificate->isContract,
            'Acto administrativo' => ! $certificate->isContract,
        ]);

        $contractNumber = ['label' => 'Número contrato', 'value' => $certificate->contractNumber, 'labelWidth' => 30.0, 'valueWidth' => 25.0, 'align' => 'C'];
        if ($certificate->isContract) {
            $this->fieldRow([
                ['label' => 'Tipo de contrato', 'value' => $certificate->contractType, 'labelWidth' => 50.0, 'valueWidth' => $width - 105.0],
                $contractNumber,
            ]);
        } else {
            $this->fieldRow([
                ['label' => 'Número de acto', 'value' => $certificate->actNumber, 'labelWidth' => 50.0, 'valueWidth' => 25.0, 'align' => 'C'],
                ['label' => 'Fecha de acto', 'value' => $certificate->actDate, 'labelWidth' => 25.0, 'valueWidth' => $width - 155.0, 'align' => 'C'],
                $contractNumber,
            ]);
        }

        $this->fieldRow([
            ['label' => 'Documento', 'value' => $certificate->beneficiaryDocument, 'labelWidth' => 50.0, 'valueWidth' => 30.0, 'align' => 'C'],
            ['label' => 'Beneficiario', 'value' => $certificate->beneficiaryName, 'labelWidth' => 25.0, 'valueWidth' => $width - 105.0],
        ]);
        $this->fieldRow([
            ['label' => 'Objeto', 'value' => $certificate->purpose, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
        ]);
        $this->Ln(2);
    }

    private function assignee(): void
    {
        $assignee = $this->certificate->assignee;
        if ($assignee === null) {
            return;
        }

        $this->sectionTitle('Cesión de contrato', 5.0);
        $this->fieldRow([
            ['label' => 'Documento', 'value' => $assignee['document'], 'labelWidth' => 50.0, 'valueWidth' => 30.0, 'align' => 'C'],
            ['label' => 'Tercero', 'value' => $assignee['name'], 'labelWidth' => 25.0, 'valueWidth' => $this->contentWidth() - 105.0],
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
