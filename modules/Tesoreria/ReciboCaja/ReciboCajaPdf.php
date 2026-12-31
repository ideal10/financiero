<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Pdf\TitleCase;
use Modules\Tesoreria\CambioBanco\TipoRecibo;

/**
 * El recibo oficial de caja que se le entrega al contribuyente: de quién se
 * recibió, cuánto y en letras, por qué concepto y liquidación, cómo entró el
 * dinero, los ingresos y las firmas de "Firmas pdf". Uno anulado o reversado
 * lleva marca de agua.
 *
 * El anterior (teso-pdfrecaja01.php) se armaba con los datos que enviaba el
 * navegador: cualquiera podía imprimir uno con otro valor u otro nombre.
 */
final class ReciboCajaPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 38.0;

    private const float LABEL_WIDTH = 32.0;

    /**
     * @param  string  $amountInWords  el total en letras
     * @param  array<string, string>  $watermarks  estado (N, R) => la imagen que lleva
     * @param  list<Signatory>  $signatories  de "Firmas pdf"; sin ellos queda el espacio para firmar
     */
    public function __construct(
        Issuer $issuer,
        private readonly ReciboCajaDetail $receipt,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Recibo de caja '.$receipt->number);
        $this->SetSubject('Recibo oficial de caja');
    }

    public function render(): self
    {
        $receipt = $this->receipt;
        $width = $this->contentWidth();
        $half = ($width - 2 * self::LABEL_WIDTH) / 2;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Recibimos de', 'value' => trim($receipt->thirdPartyName) !== '' ? $receipt->thirdPartyName : '-'],
            ['label' => 'C.C. o NIT', 'value' => $receipt->thirdParty !== '' ? $receipt->thirdParty : '-', 'width' => 36.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => ReciboCajaDetail::statusLabel($receipt->status), 'width' => 26.0, 'align' => 'C'],
            ['label' => 'Valor recibido', 'value' => $this->money($receipt->total()), 'width' => 44.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->field('La suma de', mb_strtoupper($this->amountInWords));
        $this->field('Concepto', $receipt->concept);
        $this->fieldRow([
            ['label' => 'Recaudo', 'value' => TipoRecibo::labelOf($receipt->type), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => $receipt->isAgreement ? 'Acuerdo de pago' : 'Liquidación', 'value' => $receipt->settlement.$this->installment(), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->field('Forma de pago', $this->collectedIn());
        $this->Ln(2);
        if ($receipt->bankAccounts !== []) {
            $this->bankAccounts($width);
        }

        $this->sectionTitle('Detalle del recaudo');
        $this->table(
            [
                ['label' => 'Código', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 22.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (ReciboCajaLine $line): array => [$line->code, TitleCase::fromUpperCase($line->name), $this->money((float) $line->value)], $receipt->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($receipt->total())]],
            keepAfter: $this->signaturesHeight(count($this->signatories)),
        );
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Recibo oficial de caja';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->receipt->number,
            'Fecha' => implode('/', array_reverse(explode('-', $this->receipt->date))),
            'Vigencia' => $this->receipt->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->receipt->createdBy !== '' ? ['Elaboró: '.$this->receipt->createdBy] : []), ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        $watermark = $this->watermarks[$this->receipt->status] ?? '';
        if (! is_file($watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }

    /**
     * Las cuotas pagadas de un acuerdo, como en el PDF anterior. En el recibo
     * viene la siguiente (ReciboCajaRepository).
     */
    private function installment(): string
    {
        $paid = $this->receipt->isAgreement ? (int) $this->receipt->installment - 1 : 0;

        return $paid > 0 ? " · cuota {$paid} de {$this->receipt->installments}" : '';
    }

    private function bankAccounts(float $width): void
    {
        $this->sectionTitle('Cuentas en que se recibió');
        $this->table(
            [
                ['label' => 'Cuenta', 'width' => 70.0, 'align' => 'L'],
                ['label' => 'Banco', 'width' => $width - 70.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $account): array => [$account['label'], TitleCase::fromUpperCase($account['bank']), $this->money($account['value'])], $this->receipt->bankAccounts),
        );
        $this->Ln(2);
    }

    private function collectedIn(): string
    {
        $receipt = $this->receipt;
        if ($receipt->bankAccounts !== []) {
            return 'Banco · '.count($receipt->bankAccounts).' cuentas';
        }
        if ($receipt->mode !== ReciboCaja::BANK) {
            return implode(' · ', array_filter(['Efectivo', $receipt->cashBoxName]));
        }

        return implode(' · ', array_filter(['Banco', $receipt->bankAccountLabel !== '' ? $receipt->bankAccountLabel : $receipt->bankAccountNumber, TitleCase::fromUpperCase($receipt->bankName)]));
    }

    private function field(string $label, string $value): void
    {
        $this->fieldRow([['label' => $label, 'value' => $value, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $this->contentWidth() - self::LABEL_WIDTH]]);
    }
}
