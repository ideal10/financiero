<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use Modules\Presupuesto\DiscriminacionPresupuestalTables;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * Lays out the contract registration form in the order of the legacy one:
 * the key data, the general information, the contractor, the contract's
 * scope items, the budget breakdown and items of its CDP, the compliance
 * statement and the signature card of who certifies it.
 *
 *     $pdf = new RegistroContratoPdf($issuer, $registration, Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('registro_contrato_12.pdf', 'I');
 */
final class RegistroContratoPdf extends DocumentPdf
{
    use DiscriminacionPresupuestalTables;

    private const string COMPLIANCE = 'SE CERTIFICA QUE CUMPLE CON LOS REQUISITOS PRECONTRACTUALES Y CONTRACTUALES EXIGIDOS PARA ESTE REGISTRO';

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page
     *                                    (the voided stamp)
     */
    public function __construct(
        Issuer $issuer,
        private readonly RegistroContrato $registration,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Registro de contrato '.$registration->number);
        $this->SetSubject('Registro de contrato');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->keyData();
        $this->generalInformation();
        $this->contractor();
        $this->scope();
        $this->operatingBreakdown($this->registration->operatingLines);
        $this->investmentBreakdown($this->registration->investmentLines);
        $this->items();
        $this->compliance();
        $this->signatures([$this->registration->certifier], 'DATOS QUIEN CERTIFICA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Formato registro de contrato';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->registration->number,
            'Fecha' => $this->registration->date,
            'Vigencia' => $this->registration->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return ['Hecho por: '.$this->registration->madeBy, ...parent::footerPeople()];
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
     * "LA SECRETARIA" and the registration's key data.
     */
    private function keyData(): void
    {
        $top = $this->GetY();
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect(self::MARGIN, $top, $this->contentWidth(), 6, 1.5, '1111', 'F');
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetXY(self::MARGIN, $top);
        $this->Cell($this->contentWidth(), 6, 'LA SECRETARIA', 0, 1, 'C');
        $this->SetY($top + 7.5);

        $this->fieldRow([
            ['label' => 'Consecutivo', 'value' => $this->registration->number, 'labelWidth' => 22.0, 'valueWidth' => 14.0, 'align' => 'C'],
            ['label' => 'Consecutivo CDP', 'value' => $this->registration->cdpNumber, 'labelWidth' => 28.0, 'valueWidth' => 14.0, 'align' => 'C'],
            ['label' => 'Fecha solicitud', 'value' => $this->registration->date, 'labelWidth' => 26.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($this->registration->amount), 'labelWidth' => 14.0, 'valueWidth' => $this->contentWidth() - 140.0, 'align' => 'R'],
        ]);
        $this->Ln(2);
    }

    private function generalInformation(): void
    {
        $registration = $this->registration;
        $width = $this->contentWidth();

        $this->sectionTitle('Información general');
        $this->fieldRow([
            ['label' => 'Plan de compras', 'value' => $registration->procurementPlan, 'labelWidth' => 30.0, 'valueWidth' => 25.0, 'align' => 'C'],
            ['label' => 'Modalidad de contratación', 'value' => $registration->procurementMethod, 'labelWidth' => 45.0, 'valueWidth' => $width - 100.0],
        ]);
        $this->optionRow('Tipo de presupuesto asignado', 50.0, [
            'Funcionamiento' => $registration->budgetType === RegistroContrato::OPERATING,
            'Inversión' => $registration->budgetType === RegistroContrato::INVESTMENT,
            'Fun/Inv' => $registration->budgetType === RegistroContrato::BOTH,
        ]);
        $this->optionRow('Tipo de documento', 50.0, [
            'Por tipo de contrato' => $registration->isContract,
            'Por acto administrativo' => $registration->isAdministrativeAct,
        ]);

        if ($registration->isContract) {
            $this->fieldRow([
                ['label' => 'Tipo de contrato', 'value' => $registration->contractType, 'labelWidth' => 50.0, 'valueWidth' => $width - 115.0],
                ['label' => 'Número contrato', 'value' => $registration->contractNumber, 'labelWidth' => 30.0, 'valueWidth' => 35.0, 'align' => 'C'],
            ]);
        } else {
            $this->fieldRow([
                ['label' => 'Número de acto', 'value' => $registration->actNumber, 'labelWidth' => 50.0, 'valueWidth' => 45.0, 'align' => 'C'],
                ['label' => 'Fecha de acto', 'value' => $registration->actDate, 'labelWidth' => 30.0, 'valueWidth' => $width - 125.0, 'align' => 'C'],
            ]);
        }

        $third = ($width - 3 * 40.0) / 3;
        $this->fieldRow([
            ['label' => 'Duración (meses)', 'value' => $registration->durationMonths, 'labelWidth' => 40.0, 'valueWidth' => $third, 'align' => 'C'],
            ['label' => 'Duración (días)', 'value' => $registration->durationDays, 'labelWidth' => 40.0, 'valueWidth' => $third, 'align' => 'C'],
            ['label' => 'Garantías', 'value' => $registration->hasGuarantees ? 'SI' : 'NO', 'labelWidth' => 40.0, 'valueWidth' => $third, 'align' => 'C'],
        ]);
        $this->Ln(2);
    }

    private function contractor(): void
    {
        $registration = $this->registration;
        $width = $this->contentWidth();

        $this->sectionTitle('Datos beneficiario');
        $this->fieldRow([
            ['label' => 'Documento', 'value' => $registration->contractorDocument, 'labelWidth' => 30.0, 'valueWidth' => 30.0, 'align' => 'C'],
            ['label' => 'Beneficiario', 'value' => $registration->contractorName, 'labelWidth' => 25.0, 'valueWidth' => $width - 85.0],
        ]);
        $this->fieldRow([['label' => 'Cuenta bancaria', 'value' => $registration->bankAccount, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0]]);
        $this->fieldRow([['label' => 'Objeto', 'value' => $registration->purpose, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0]]);
        $this->fieldRow([['label' => 'Forma de pago', 'value' => $registration->paymentTerms, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0]]);
        $this->Ln(2);
    }

    private function scope(): void
    {
        if ($this->registration->scope === []) {
            return;
        }

        $this->sectionTitle('Alcance objeto contractual');
        $this->table(
            [
                ['label' => 'Descripción', 'width' => $this->contentWidth() - 116.0, 'align' => 'L'],
                ['label' => 'Unidad de medida', 'width' => 26.0, 'align' => 'C'],
                ['label' => 'Cantidad', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Valor unitario', 'width' => 35.0, 'align' => 'R'],
                ['label' => 'Subtotal', 'width' => 35.0, 'align' => 'R'],
            ],
            array_map(fn (array $item): array => [
                $item['description'],
                $item['unit'],
                $this->quantity($item['quantity']),
                $this->money($item['unitValue']),
                $this->money($item['total']),
            ], $this->registration->scope),
            ['label' => 'TOTAL', 'values' => [$this->money($this->registration->scopeTotal())]],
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
            ], $this->registration->items),
            ['label' => 'VALOR TOTAL', 'values' => [$this->money($this->registration->itemsTotal())]],
        );
    }

    /**
     * The statement that the registration meets the requirements, kept
     * with the signature card.
     */
    private function compliance(): void
    {
        $this->SetFont('helvetica', '', 7.5);
        $height = max(6.0, $this->linesHeight($this->getNumLines(self::COMPLIANCE, $this->contentWidth()), 7.5));
        $this->sectionTitle('Cumplimiento de los requisitos establecidos', $height + $this->signaturesHeight(1));

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::STRIPE);
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', '', 7.5);
        $this->MultiCell($this->contentWidth(), $height, self::COMPLIANCE, 1, 'L', true, 1, null, null, true, 0, false, true, $height, 'M');
    }

    /**
     * A quantity without trailing decimals: 3, 2.5.
     */
    private function quantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 2, '.', ','), '0'), '.');
    }
}
