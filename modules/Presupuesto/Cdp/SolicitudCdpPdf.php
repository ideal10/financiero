<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Modules\Presupuesto\DiscriminacionPresupuestalTables;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * Lays out the CDP request form in the order of the legacy one: who
 * requests it and the key data, the general information, the budget
 * imputation and its breakdown, the budget items with their total, the
 * sectoral codes, the future-year commitments and the spending authorizer's
 * signature card.
 *
 *     $pdf = new SolicitudCdpPdf($issuer, $request, Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('solicitud_cdp.pdf', 'I');
 */
final class SolicitudCdpPdf extends DocumentPdf
{
    use DiscriminacionPresupuestalTables;

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page
     *                                    (the voided stamp)
     */
    public function __construct(
        Issuer $issuer,
        private readonly SolicitudCdp $request,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Solicitud de CDP '.$request->number);
        $this->SetSubject('Solicitud de certificado de disponibilidad presupuestal');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->statement();
        $this->generalInformation();
        $this->imputation();
        $this->operatingBreakdown($this->request->operatingLines);
        $this->investmentBreakdown($this->request->investmentLines);
        $this->items();
        $this->sectoralCodes();
        $this->futureYears();
        $this->signatures([$this->request->authorizer], 'ORDENADOR DEL GASTO');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Formato solicitud certificado disponibilidad presupuestal';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->request->number,
            'Fecha' => $this->request->requestDate,
            'Vigencia' => $this->request->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return ['Hecho por: '.$this->request->madeBy, ...parent::footerPeople()];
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
     * "… SOLICITA" and the request's key data.
     */
    private function statement(): void
    {
        $top = $this->GetY();
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect(self::MARGIN, $top, $this->contentWidth(), 6, 1.5, '1111', 'F');
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetXY(self::MARGIN, $top);
        $this->Cell($this->contentWidth(), 6, trim($this->request->requester.' SOLICITA'), 0, 1, 'C', false, '', 1);
        $this->SetY($top + 7.5);

        $this->fieldRow([
            ['label' => 'Consecutivo', 'value' => $this->request->number, 'labelWidth' => 22.0, 'valueWidth' => 14.0, 'align' => 'C'],
            ['label' => 'Fecha solicitud', 'value' => $this->request->requestDate, 'labelWidth' => 26.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Fecha vencimiento', 'value' => $this->request->expiryDate, 'labelWidth' => 30.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($this->request->amount()), 'labelWidth' => 14.0, 'valueWidth' => $this->contentWidth() - 150.0, 'align' => 'R'],
        ]);
        $this->Ln(2);
    }

    private function generalInformation(): void
    {
        $request = $this->request;
        $width = $this->contentWidth();

        $this->sectionTitle('Información general');
        $this->fieldRow([
            ['label' => 'Plan de compras', 'value' => $request->procurementPlan, 'labelWidth' => 30.0, 'valueWidth' => 25.0, 'align' => 'C'],
            ['label' => 'Modalidad de contratación', 'value' => $request->procurementMethod, 'labelWidth' => 45.0, 'valueWidth' => $width - 100.0],
        ]);
        foreach (['Certificado del PAA' => $request->procurementCertificate, 'Certificado de proyecto' => $request->certificates] as $label => $value) {
            if ($value !== '') {
                $this->fieldRow([['label' => $label, 'value' => $value, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0]]);
            }
        }
        $this->optionRow('Tipo de presupuesto asignado', 50.0, [
            'Funcionamiento' => $request->budgetType === SolicitudCdpPrintRequest::OPERATING,
            'Inversión' => $request->budgetType === SolicitudCdpPrintRequest::INVESTMENT,
            'Fun/Inv' => ! in_array($request->budgetType, [SolicitudCdpPrintRequest::OPERATING, SolicitudCdpPrintRequest::INVESTMENT], true),
        ]);

        if ($request->budgetType === SolicitudCdpPrintRequest::OPERATING) {
            $this->fieldRow([
                ['label' => 'Tipo de gasto', 'value' => $request->expenseType, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
        } elseif ($request->budgetType === SolicitudCdpPrintRequest::INVESTMENT) {
            $this->fieldRow([
                ['label' => 'Código sector', 'value' => $request->sectorCode, 'labelWidth' => 50.0, 'valueWidth' => 25.0, 'align' => 'C'],
                ['label' => 'Nombre sector', 'value' => $request->sectorName, 'labelWidth' => 30.0, 'valueWidth' => $width - 105.0],
            ]);
        }

        $this->optionRow('Tipo de documento', 50.0, [
            'Tipo de contrato' => $request->isContract,
            'Acto administrativo' => ! $request->isContract,
        ]);

        if ($request->isContract) {
            $this->fieldRow([
                ['label' => 'Tipo de contrato', 'value' => $request->contractType, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
        } else {
            $this->fieldRow([
                ['label' => 'Número de acto', 'value' => $request->actNumber, 'labelWidth' => 50.0, 'valueWidth' => 45.0, 'align' => 'C'],
                ['label' => 'Fecha de acto', 'value' => $request->actDate, 'labelWidth' => 30.0, 'valueWidth' => $width - 125.0, 'align' => 'C'],
            ]);
        }

        $this->fieldRow([
            ['label' => 'Objeto', 'value' => $request->purpose, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
        ]);
        $this->Ln(2);
    }

    private function imputation(): void
    {
        $this->sectionTitle('Imputación presupuestal');
        $this->fieldRow([
            ['label' => 'Sección', 'value' => $this->request->section, 'labelWidth' => 17.0, 'valueWidth' => 40.0],
            ['label' => 'Componente sección', 'value' => $this->request->sectionComponent, 'labelWidth' => 28.0, 'valueWidth' => 44.0],
            ['label' => 'Dependencia', 'value' => $this->request->dependency, 'labelWidth' => 23.0, 'valueWidth' => $this->contentWidth() - 152.0],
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
            ], $this->request->items),
            ['label' => 'VALOR TOTAL', 'values' => [$this->money($this->request->itemsTotal())]],
            keepAfter: $this->hasSectoralCodes() || $this->request->futureYears !== null ? 0.0 : $this->signaturesHeight(1),
        );
    }

    private function sectoralCodes(): void
    {
        $width = $this->contentWidth();
        $rows = [
            ...array_map(fn (array $code): array => ['Código detalle sectorial', $code], $this->request->sectoralDetails),
            ...array_map(fn (array $code): array => ['Código sectorial de gasto', $code], $this->request->sectoralExpenses),
        ];

        $lastIndex = count($rows) - 1;
        foreach ($rows as $index => [$label, $code]) {
            $this->fieldRow([
                ['label' => $label, 'value' => $code['code'], 'labelWidth' => 50.0, 'valueWidth' => 30.0],
                ['label' => 'Nombre', 'value' => $code['name'], 'labelWidth' => 20.0, 'valueWidth' => $width - 100.0],
            ], $index === $lastIndex && $this->request->futureYears === null ? $this->signaturesHeight(1) : 0.0);
        }
        if ($rows !== []) {
            $this->Ln(2);
        }
    }

    private function futureYears(): void
    {
        $futureYears = $this->request->futureYears;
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
            keepAfter: $this->signaturesHeight(1),
        );
    }

    private function hasSectoralCodes(): bool
    {
        return $this->request->sectoralDetails !== [] || $this->request->sectoralExpenses !== [];
    }
}
