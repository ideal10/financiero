<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Pdf\Signatory;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * Lays out the procurement plan certificate: what the authorizer certifies
 * and for how much, the products it includes, the additional information,
 * every data of the plan entry and the signers' cards, taller than
 * the usual ones and at the foot of the last page (one blank card when
 * nobody is set up to sign). A voided certificate carries the voided stamp.
 *
 *     $pdf = new CertificadoPaaPdf($issuer, $certificate, Branding::logoPath(), 'jdoe', '10.0.0.1', 'Carlos Vega', 'assets/img/anulado.png', [new Signatory('JOSE RICARDO MORALES', 'ALMACENISTA MUNICIPAL')]);
 *     $pdf->render()->Output('certificado_plan_anual_adquisicion_12.pdf', 'I');
 */
final class CertificadoPaaPdf extends DocumentPdf
{
    protected const float SIGNATURE_HEIGHT = 32.0;

    protected const bool SIGNATURES_AT_FOOT = true;

    /** Green, against the yellow of SolicitudPaaPdf. */
    protected const array TITLE_BAND = Palette::HEADER_TEXT;

    /**
     * @param  list<Signatory>  $signatories  who signs it, in order
     */
    public function __construct(
        Issuer $issuer,
        private readonly CertificadoPaa $certificate,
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
        $this->certifies();
        $this->products();
        $this->complement();
        $this->planData();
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
            'Número' => $this->certificate->number,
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
        $label = 38.0;
        $wide = $this->contentWidth() - $label;
        $half = $this->contentWidth() / 2 - $label;
        $start = $certificate->planStart.($certificate->contractingMonth === '' ? '' : " ({$certificate->contractingMonth})");

        // Its first rows go with the title; the last one, with the signatures.
        $this->sectionTitle('Datos del plan anual de adquisición', 30.0);
        $this->fieldRow([
            ['label' => 'Código del PAA', 'value' => $certificate->planCode, 'labelWidth' => $label, 'valueWidth' => $half],
            ['label' => 'Fecha de creación', 'value' => $certificate->planRegisteredOn, 'labelWidth' => $label, 'valueWidth' => $half],
        ]);
        $this->fieldRow([['label' => 'Descripción', 'value' => trim($certificate->planDescription), 'labelWidth' => $label, 'valueWidth' => $wide]]);
        $this->fieldRow([
            ['label' => 'Modalidad selección', 'value' => $certificate->procurementMethod, 'labelWidth' => $label, 'valueWidth' => $half],
            ['label' => 'Fuente', 'value' => $certificate->fundingSource, 'labelWidth' => $label, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Fecha estimada de inicio', 'value' => $start, 'labelWidth' => $label, 'valueWidth' => $half],
            ['label' => 'Duración estimada', 'value' => $certificate->duration, 'labelWidth' => $label, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Valor total estimado', 'value' => $this->money($certificate->planTotal), 'labelWidth' => $label, 'valueWidth' => $half, 'align' => 'R'],
            ['label' => 'Valor en la vigencia', 'value' => $this->money($certificate->planValue), 'labelWidth' => $label, 'valueWidth' => $half, 'align' => 'R'],
        ]);
        $this->fieldRow([
            ['label' => 'Vigencias futuras', 'value' => $certificate->futureYears, 'labelWidth' => $label, 'valueWidth' => $half],
            ['label' => 'Estado vig. futuras', 'value' => $certificate->futureStatus, 'labelWidth' => $label, 'valueWidth' => $half],
        ]);
        $this->fieldRow([['label' => 'Códigos UNSPSC', 'value' => implode(', ', $certificate->planCodes), 'labelWidth' => $label, 'valueWidth' => $wide]]);
        $this->fieldRow(
            [['label' => 'Responsable', 'value' => $certificate->responsible, 'labelWidth' => $label, 'valueWidth' => $wide]],
            $this->signaturesHeight(count($this->signatories)),
        );
    }

    /** Only when the request had it, so the other certificates stay as they were. */
    private function complement(): void
    {
        if ($this->certificate->complement !== '') {
            $this->textBox('Información complementaria', $this->certificate->complement);
        }
    }

    private function certifies(): void
    {
        $this->textBox('Certifica', $this->certificate->statement());
        $this->summaryBoxes([
            ['label' => 'PAA', 'value' => "{$this->certificate->planCode} de {$this->certificate->fiscalYear}", 'align' => 'C'],
            ['label' => 'Valor certificado', 'value' => $this->money($this->certificate->requestedValue), 'align' => 'C', 'emphasis' => true],
        ]);
    }

    private function textBox(string $title, string $text): void
    {
        $this->SetFont('helvetica', '', 7.5);
        $height = max(6.0, $this->linesHeight($this->getNumLines($text, $this->contentWidth()), 7.5));
        $this->sectionTitle($title, $height);

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::STRIPE);
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', '', 7.5);
        $this->MultiCell($this->contentWidth(), $height, $text, 1, 'L', true, 1, null, null, true, 0, false, true, $height, 'M');
        $this->Ln(2);
    }

    private function products(): void
    {
        $this->sectionTitle('Códigos UNSPSC certificados');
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
        );
    }
}
