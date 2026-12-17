<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\TrasladoBancario;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * The bank transfer PDF of the reflect screen, with the data of the legacy
 * teso-pdftraslados.php: the transfer's number, date and concept, each line
 * with its origin and destination (entity, cost center and bank account)
 * and value, the total and the total in words. An annulled or reversed
 * transfer carries its watermark.
 *
 *     $pdf = new TrasladoBancarioPdf($issuer, $transfer, 'MIL PESOS', Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('traslado.pdf', 'I');
 */
final class TrasladoBancarioPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    private const float AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 24.0;

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page
     */
    public function __construct(
        Issuer $issuer,
        private readonly TrasladoBancario $transfer,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Traslado bancario '.$transfer->number);
        $this->SetSubject('Traslado bancario');
    }

    public function render(): self
    {
        $transfer = $this->transfer;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Origen', 'value' => $transfer->originCode !== '' ? $transfer->originCode.' - '.$transfer->originName : '-'],
            ['label' => 'Movimiento', 'value' => $transfer->direction() !== '' ? $transfer->direction() : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $transfer->statusLabel() !== '' ? $transfer->statusLabel() : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Total', 'value' => $this->money($transfer->total()), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $transfer->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Son', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Detalle del traslado');
        $fixed = 18.0 + 24.0 + self::AMOUNT_WIDTH;
        $column = ($width - $fixed) / 6;
        $this->table(
            [
                ['label' => 'Tipo', 'width' => 18.0, 'align' => 'C'],
                ['label' => 'Transacción', 'width' => 24.0, 'align' => 'C'],
                ['label' => 'Origen', 'width' => $column, 'align' => 'L'],
                ['label' => 'CC origen', 'width' => $column, 'align' => 'L'],
                ['label' => 'Cuenta origen', 'width' => $column, 'align' => 'L'],
                ['label' => 'Destino', 'width' => $column, 'align' => 'L'],
                ['label' => 'CC destino', 'width' => $column, 'align' => 'L'],
                ['label' => 'Cuenta destino', 'width' => $column, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(function (TrasladoBancarioLine $line) use ($transfer): array {
                $row = $line->toArray($transfer->originCode, $transfer->originName);

                return [
                    (string) $row['type_label'],
                    (string) $row['transaction'],
                    (string) $row['origin'],
                    (string) $row['origin_cost_center'],
                    (string) $row['origin_bank'],
                    (string) $row['destination'],
                    (string) $row['destination_cost_center'],
                    (string) $row['destination_bank'],
                    $this->money($line->value),
                ];
            }, $transfer->lines),
            ['label' => 'Total', 'values' => [$this->money($transfer->total())]],
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Traslado bancario';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->transfer->number,
            'Fecha' => $this->transfer->date,
            'Estado' => $this->transfer->statusLabel(),
        ];
    }

    protected function decoratePage(): void
    {
        foreach ($this->watermarks as $watermark) {
            if (is_file($watermark)) {
                $this->SetAlpha(0.35);
                $this->Image($watermark, 15, 20, 250, 180, '', '', '', false, 300, '', false, false, 0);
                $this->SetAlpha(1);
            }
        }
    }
}
