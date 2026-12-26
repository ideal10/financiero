<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Pdf\TitleCase;

/**
 * El PDF de una nota bancaria, de lo guardado: el concepto, lo que el banco
 * cobró y abonó, los rubros que afectó, su comprobante y las firmas. Una nota
 * que no está activa lleva la razón y la marca de agua.
 */
final class NotaBancariaPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 26.0;

    /**
     * @param  list<array{rubro: string, rubro_name: string, source: string, source_name: string, value: float}>  $budget  los rubros completos, de RubroLiquidacion::budget()
     * @param  list<Signatory>  $signatories  sin ellos queda el espacio para firmar a mano
     * @param  string  $watermark  la imagen de las que no están activas
     */
    public function __construct(
        Issuer $issuer,
        private readonly NotaBancariaDetail $note,
        private readonly string $amountInWords,
        private readonly array $budget = [],
        private readonly array $signatories = [],
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Nota bancaria '.$note->number);
        $this->SetSubject('Notas bancarias');
    }

    public function render(): self
    {
        $note = $this->note;
        $width = $this->contentWidth();
        $signaturesHeight = $this->signaturesHeight(count($this->signatories));
        $wide = static fn (string $label, string $value): array => [
            ['label' => $label, 'value' => $value !== '' ? $value : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ];

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Estado', 'value' => mb_strtoupper($note->statusLabel()), 'align' => 'C'],
            ['label' => 'Cobrado por el banco', 'value' => $this->money($note->expenses()), 'width' => 45.0, 'align' => 'R'],
            ['label' => 'Abonado por el banco', 'value' => $this->money($note->incomes()), 'width' => 45.0, 'align' => 'R'],
            ['label' => 'Valor de la nota', 'value' => $this->money($note->total()), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow($wide('Concepto', $note->concept));
        if ($note->annulment !== null && ! $note->isActive()) {
            $this->fieldRow($wide('Anulación', self::shortDate($note->annulment['date']).' - '.$note->annulment['user'].': '.$note->annulment['reason']));
        }
        $this->fieldRow($wide('Son', mb_strtoupper($this->amountInWords)), $signaturesHeight);
        $this->Ln(2);

        $this->sectionTitle('Movimientos');
        $this->table(
            [
                ['label' => 'Doc. banco', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Cuenta bancaria', 'width' => 56.0, 'align' => 'L'],
                ['label' => 'Gasto o ingreso', 'width' => $width - 92.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'CC', 'width' => 12.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['document'],
                trim($line['bank_account'].' '.$line['bank_name']),
                trim("{$line['charge_type']} - {$line['charge']} {$line['charge_name']}", ' -'),
                $line['cost_center'],
                $this->money($line['value']),
            ], $note->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($note->total())]],
            keepAfter: $this->budget === [] && $note->accountingEntries === [] ? $signaturesHeight : 0.0,
        );

        if ($this->budget !== []) {
            $this->Ln(2);
            $this->sectionTitle('Afectación presupuestal');
            $this->table(
                [
                    ['label' => 'Rubro', 'width' => 62.0, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => 50.0, 'align' => 'L'],
                    ['label' => 'Fuente', 'width' => $width - 112.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $line): array => [
                    $line['rubro'], TitleCase::fromUpperCase($line['rubro_name']), trim($line['source'].' '.$line['source_name']), $this->money($line['value']),
                ], $this->budget),
                ['label' => 'TOTAL', 'values' => [$this->money((float) array_sum(array_column($this->budget, 'value')))]],
                keepAfter: $note->accountingEntries === [] ? $signaturesHeight : 0.0,
            );
        }

        if ($note->accountingEntries !== []) {
            $this->Ln(2);
            $this->sectionTitle('Comprobante contable ('.NotaBancariaRecorder::VOUCHER_TYPE.' - '.$note->number.')');
            $this->table(
                [
                    ['label' => 'Cuenta', 'width' => 24.0, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => $width - 66.0 - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Detalle', 'width' => 42.0, 'align' => 'L'],
                    ['label' => 'Débito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                    ['label' => 'Crédito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $entry): array => [
                    $entry['account'], TitleCase::fromUpperCase($entry['name']), $entry['detail'], $this->money($entry['debit']), $this->money($entry['credit']),
                ], $note->accountingEntries),
                ['label' => 'TOTALES', 'values' => [$this->money($note->debitTotal()), $this->money($note->creditTotal())]],
                keepAfter: $signaturesHeight,
            );
        }
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Nota bancaria';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->note->number,
            'Fecha' => self::shortDate($this->note->date),
            'Vigencia' => $this->note->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->note->createdBy !== '' ? ['Hecho por: '.$this->note->createdBy] : []), ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        if ($this->note->isActive() || ! is_file($this->watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($this->watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }

    private static function shortDate(string $date): string
    {
        return (string) preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/', '$3/$2/$1', $date);
    }
}
