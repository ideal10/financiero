<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/**
 * El PDF de la liquidación con lo que imprimía otros-recaudos-pdf.php: el
 * tercero, el concepto, los ingresos, la nota del recurso de reconsideración y
 * los dos desprendibles con el código de barras, para el banco y para
 * tesorería. Los desprendibles van juntos al pie; si no caben, en otra página.
 * Una anulada o reversada lleva su marca de agua.
 *
 * Firman los de "Firmas pdf"; si no hay, la firma sale en blanco.
 */
final class LiquidacionPdf extends DocumentPdf
{
    public const string TITLE = 'Liquidación de otros recaudos';

    private const string APPEAL_NOTE = 'Contra la presente liquidación procede el recurso de reconsideración dentro de los dos (2) meses siguientes a su notificación.';

    private const float SLIP_HEIGHT = 53.0;

    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  array<string, string>  $watermarks  estado => imagen que cruza todas las páginas
     * @param  list<Signatory>  $signatories  de "Firmas pdf"; sin ellos queda el espacio para firmar a mano
     */
    public function __construct(
        private readonly Issuer $entity,
        private readonly Liquidacion $settlement,
        private readonly CodigoBarras $paymentCode,
        ?string $logoPath = null,
        private readonly string $createdBy = '',
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($entity, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle(self::TITLE.' '.$settlement->number);
        $this->SetSubject(self::TITLE);
    }

    public function render(): self
    {
        $settlement = $this->settlement;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Nombre o razón social', 'value' => $settlement->thirdPartyName !== '' ? $settlement->thirdPartyName : '-'],
            ['label' => 'Cédula o NIT', 'value' => $settlement->thirdParty, 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Valor total', 'value' => $this->money((float) $settlement->total), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $settlement->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);
        $this->table(
            [
                ['label' => 'Código', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Descripción', 'width' => $width - 57.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 35.0, 'align' => 'R'],
            ],
            array_map(fn (LiquidacionLine $line): array => [$line->income, $line->incomeName, $this->money((float) $line->value)], $settlement->lines),
            ['label' => 'TOTAL', 'values' => [$this->money(array_sum(array_map(static fn (LiquidacionLine $line): float => (float) $line->value, $settlement->lines)))]],
            keepAfter: $this->signaturesHeight(count($this->signatories)) + 5,
        );
        $this->note(self::APPEAL_NOTE);
        $top = $this->GetY();
        $this->signatures($this->signatories);
        $this->SetY($top + $this->signaturesHeight(count($this->signatories)));

        $slips = 2 * self::SLIP_HEIGHT;
        $this->keepSpace($slips);
        $this->SetY($this->pageBottom() - $slips);
        $this->slip('Copia Banco');
        $this->slip('Copia Tesorería');

        return $this;
    }

    protected function documentTitle(): string
    {
        return self::TITLE;
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->settlement->number,
            'Fecha' => self::displayDate($this->settlement->date),
            'Estado' => Liquidacion::statusLabel($this->settlement->status, $this->settlement->receipt),
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->createdBy === '' ? [] : ['Hecho por: '.$this->createdBy]), ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        $watermark = $this->watermarks[$this->settlement->status] ?? null;
        if ($watermark !== null && is_file($watermark)) {
            $this->SetAlpha(0.35);
            $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    /**
     * Un desprendible de SLIP_HEIGHT, con la línea de corte arriba.
     */
    private function slip(string $copy): void
    {
        $top = $this->GetY();
        $width = $this->contentWidth();
        $date = self::displayDate($this->settlement->date);
        // TCPDF salta de página si algo pasa del margen; el desprendible ya tiene su espacio.
        $this->SetAutoPageBreak(false);

        $this->Line(self::MARGIN, $top + 1, self::MARGIN + $width, $top + 1, ['width' => 0.3, 'dash' => 3, 'color' => Palette::MUTED]);
        $this->SetLineStyle(['width' => 0.2, 'dash' => 0, 'color' => Palette::BORDER]);
        $this->SetXY(self::MARGIN, $top + 2.5);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8);
        $this->Cell($width * 0.75, 4, mb_strtoupper($this->entity->name).' - DIRECCIÓN DE IMPUESTOS MUNICIPALES - TESORERÍA MUNICIPAL', 0, 0, 'L', false, '', 1);
        $this->Cell($width * 0.25, 4, $copy, 0, 1, 'R');
        $this->SetY($top + 7.5);
        $this->summaryBoxes([
            ['label' => 'Cédula / NIT', 'value' => $this->settlement->thirdParty],
            ['label' => 'Fecha liquidación', 'value' => $date, 'width' => 34.0, 'align' => 'C'],
            ['label' => 'Liquidación No.', 'value' => (string) $this->settlement->number, 'width' => 32.0, 'align' => 'C'],
            ['label' => 'Páguese hasta', 'value' => $date, 'width' => 34.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money((float) $this->settlement->total), 'width' => 42.0, 'align' => 'R', 'emphasis' => true],
        ]);

        $this->SetTextColor(0, 0, 0);
        $this->write1DBarcode($this->paymentCode->data, 'C128', self::MARGIN, $top + 21, $width, 19, 0.3, ['align' => 'C', 'position' => 'C', 'border' => false, 'text' => false, 'fgcolor' => [0, 0, 0], 'bgcolor' => false], 'N');
        $this->SetXY(self::MARGIN, $top + 41);
        $this->SetFont('helvetica', '', 7.5);
        $this->Cell($width, 4, $this->paymentCode->text, 0, 1, 'C');
        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 6.5);
        $this->Cell($width, 4, 'Señor Cajero: Por favor no colocar el sello en el código de barras', 0, 1, 'C');

        $this->SetAutoPageBreak(true, 21);
        $this->SetXY(self::MARGIN, $top + self::SLIP_HEIGHT);
    }

    private function note(string $text): void
    {
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', '', 7);
        $this->MultiCell($this->contentWidth(), 4, $text, 0, 'L');
    }

    private static function displayDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
