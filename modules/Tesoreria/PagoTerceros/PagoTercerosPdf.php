<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * El comprobante del pago en PDF, de lo guardado: el tercero, el periodo, con
 * qué se pagó, cuánto por cada concepto, de cuáles documentos y las firmas. Uno
 * anulado lleva la marca de agua. Firman los de "Firmas pdf"; si no hay, queda
 * el espacio para firmar a mano.
 */
final class PagoTercerosPdf extends DocumentPdf
{
    private const float LABEL_WIDTH = 30.0;

    /**
     * @param  string  $watermark  la imagen de los anulados
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        Issuer $issuer,
        private readonly PagoTercerosDetail $payment,
        private readonly string $valueInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Pago de recaudo a terceros '.$payment->number);
        $this->SetSubject('Pago de recaudo a terceros');
    }

    public function render(): self
    {
        $payment = $this->payment;
        $signatures = $this->signaturesHeight(count($this->signatories));

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Estado', 'value' => mb_strtoupper($payment->statusLabel()), 'align' => 'C'],
            ['label' => 'Liquidado', 'value' => $this->money($payment->linesTotal()), 'width' => 45.0, 'align' => 'R'],
            ['label' => 'Ajuste a miles', 'value' => $this->money($payment->isComplete() ? $payment->difference() : 0.0), 'width' => 40.0, 'align' => 'R'],
            ['label' => 'Valor pagado', 'value' => $this->money($payment->value), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->field('Tercero', trim($payment->thirdParty.' - '.$payment->thirdPartyName, ' -'));
        if ($payment->period->from !== '') {
            $this->field('Periodo', 'Del '.self::shortDate($payment->period->from).' al '.self::shortDate($payment->period->to));
        }
        $this->field('Forma de pago', implode(' · ', array_filter([
            $payment->paymentLabel().($payment->document === '' ? '' : ' '.$payment->document),
            trim($payment->payer.' '.$payment->accountNumber),
        ])));
        $this->field('Concepto', $payment->concept);
        $this->field('Son', mb_strtoupper($this->valueInWords));
        $this->Ln(2);

        $concepts = PagoLinea::byConcept($payment->lines);
        $hasDocuments = array_filter($payment->lines, static fn (PagoLinea $line): bool => $line->sourceLabel() !== '') !== [];
        $this->conceptsTable($concepts, $hasDocuments ? 0.0 : $signatures);
        if ($hasDocuments) {
            $this->Ln(2);
            $this->documentsTable($signatures);
        }
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Pago de recaudo a terceros';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->payment->number,
            'Fecha' => $this->payment->date,
            'Vigencia' => substr($this->payment->date, 0, 4),
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->payment->isActive() || ! is_file($this->watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($this->watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }

    private function field(string $label, string $value): void
    {
        $this->fieldRow([['label' => $label, 'value' => $value, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $this->contentWidth() - self::LABEL_WIDTH]]);
    }

    /**
     * @param  list<array{kind: string, code: string, name: string, destination_label: string, total: float, lines: list<array<string, mixed>>}>  $concepts
     */
    private function conceptsTable(array $concepts, float $keepAfter): void
    {
        $this->sectionTitle('Lo que se paga');
        $this->table(
            [
                ['label' => 'Tipo', 'width' => 22.0, 'align' => 'L'],
                ['label' => 'Concepto', 'width' => $this->contentWidth() - 87.0, 'align' => 'L'],
                ['label' => 'Destino', 'width' => 30.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 35.0, 'align' => 'R'],
            ],
            array_map(fn (array $concept): array => [ConceptoPago::KINDS[$concept['kind']] ?? $concept['kind'], trim($concept['code'].' - '.$concept['name'], ' -'), $concept['destination_label'], $this->money($concept['total'])], $concepts),
            ['label' => 'Total liquidado', 'values' => [$this->money($this->payment->linesTotal())]],
            keepAfter: $keepAfter,
        );
    }

    private function documentsTable(float $keepAfter): void
    {
        $this->sectionTitle('Documentos en que se retuvo o se recaudó');
        $this->table(
            [
                ['label' => 'Concepto', 'width' => $this->contentWidth() - 135.0, 'align' => 'L'],
                ['label' => 'Documento', 'width' => 62.0, 'align' => 'L'],
                ['label' => 'C. costo', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Cuenta', 'width' => 25.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 32.0, 'align' => 'R'],
            ],
            array_map(fn (PagoLinea $line): array => [$line->concept->kind.' '.$line->concept->code, $line->sourceLabel(), $line->costCenter, $line->account, $this->money($line->value)], $this->payment->lines),
            ['label' => 'Total', 'values' => [$this->money($this->payment->linesTotal())]],
            keepAfter: $keepAfter,
        );
    }

    private static function shortDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
