<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The bank note PDF, what teso-notasbancariaspdf_new.php printed (number,
 * date, year, concept, the lines with cost center, bank document, bank
 * account, charge and value, and the signers of document 20) on the shared
 * document layout, now with the total and the voucher. A note that is not
 * active carries a watermark (the legacy page marked only reversed ones).
 */
final class NotaBancariaPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 26.0;

    /**
     * @param  list<Signatory>  $signatories
     * @param  list<string>  $watermarks  images laid faintly over every page of a note that is not active
     */
    public function __construct(
        Issuer $issuer,
        private readonly NotaBancariaDetail $note,
        private readonly array $signatories,
        private readonly string $madeBy,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Nota bancaria '.$note->number);
        $this->SetSubject('Notas bancarias');
    }

    public function render(): self
    {
        $note = $this->note;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Tipo de movimiento', 'value' => $note->movementType, 'width' => 34.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $note->statusLabel(), 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Valor total', 'value' => $this->money($note->total()), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $note->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        if ($note->annulment !== null && ! $note->isActive()) {
            $this->fieldRow([
                ['label' => 'Anulación', 'value' => self::displayDate($note->annulment['date']).' - '.$note->annulment['reason'], 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
            ]);
        }
        $this->Ln(2);

        $this->sectionTitle('Detalle');
        $this->table(
            [
                ['label' => 'CC', 'width' => 12.0, 'align' => 'C'],
                ['label' => 'Doc. banco', 'width' => 26.0, 'align' => 'L'],
                ['label' => 'Cuenta bancaria', 'width' => 56.0, 'align' => 'L'],
                ['label' => 'Gasto bancario', 'width' => $width - 94.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['cost_center'],
                $line['document'],
                trim($line['bank_account'].' '.$line['bank_name']),
                "{$line['charge_type']}-{$line['charge']}-{$line['charge_name']}",
                $this->money($line['value']),
            ], $note->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($note->total())]],
        );

        if ($note->entries !== []) {
            $this->Ln(2);
            $this->sectionTitle('Comprobante contable');
            $this->table(
                [
                    ['label' => 'Cuenta', 'width' => 24.0, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => $width - 60.0 - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Tercero', 'width' => 24.0, 'align' => 'L'],
                    ['label' => 'CC', 'width' => 12.0, 'align' => 'C'],
                    ['label' => 'Débito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                    ['label' => 'Crédito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $entry): array => [
                    $entry['account'], $entry['name'], $entry['third_party'], $entry['cost_center'], $this->money($entry['debit']), $this->money($entry['credit']),
                ], $note->entries),
                ['label' => 'TOTAL', 'values' => [$this->money(array_sum(array_column($note->entries, 'debit'))), $this->money(array_sum(array_column($note->entries, 'credit')))]],
                keepAfter: $this->signatories === [] ? 0.0 : $this->signaturesHeight(count($this->signatories)),
            );
        }

        if ($this->signatories !== []) {
            $this->signatures($this->signatories);
        }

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
            'Fecha' => self::displayDate($this->note->date),
            'Vigencia' => $this->note->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->madeBy !== '' ? ['Hecho por: '.$this->madeBy] : []), ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        if ($this->note->isActive()) {
            return;
        }
        foreach ($this->watermarks as $watermark) {
            if (is_file($watermark)) {
                $this->SetAlpha(0.35);
                $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
                $this->SetAlpha(1);
            }
        }
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
