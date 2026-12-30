<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Certificado;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/** El certificado laboral en PDF, de lo guardado. Sin firmantes en "Firmas pdf", la firma sale en blanco. */
final class CertificadoLaboralPdf extends DocumentPdf
{
    private const float TEXTO = 10.5;

    /**
     * @param  list<Signatory>  $firmantes
     */
    public function __construct(
        private readonly Issuer $entidad,
        private readonly CertificadoLaboral $certificado,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $firmantes = [],
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Certificado laboral '.$certificado->numero);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->Ln(6);
        if ($this->certificado->dirigidoA !== '') {
            $this->parrafo('Dirigido a: '.$this->certificado->dirigidoA);
            $this->Ln(4);
        }
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', 'B', 11);
        $this->MultiCell(0, 0, mb_strtoupper($this->entidad->name).', CON NIT '.$this->entidad->taxId.',', 0, 'C');
        $this->Ln(2);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 13);
        $this->Cell(0, 8, 'CERTIFICA QUE:', 0, 1, 'C');
        $this->Ln(4);
        foreach ($this->certificado->parrafos() as $parrafo) {
            $this->parrafo($parrafo);
            $this->Ln(3);
        }
        if ($this->certificado->funciones !== []) {
            $this->parrafo($this->certificado->retiro === null ? 'En ese cargo desempeña estas funciones:' : 'En ese cargo desempeñó estas funciones:');
            $this->Ln(1.5);
            foreach ($this->certificado->funciones as $indice => $funcion) {
                $this->parrafo(($indice + 1).'. '.$funcion, 9.5);
                $this->Ln(0.5);
            }
            $this->Ln(3);
        }
        $this->keepSpace(10 + $this->signaturesHeight(count($this->firmantes)));
        $this->parrafo('Se expide el '.CertificadoLaboral::fechaLarga($this->certificado->fecha).'.');
        $this->signatures($this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Certificado laboral';
    }

    protected function headerFields(): array
    {
        return ['No.' => (string) $this->certificado->numero, 'Fecha' => $this->certificado->fecha];
    }

    private function parrafo(string $texto, float $letra = self::TEXTO): void
    {
        $this->SetFont('helvetica', '', $letra);
        $this->SetTextColor(...Palette::TEXT);
        $this->MultiCell(0, 0, $texto, 0, 'L');
    }
}
