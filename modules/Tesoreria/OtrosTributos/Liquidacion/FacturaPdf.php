<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/**
 * La factura de venta de la liquidación con lo que imprimía
 * otros-recaudos-factura-pdf.php. La cantidad siempre es 1, porque la
 * liquidación no la guarda. El IVA no sale en las filas sino en su total: es
 * el ingreso P08 o el que tenga la palabra IVA en el nombre (antes, esas tres
 * letras en cualquier parte).
 *
 * Firman los de "Firmas pdf"; si no hay, la firma sale en blanco.
 */
final class FacturaPdf extends DocumentPdf
{
    public const string TITLE = 'Factura de liquidación otros tributos';

    private const string TAX_INCOME = 'P08';

    /** La página vieja buscaba la resolución en columnas de `configbasica` que no existen, y siempre imprimía esta. */
    private const string DIAN_NOTE = 'Autoriza DIAN 18764015033052, Fecha: 2021-07-12, Prefijo MC, Factura 501 al 3000.';

    private const string LEGAL_NOTE = 'Esta factura de venta se asimila en todos sus efectos a una letra de cambio según los artículos 772, 773 y 774 del Código de Comercio.';

    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  string  $inWords  el total en letras
     * @param  array<string, string>  $watermarks  estado => imagen que cruza todas las páginas
     * @param  list<Signatory>  $signatories  de "Firmas pdf"; sin ellos queda el espacio para firmar a mano
     */
    public function __construct(
        Issuer $issuer,
        private readonly Liquidacion $settlement,
        private readonly FacturaCliente $customer,
        private readonly string $inWords,
        ?string $logoPath = null,
        private readonly string $createdBy = '',
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle(self::TITLE.' '.$settlement->number);
        $this->SetSubject(self::TITLE);
    }

    public static function isTax(LiquidacionLine $line): bool
    {
        return $line->income === self::TAX_INCOME || preg_match('/\biva\b/iu', $line->incomeName) === 1;
    }

    public function render(): self
    {
        $settlement = $this->settlement;
        $width = $this->contentWidth();
        $value = $width / 2 - self::LABEL_WIDTH;
        $pair = static fn (string $label, string $text, string $otherLabel, string $otherText): array => [
            ['label' => $label, 'value' => $text, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $value],
            ['label' => $otherLabel, 'value' => $otherText, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $value],
        ];
        $wide = static fn (string $label, string $text): array => [['label' => $label, 'value' => $text, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH]];

        $this->AddPage();
        $this->fieldRow($wide('Señor(es)', $settlement->thirdPartyName));
        $this->fieldRow($pair('Cédula / NIT', $this->customer->document, 'Forma de pago', 'Transferencia bancaria'));
        $this->fieldRow($pair('Dirección', $this->customer->address ?: 'No registrada', 'Teléfono', $this->customer->phone ?: 'No registrado'));
        $this->fieldRow($pair('Ciudad', $this->customer->city, 'Correo', $this->customer->email ?: 'No registrado'));
        $this->fieldRow($wide('Concepto', $settlement->concept));
        $this->Ln(2);

        $items = array_values(array_filter($settlement->lines, static fn (LiquidacionLine $line): bool => ! self::isTax($line)));
        $sum = static fn (array $lines): float => array_sum(array_map(static fn (LiquidacionLine $line): float => (float) $line->value, $lines));
        $subtotal = $sum($items);
        $total = $sum($settlement->lines);
        $rows = array_map(fn (LiquidacionLine $line): array => [$line->income, $line->incomeName, '1', $this->money((float) $line->value), $this->money((float) $line->value)], $items);
        $blank = static fn (string $label, string $amount): array => ['cells' => ['', $label, '', '', $amount], 'kind' => 'subtotal'];

        $this->sectionTitle('Detalle de conceptos facturados');
        $this->table(
            [
                ['label' => 'Código', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Descripción', 'width' => $width - 95.0, 'align' => 'L'],
                ['label' => 'Cant.', 'width' => 13.0, 'align' => 'C'],
                ['label' => 'V/Unitario', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'V/Total', 'width' => 31.0, 'align' => 'R'],
            ],
            [...$rows, $blank('Subtotal', $this->money($subtotal)), $blank('IVA', $this->money($total - $subtotal))],
            ['label' => 'TOTAL FACTURA', 'values' => [$this->money($total)]],
        );
        $this->fieldRow($wide('Son', mb_strtoupper($this->inWords)));
        $this->Ln(2);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', 'I', 6.5);
        $this->keepSpace(12 + $this->signaturesHeight(count($this->signatories)));
        foreach ([self::DIAN_NOTE, 'Liquidación de recaudo asociado No. '.$settlement->number, self::LEGAL_NOTE] as $note) {
            $this->MultiCell($width, 3.5, $note, 0, 'L');
        }
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return self::TITLE;
    }

    protected function headerFields(): array
    {
        return [
            'Factura' => $this->settlement->invoice === '' ? (string) $this->settlement->number : $this->settlement->invoice,
            'Fecha' => implode('/', array_reverse(explode('-', $this->settlement->date))),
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
}
