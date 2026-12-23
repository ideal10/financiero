<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;
use DateTimeInterface;

/**
 * Lo que comparten los documentos impresos de Planeación (inscripción,
 * solicitud y certificado de proyecto): el sello de anulado, quién lo hizo, el
 * texto que declara y el cierre con la fecha y las firmas.
 */
abstract class DocumentoPlaneacionPdf extends DocumentPdf
{
    private const array MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    private const float ALTO_CIERRE = 9.0;

    public function __construct(
        Issuer $issuer,
        ?string $logoPath,
        string $printedBy,
        string $ipAddress,
        private readonly string $hechoPor,
        private readonly ?string $selloAnulado,
        private readonly bool $anulado,
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([
            $this->hechoPor !== '' ? 'Hecho por: '.$this->hechoPor : '',
            ...parent::footerPeople(),
        ]));
    }

    protected function decoratePage(): void
    {
        if ($this->anulado && $this->selloAnulado !== null && is_file($this->selloAnulado)) {
            $this->SetAlpha(0.35);
            $this->Image($this->selloAnulado, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    /** El texto que declara el documento, en un recuadro. */
    protected function declaracion(string $texto): void
    {
        $this->SetFont('helvetica', '', 8.5);
        $alto = $this->linesHeight($this->getNumLines($texto, $this->contentWidth()), 8.5) + 1;
        $this->keepSpace($alto);
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::STRIPE);
        $this->SetTextColor(...Palette::TEXT);
        $this->MultiCell($this->contentWidth(), $alto, $texto, 1, 'L', true, 1, null, null, true, 0, false, true, $alto, 'M');
        $this->Ln(2.5);
    }

    /** Una fila con un solo dato, del ancho de la página. */
    protected function dato(string $nombre, string $valor, string $align = 'L'): void
    {
        $this->fieldRow([['label' => $nombre, 'value' => $valor, 'labelWidth' => 32.0, 'valueWidth' => $this->contentWidth() - 32.0, 'align' => $align]]);
    }

    /** Lo que debe caber después de la última tabla, para que la firma no quede sola. */
    protected function altoCierre(int $firmantes): float
    {
        return self::ALTO_CIERRE + $this->signaturesHeight($firmantes);
    }

    /**
     * "Se firma a los … días" y las firmas; una tarjeta en blanco si nadie firma.
     *
     * @param  list<Signatory>  $firmantes
     */
    protected function cierre(DateTimeInterface $fecha, array $firmantes): void
    {
        $this->keepSpace($this->altoCierre(count($firmantes)));
        $this->Ln(2);
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', '', 8.5);
        $this->Cell(0, 5, sprintf('Se firma a los %s días del mes de %s del %s,', $fecha->format('d'), self::MESES[(int) $fecha->format('n') - 1], $fecha->format('Y')), 0, 1, 'L');
        $this->signatures($firmantes);
    }
}
