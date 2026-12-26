<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * El cierre de caja en PDF: lo contado contra lo recaudado, el recaudo por
 * ingreso, los recibos del día y los anulados, como pdfcierrecaja.php, pero de
 * lo guardado (aquel imprimía lo que mandaba el navegador). Un cierre anulado
 * lleva la marca de agua.
 *
 * Firman los de "Firmas pdf"; si no hay, la firma sale en blanco.
 */
final class CierreCajaPdf extends DocumentPdf
{
    private const float LABEL_WIDTH = 32.0;

    /**
     * @param  string  $watermark  la imagen de los anulados
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        Issuer $issuer,
        private readonly CierreCajaDetail $closing,
        private readonly RecaudoDia $day,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Cierre de caja '.$closing->number);
        $this->SetSubject('Cierre de caja');
    }

    public function render(): self
    {
        $closing = $this->closing;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Recibos', 'value' => $this->day->firstReceipt === null ? '—' : $this->day->firstReceipt.' al '.$this->day->lastReceipt, 'align' => 'C'],
            ['label' => 'Estado', 'value' => mb_strtoupper($closing->statusLabel()), 'width' => 30.0, 'align' => 'C'],
            ['label' => 'Diferencia', 'value' => $this->money($closing->difference()), 'width' => 42.0, 'align' => 'R'],
            ['label' => 'Total recaudado', 'value' => $this->money($closing->collected), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->wideField('Elaboró', $closing->user !== '' ? $closing->user : '—');
        if ($closing->observation !== '') {
            $this->wideField('Observación', $closing->observation);
        }
        if ($closing->isOutdatedBy($this->day)) {
            $this->wideField('Aviso', 'Los recibos de este día suman hoy '.$this->money($this->day->total()).': cambiaron después del cierre.');
        }
        $this->Ln(2);

        $this->countTable($width);
        $this->incomeTable($width);
        $this->receiptTable($width);
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Cierre de caja';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->closing->number,
            'Día cerrado' => $this->closing->date,
            'Hecho el' => $this->closing->recordedOn,
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->closing->isActive() || ! is_file($this->watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($this->watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }

    private function wideField(string $label, string $value): void
    {
        $this->fieldRow([['label' => $label, 'value' => $value, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $this->contentWidth() - self::LABEL_WIDTH]]);
    }

    private function countTable(float $width): void
    {
        $closing = $this->closing;
        $row = fn (string $name, float $counted, float $collected): array => [$name, $this->money($counted), $this->money($collected), $this->money(round($counted - $collected, 2))];

        $this->sectionTitle('Lo contado y lo recaudado');
        $this->table(
            [
                ['label' => 'Concepto', 'width' => $width - 120.0, 'align' => 'L'],
                ['label' => 'Contado', 'width' => 40.0, 'align' => 'R'],
                ['label' => 'Recaudado', 'width' => 40.0, 'align' => 'R'],
                ['label' => 'Diferencia', 'width' => 40.0, 'align' => 'R'],
            ],
            [
                ['Billetes', $this->money($closing->bills), '', ''],
                ['Monedas', $this->money($closing->coins), '', ''],
                ['Cheques', $this->money($closing->checks), '', ''],
                ['cells' => $row('Total en caja', $closing->countedCash(), $closing->cash), 'kind' => 'bold'],
                ['cells' => $row('Consignaciones (bancos)', $closing->deposits, $closing->bank), 'kind' => 'bold'],
            ],
            ['label' => 'Total', 'values' => array_slice($row('', $closing->counted(), $closing->collected), 1)],
        );
        $this->Ln(3);
    }

    private function incomeTable(float $width): void
    {
        $closing = $this->closing;
        $this->sectionTitle('Recaudo por ingreso');
        $this->fieldRow([
            ['label' => 'Predial', 'value' => $this->money($closing->propertyTax), 'labelWidth' => 20.0, 'valueWidth' => 38.0, 'align' => 'R'],
            ['label' => 'Industria y comercio', 'value' => $this->money($closing->industry), 'labelWidth' => 36.0, 'valueWidth' => 38.0, 'align' => 'R'],
            ['label' => 'Otros', 'value' => $this->money($closing->other), 'labelWidth' => 20.0, 'valueWidth' => $width - 152.0, 'align' => 'R'],
        ]);
        $this->table(
            [
                ['label' => 'Código', 'width' => 25.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 65.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 40.0, 'align' => 'R'],
            ],
            array_map(fn (array $income): array => [$income['code'], $income['name'], $this->money($income['value'])], $closing->incomes),
            ['label' => 'Total', 'values' => [$this->money($closing->incomesTotal())]],
        );
        $this->Ln(3);
    }

    private function receiptTable(float $width): void
    {
        $row = fn (ReciboDia $receipt): array => [
            (string) $receipt->number,
            $receipt->settlement,
            $receipt->type,
            $receipt->concept.($receipt->isCounted ? '' : ' (pagado con abonos, no suma)'),
            $receipt->medium(),
            $this->money($receipt->value),
        ];
        $rows = array_map(fn (ReciboDia $receipt): array => ['cells' => $row($receipt), 'kind' => $receipt->isCounted ? '' : 'muted'], $this->day->receipts);
        if ($this->day->annulled !== []) {
            $rows[] = ['cells' => ['Recibos anulados (no suman)'], 'kind' => 'group'];
            foreach ($this->day->annulled as $receipt) {
                $rows[] = ['cells' => $row($receipt), 'kind' => 'muted'];
            }
        }

        $this->sectionTitle('Recibos del día');
        $this->table(
            [
                ['label' => 'Recibo', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Liquidación', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Tipo', 'width' => 33.0, 'align' => 'L'],
                ['label' => 'Concepto', 'width' => $width - 121.0, 'align' => 'L'],
                ['label' => 'Entró en', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => 35.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'Total', 'values' => [$this->money($this->day->total())]],
            keepAfter: $this->signaturesHeight(count($this->signatories)),
        );
    }
}
