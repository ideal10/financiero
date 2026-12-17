<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Budget\Signatory;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * Lays out the procurement plan certificate in the order of the legacy one:
 * the authorizer's statement band, the plan entry's data, what is
 * certified, the products it includes and the signers' cards, taller than
 * the usual ones and at the foot of the last page (one blank card when
 * nobody is set up to sign). A voided certificate carries the voided stamp.
 *
 *     $pdf = new ProcurementPlanCertificatePdf($issuer, $certificate, Branding::logoPath(), 'jdoe', '10.0.0.1', 'Carlos Vega', 'assets/img/anulado.png', [new Signatory('JOSE RICARDO MORALES', 'ALMACENISTA MUNICIPAL')]);
 *     $pdf->render()->Output('certificado_plan_anual_adquisicion_12.pdf', 'I');
 */
final class ProcurementPlanCertificatePdf extends DocumentPdf
{
    protected const float SIGNATURE_HEIGHT = 32.0;

    protected const bool SIGNATURES_AT_FOOT = true;

    /**
     * @param  list<Signatory>  $signatories  who signs it, in order
     */
    public function __construct(
        Issuer $issuer,
        private readonly ProcurementPlanCertificate $certificate,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $madeBy = '',
        private readonly ?string $voidedStamp = null,
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Certificado de plan anual de adquisición '.$certificate->number);
        $this->SetSubject('Certificado de plan anual de adquisición');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->statementBand();
        $this->planData();
        $this->certifies();
        $this->products();
        $this->signatures($this->signatories, 'DATOS DE AUTORIZANTE');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Certificado de plan anual de adquisición';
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
        return array_values(array_filter([
            $this->madeBy !== '' ? 'Hecho por: '.$this->madeBy : '',
            ...parent::footerPeople(),
        ]));
    }

    protected function decoratePage(): void
    {
        if ($this->certificate->isVoided() && $this->voidedStamp !== null && is_file($this->voidedStamp)) {
            $this->SetAlpha(0.35);
            $this->Image($this->voidedStamp, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    private function statementBand(): void
    {
        $top = $this->GetY();
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect(self::MARGIN, $top, $this->contentWidth(), 6, 1.5, '1111', 'F');
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetXY(self::MARGIN, $top);
        $this->Cell($this->contentWidth(), 6, 'EL FUNCIONARIO AUTORIZANTE HACE CONSTAR', 0, 1, 'C');
        $this->SetY($top + 7.5);
    }

    private function planData(): void
    {
        $certificate = $this->certificate;
        $width = $this->contentWidth();
        $half = ($width - 2 * 35.0) / 2;

        $this->sectionTitle('Plan anual de adquisición');
        $this->fieldRow([
            ['label' => 'Código plan anual', 'value' => $certificate->planCode, 'labelWidth' => 30.0, 'valueWidth' => 20.0, 'align' => 'C'],
            ['label' => 'Valor plan anual', 'value' => $this->money($certificate->planValue), 'labelWidth' => 32.0, 'valueWidth' => ($width - 114.0) / 2, 'align' => 'R'],
            ['label' => 'Valor solicitado', 'value' => $this->money($certificate->requestedValue), 'labelWidth' => 32.0, 'valueWidth' => ($width - 114.0) / 2, 'align' => 'R'],
        ]);
        $this->fieldRow([
            ['label' => 'Modalidad selección', 'value' => $certificate->procurementMethod, 'labelWidth' => 35.0, 'valueWidth' => $half],
            ['label' => 'Fuente', 'value' => $certificate->fundingSource, 'labelWidth' => 35.0, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Mes a contratar', 'value' => $certificate->contractingMonth, 'labelWidth' => 35.0, 'valueWidth' => $half, 'align' => 'C'],
            ['label' => 'Duración estimada', 'value' => $certificate->duration, 'labelWidth' => 35.0, 'valueWidth' => $half, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Responsable', 'value' => $certificate->responsible, 'labelWidth' => 35.0, 'valueWidth' => $width - 35.0],
        ]);
        $this->Ln(2);
    }

    private function certifies(): void
    {
        $statement = $this->certificate->statement();
        $this->SetFont('helvetica', '', 7.5);
        $height = max(6.0, $this->linesHeight($this->getNumLines($statement, $this->contentWidth()), 7.5));
        $this->sectionTitle('Certifica', $height);

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::STRIPE);
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', '', 7.5);
        $this->MultiCell($this->contentWidth(), $height, $statement, 1, 'L', true, 1, null, null, true, 0, false, true, $height, 'M');
        $this->Ln(2);
    }

    private function products(): void
    {
        $this->sectionTitle('Productos incluidos en el plan anual de adquisición municipal');
        $this->table(
            [
                ['label' => 'Item', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Código producto', 'width' => 30.0, 'align' => 'C'],
                ['label' => 'Descripción', 'width' => $this->contentWidth() - 66.0, 'align' => 'L'],
                ['label' => 'Ingresa almacén', 'width' => 22.0, 'align' => 'C'],
            ],
            array_map(static fn (int $index, array $product): array => [
                (string) ($index + 1),
                $product['code'],
                $product['name'],
                $product['entersWarehouse'] ? 'Sí' : 'No',
            ], array_keys($this->certificate->products), $this->certificate->products),
            keepAfter: $this->signaturesHeight(count($this->signatories)),
        );
    }
}
