<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/**
 * El certificado de retención en PDF, de lo guardado (certificadospdf.php
 * imprimía lo que mandaba el navegador). Uno anulado lleva la marca de agua.
 *
 * Firman los de "Firmas pdf"; si no hay, la firma sale en blanco.
 */
final class CertificadoRetencionPdf extends DocumentPdf
{
    /**
     * @param  string  $watermark  la imagen de los anulados
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        private readonly Issuer $entity,
        private readonly CertificadoRetencionDetail $certificate,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($entity, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle($certificate->request->type->title().' '.$certificate->number);
        $this->SetSubject($certificate->request->type->title());
    }

    public function render(): self
    {
        $certificate = $this->certificate;
        $request = $certificate->request;
        $width = $this->contentWidth();
        [$from, $until] = [self::shortDate($request->from), self::shortDate($request->until)];

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Año gravable', 'value' => $certificate->fiscalYear(), 'align' => 'C'],
            ['label' => 'Periodo', 'value' => "{$from} al {$until}", 'width' => 55.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => mb_strtoupper($certificate->statusLabel()), 'width' => 30.0, 'align' => 'C'],
            ['label' => 'Total retenido', 'value' => $this->money($certificate->withheld->total()), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->Ln(3);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 12);
        $this->Cell(0, 8, 'CERTIFICA:', 0, 1, 'C');
        $this->paragraph(
            "Que entre el {$from} y el {$until}, {$this->entity->name}, con NIT {$this->entity->taxId}, practicó a "
            ."{$certificate->thirdPartyName}, con NIT o documento {$certificate->identification()}, las siguientes retenciones"
            .($request->retention === 0 ? ':' : ' (el certificado es solo de la retención que se relaciona):'),
            9.5,
        );
        $this->Ln(3);

        $this->table(
            [
                ['label' => 'Código', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Retención', 'width' => $width - 110.0, 'align' => 'L'],
                ['label' => 'Pago sujeto a retención', 'width' => 45.0, 'align' => 'R'],
                ['label' => 'Valor retenido', 'width' => 45.0, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [$line['code'], $line['name'], $this->money($line['base']), $this->money($line['value'])], $certificate->withheld->byRetention()),
            ['label' => 'Total retenido', 'values' => [$this->money($certificate->withheld->total())]],
        );
        $this->Ln(2);
        foreach ($request->type->legends($this->entity->name, $certificate->city, $certificate->fiscalYear()) as $legend) {
            $this->paragraph($legend, 8.5);
            $this->Ln(1.5);
        }
        $this->paragraph('Se expide'.($certificate->city === '' ? '' : " en {$certificate->city}").' el '.self::shortDate($certificate->date).'.', 8.5);
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->certificate->request->type->title();
    }

    protected function headerFields(): array
    {
        return ['No.' => (string) $this->certificate->number, 'Fecha' => $this->certificate->date];
    }

    protected function decoratePage(): void
    {
        if ($this->certificate->isActive() || ! is_file($this->watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($this->watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }

    private function paragraph(string $text, float $fontSize): void
    {
        $this->SetFont('helvetica', '', $fontSize);
        $this->keepSpace($this->linesHeight($this->getNumLines($text, $this->contentWidth()), $fontSize));
        $this->SetTextColor(...Palette::TEXT);
        $this->MultiCell(0, 0, $text, 0, 'L');
    }

    private static function shortDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
