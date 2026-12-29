<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use App\Pdf\Issuer;
use App\Pdf\IssuerHeading;
use TCPDF;

/**
 * The stamp stuck on the filed document, with the layout and size of
 * plan-acradicacionsello.php: number, date, time, the number as a Code 39
 * barcode, the entity and its NIT.
 */
final class SelloRadicacionPdf extends TCPDF
{
    public function __construct(private readonly Issuer $issuer, private readonly Radicacion $filing)
    {
        parent::__construct('P', 'mm', 'LETTER', true, 'UTF-8', false);
        $this->SetCreator('IDEAL.10');
        $this->SetTitle('Sello '.$filing->number);
        $this->setPrintHeader(false);
        $this->setPrintFooter(false);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->RoundedRect(10, 10, 60, 31, 2.5);
        $this->SetFont('helvetica', 'B', 9);
        $this->centered(10, 'N°: '.$this->filing->number);
        $this->centered(15, 'FECHA: '.EstadoRadicado::displayDate($this->filing->date));
        $this->centered(20, 'HORA: '.date('h:i:s a', (int) strtotime($this->filing->time)));
        $this->write1DBarcode((string) $this->filing->number, 'C39', 12, 25, 56, 7, 0.25, ['align' => 'C', 'fitwidth' => true, 'border' => false, 'text' => false], 'N');
        $this->SetFont('helvetica', 'B', 8);
        IssuerHeading::print($this, $this->issuer, 10, 31, 60, 5);
        $this->centered(35, $this->issuer->taxId);

        return $this;
    }

    private function centered(float $y, string $text): void
    {
        $this->SetXY(10, $y);
        $this->Cell(60, 5, $text, 0, 0, 'C', false, '', 1);
    }
}
