<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/** El contrato de trabajo en PDF. Lo firman las dos partes, no los de "Firmas pdf". */
final class ContratoPdf extends DocumentPdf
{
    private const float LETRA = 10.0;

    public function __construct(Issuer $entidad, private readonly ContratoImpreso $contrato, ?string $logoPath = null, string $printedBy = '', string $ipAddress = '')
    {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Contrato laboral '.$contrato->numero);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->Ln(4);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 11);
        $this->MultiCell(0, 0, $this->contrato->titulo(), 0, 'C');
        $this->Ln(4);
        $this->parrafo($this->contrato->encabezado());
        foreach ($this->contrato->articulos() as $orden => $articulo) {
            $this->Ln(3);
            $this->keepSpace(16);
            $this->parrafo(trim($articulo['titulo'].' '.$articulo['texto']), 'ARTÍCULO '.($orden + 1).'.');
            foreach ($articulo['lista'] as $renglon) {
                $this->Ln(1);
                $this->SetX(self::MARGIN + 5);
                $this->parrafo($renglon);
            }
        }
        $this->signatures([
            new Signatory($this->contrato->representante, 'Representante legal', band: 'EL EMPLEADOR'),
            new Signatory($this->contrato->trabajador, $this->contrato->identificacion, band: 'EL TRABAJADOR'),
        ]);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Contrato laboral';
    }

    protected function headerFields(): array
    {
        return ['Contrato' => (string) $this->contrato->numero, 'Fecha' => $this->contrato->ingreso];
    }

    private function parrafo(string $texto, string $negrita = ''): void
    {
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', '', self::LETRA);
        $ancho = $this->getPageWidth() - self::MARGIN - $this->GetX();
        $html = ($negrita === '' ? '' : '<b>'.htmlspecialchars($negrita, ENT_QUOTES, 'UTF-8').'</b> ').nl2br(htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'));
        $this->writeHTMLCell($ancho, 0, $this->GetX(), $this->GetY(), $html, 0, 1, false, true, 'J');
    }
}
