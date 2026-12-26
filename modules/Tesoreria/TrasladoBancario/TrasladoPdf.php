<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * El comprobante de un traslado bancario en PDF, de lo guardado: el concepto, de
 * qué cuenta a cuál, el total en letras, la discriminación contable (el neto de
 * cada cuenta) y las firmas. Uno anulado o reversado lleva su marca de agua.
 */
final class TrasladoPdf extends DocumentPdf
{
    private const float LABEL_WIDTH = 28.0;

    private const float AMOUNT_WIDTH = 32.0;

    /**
     * @param  string  $createdBy  el nombre de quien lo registró
     * @param  list<Signatory>  $signatories
     * @param  string  $watermark  la imagen de su estado, vacía si está activo
     */
    public function __construct(
        Issuer $issuer,
        private readonly TrasladoDetail $transfer,
        private readonly string $amountInWords,
        private readonly string $createdBy = '',
        private readonly array $signatories = [],
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Traslado bancario '.$transfer->number);
        $this->SetSubject('Traslado bancario');
    }

    public function render(): self
    {
        $transfer = $this->transfer;
        $signatures = $this->signaturesHeight(count($this->signatories));

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Movimiento', 'value' => $transfer->movement],
            ['label' => 'Estado', 'value' => mb_strtoupper($transfer->statusLabel()), 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($transfer->total()), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->field('Concepto', $transfer->concept);
        $this->field('Son', mb_strtoupper($this->amountInWords));
        if ($transfer->counterpart !== '') {
            $this->field('Otra entidad', 'Traslado '.$transfer->counterpart);
        }
        if ($transfer->reversal !== null) {
            $this->field('Reversado', $transfer->reversal['date'].' - '.$transfer->reversal['concept']);
        }
        if ($this->createdBy !== '') {
            $this->field('Elaboró', $this->createdBy);
        }
        $this->Ln(2);

        $this->lines($transfer->accountingEntries === [] ? $signatures : 0.0);
        $this->accounting($signatures);
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Comprobante de traslado bancario';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->transfer->number,
            'Fecha' => $this->transfer->date,
            'Vigencia' => $this->transfer->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        if (! is_file($this->watermark)) {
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

    private function lines(float $keepAfter): void
    {
        $side = static fn (array $bank): string => $bank['number'].' '.$bank['holder_name']."\nCC ".trim($bank['cost_center'].' - '.$bank['cost_center_name'], ' -');
        $width = ($this->contentWidth() - 26.0 - 24.0 - self::AMOUNT_WIDTH) / 2;

        $this->sectionTitle('Detalle');
        $this->table(
            [
                ['label' => 'N.º transacción', 'width' => 26.0, 'align' => 'L'],
                ['label' => 'Cuenta de origen', 'width' => $width, 'align' => 'L'],
                ['label' => 'Cuenta de destino', 'width' => $width, 'align' => 'L'],
                ['label' => 'Fondos', 'width' => 24.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['transaction'],
                $side($line['origin']),
                $side($line['destination']),
                trim($line['funds_label'].' '.$line['returns']),
                $this->money($line['value']),
            ], $this->transfer->lines),
            ['label' => 'Total', 'values' => [$this->money($this->transfer->total())]],
            keepAfter: $keepAfter,
        );
    }

    private function accounting(float $keepAfter): void
    {
        $balances = $this->transfer->accountBalances();
        if ($balances === []) {
            return;
        }
        $width = $this->contentWidth() - 26.0 - 2 * self::AMOUNT_WIDTH;

        $this->sectionTitle('Discriminación contable');
        $this->table(
            [
                ['label' => 'Cuenta', 'width' => 26.0, 'align' => 'L'],
                ['label' => 'Nombre', 'width' => $width * 0.45, 'align' => 'L'],
                ['label' => 'Detalle', 'width' => $width * 0.55, 'align' => 'L'],
                ['label' => 'Débito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ['label' => 'Crédito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $balance): array => [$balance['account'], $balance['name'], $balance['detail'], $this->money($balance['debit']), $this->money($balance['credit'])], $balances),
            ['label' => 'Total', 'values' => [$this->money(array_sum(array_column($balances, 'debit'))), $this->money(array_sum(array_column($balances, 'credit')))]],
            keepAfter: $keepAfter,
        );
    }
}
