<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Pdf\TitleCase;

/**
 * El PDF de una reversión: la liquidación con su detalle, por qué se reversó y
 * el comprobante que la reversa. Firman los de "Firmas pdf"; sin ellos queda el
 * espacio para firmar a mano.
 *
 *     $pdf = new ReversionPdf($issuer, $type, $reversal, 'MIL PESOS M/CTE', Branding::logoPath(), 'jdoe', '10.0.0.1', $signatories);
 *     $pdf->render()->Output('reversion_7.pdf', 'I');
 */
final class ReversionPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 35.0;

    private const float ENTRY_AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 34.0;

    /**
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        Issuer $issuer,
        private readonly TipoLiquidacion $type,
        private readonly Reversion $reversal,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Reversión de liquidación '.$reversal->liquidation->number);
        $this->SetSubject($type->title());
    }

    public function render(): self
    {
        $liquidation = $this->reversal->liquidation;
        $width = $this->contentWidth();
        $wide = fn (string $label, string $value): array => [
            ['label' => $label, 'value' => $value !== '' ? $value : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ];
        $signaturesHeight = $this->signaturesHeight(count($this->signatories));
        $entries = $this->reversal->accountingEntries;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Tercero', 'value' => $liquidation->thirdPartyName !== '' ? mb_convert_case($liquidation->thirdPartyName, MB_CASE_TITLE) : '-'],
            ['label' => 'C.C. o NIT', 'value' => $liquidation->thirdParty !== '' ? $liquidation->thirdParty : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Fecha liquidación', 'value' => self::shortDate($liquidation->date), 'width' => 34.0, 'align' => 'C'],
            ['label' => 'Valor reversado', 'value' => $this->money($liquidation->value), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow($wide('Motivo de la reversión', $this->reversal->concept));
        $this->fieldRow($wide('Concepto liquidación', $liquidation->concept));
        $this->fieldRow($wide('Son', mb_strtoupper($this->amountInWords)), $signaturesHeight);
        $this->Ln(2);

        $this->sectionTitle('Detalle de la liquidación reversada');
        $this->table(
            [
                ['label' => 'Código', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 22.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [$line['code'], $line['name'], $this->money($line['value'])], $this->reversal->lines),
            ['label' => 'Total', 'values' => [$this->money((float) array_sum(array_column($this->reversal->lines, 'value')))]],
            keepAfter: $entries === [] ? $signaturesHeight : 0.0,
        );
        if ($entries !== []) {
            $this->sectionTitle('Asiento de la reversión (comprobante '.$this->type->reversalVoucherType().' - '.$liquidation->number.')');
            $this->table(
                [
                    ['label' => 'Cuenta', 'width' => 24.0, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => 50.0, 'align' => 'L'],
                    ['label' => 'Detalle', 'width' => $width - 74.0 - 2 * self::ENTRY_AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Débito', 'width' => self::ENTRY_AMOUNT_WIDTH, 'align' => 'R'],
                    ['label' => 'Crédito', 'width' => self::ENTRY_AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $entry): array => [
                    $entry['account'],
                    TitleCase::fromUpperCase($entry['name']),
                    $entry['detail'],
                    $this->money($entry['debit']),
                    $this->money($entry['credit']),
                ], $entries),
                ['label' => 'TOTALES', 'values' => [$this->money($this->reversal->debitTotal()), $this->money($this->reversal->creditTotal())]],
                keepAfter: $signaturesHeight,
            );
        }
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->type->title();
    }

    protected function headerFields(): array
    {
        return [
            'Liquidación' => (string) $this->reversal->liquidation->number,
            'Reversada' => self::shortDate($this->reversal->date),
        ];
    }

    private static function shortDate(string $date): string
    {
        return (string) preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/', '$3/$2/$1', $date);
    }
}
