<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/**
 * States that a procurement plan entry is registered in the system, and
 * nothing else: it prints that it is not a certificate and reserves no
 * balance, so nobody takes it for CertificadoPaaPdf. An annulled entry
 * carries the voided stamp.
 *
 *     $pdf = new ConstanciaPaaPdf($issuer, $entry, '22/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1', 'assets/img/anulado.png', $signatories);
 *     $pdf->render()->Output('constancia_paa_12.pdf', 'I');
 */
final class ConstanciaPaaPdf extends DocumentPdf
{
    public const string DISCLAIMER = 'Esta constancia solo confirma que el plan anual de adquisiciones está creado en el sistema. No es un certificado ni reserva saldo.';

    protected const float SIGNATURE_HEIGHT = 32.0;

    protected const bool SIGNATURES_AT_FOOT = true;

    /**
     * @param  string  $issuedOn  d/m/Y
     * @param  list<Signatory>  $signatories  who signs it, in order
     */
    public function __construct(
        Issuer $issuer,
        private readonly Paa $entry,
        private readonly string $issuedOn,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly ?string $voidedStamp = null,
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Constancia de registro del PAA '.$entry->number);
        $this->SetSubject('Constancia de registro del plan anual de adquisiciones');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->sectionTitle('Hace constar');
        $this->paragraph($this->statement());
        $this->entryData();
        $this->paragraph(self::DISCLAIMER, 'B');
        $this->signatures($this->signatories, 'DATOS DE AUTORIZANTE');

        return $this;
    }

    public function statement(): string
    {
        return "Que en el plan anual de adquisiciones de la vigencia {$this->entry->fiscalYear} se encuentra "
            .($this->entry->isAnnulled() ? 'registrado y anulado' : 'creado')
            ." en el sistema el PAA número {$this->entry->number}, con fecha de creación ".self::date($this->entry->registeredOn).' y los siguientes datos:';
    }

    protected function documentTitle(): string
    {
        return 'Constancia de registro del plan anual de adquisiciones';
    }

    protected function headerFields(): array
    {
        return [
            'PAA No.' => $this->entry->number,
            'Fecha' => $this->issuedOn,
            'Vigencia' => $this->entry->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->entry->isAnnulled() && $this->voidedStamp !== null && is_file($this->voidedStamp)) {
            $this->SetAlpha(0.35);
            $this->Image($this->voidedStamp, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    private function entryData(): void
    {
        $entry = $this->entry;
        $label = 38.0;
        $width = $this->contentWidth();
        $half = $width / 2 - $label;

        $this->sectionTitle('Datos registrados');
        $this->fieldRow([['label' => 'Descripción', 'value' => $entry->description, 'labelWidth' => $label, 'valueWidth' => $width - $label]]);
        $this->fieldRow([
            ['label' => 'Modalidad selección', 'value' => $entry->methodName, 'labelWidth' => $label, 'valueWidth' => $half],
            ['label' => 'Fuente', 'value' => $entry->sourceName, 'labelWidth' => $label, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Fecha estimada de inicio', 'value' => self::date($entry->startDate), 'labelWidth' => $label, 'valueWidth' => $half, 'align' => 'C'],
            ['label' => 'Duración estimada', 'value' => $entry->duration(), 'labelWidth' => $label, 'valueWidth' => $half, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Valor total estimado', 'value' => $this->money($entry->total), 'labelWidth' => $label, 'valueWidth' => $half, 'align' => 'R'],
            ['label' => 'Valor en la vigencia', 'value' => $this->money($entry->currentYear), 'labelWidth' => $label, 'valueWidth' => $half, 'align' => 'R'],
        ]);
        $this->fieldRow([['label' => 'Responsable', 'value' => $entry->responsible, 'labelWidth' => $label, 'valueWidth' => $width - $label]]);
        $this->Ln(3);
    }

    private function paragraph(string $text, string $style = ''): void
    {
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', $style, 8.5);
        $this->MultiCell($this->contentWidth(), 0, $text, 0, 'L');
        $this->Ln(3);
    }

    private static function date(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
