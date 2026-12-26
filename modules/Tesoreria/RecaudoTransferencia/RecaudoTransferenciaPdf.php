<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The "Comprobante de transferencia" of a transfer collection, on the shared
 * document layout. The legacy RecaudosController::pdf() printed it with the
 * same sections, and so does this one: the settlement, who paid it, the total,
 * how it was collected, the objective, the income lines, the budget breakdown
 * and the accounting breakdown, with the signers of the Firmas pdf
 * catalog or, without them, a "Recibido y sello" box. An annulled
 * (N) or reversed (R) collection carries its watermark.
 *
 * Kept from the legacy PDF: the budget breakdown's total line is the
 * collection's total, not the sum of its rows (a budget row carries the
 * line's whole value, so a line of an income with several budget accounts
 * repeats it); the accounting breakdown shows each account's net balance on
 * the side it falls, with the first line's detail.
 *
 *     $pdf = new RecaudoTransferenciaPdf($issuer, $collection, Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('recaudo_transferencia_7.pdf', 'I');
 */
final class RecaudoTransferenciaPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 34.0;

    private const float CODE_WIDTH = 30.0;

    private const float LABEL_WIDTH = 30.0;

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page of an annulled or reversed collection
     * @param  string  $documentName  the title; the internal income collection (Modules\Tesoreria\IngresosInternos\Recaudo) prints here too, with its own
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly RecaudoTransferencia $collection,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly string $documentName = 'Comprobante de transferencia',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle($documentName.' '.$collection->number);
        $this->SetSubject($documentName);
    }

    public function render(): self
    {
        $collection = $this->collection;
        $settlement = $collection->settlement;
        $width = $this->contentWidth();
        $half = $width / 2;
        $total = (float) $settlement->total;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Liquidación', 'value' => (string) $settlement->number, 'width' => 32.0, 'align' => 'C'],
            ['label' => 'Forma de pago', 'value' => $this->paymentForm(), 'width' => 78.0],
            ['label' => 'Estado', 'value' => $collection->statusLabel(), 'width' => 26.0, 'align' => 'C'],
            ['label' => 'Total', 'value' => $this->money($total), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Recibido de', 'value' => $settlement->thirdPartyName !== '' ? $settlement->thirdPartyName : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half - self::LABEL_WIDTH],
            ['label' => 'CC o NIT', 'value' => $settlement->thirdParty !== '' ? $settlement->thirdParty : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Objeto', 'value' => $settlement->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Detalle');
        $this->table(
            [
                ['label' => 'Descripción', 'width' => $width - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (LiquidacionLine $line): array => [trim($line->income.' '.$line->incomeName), $this->money((float) $line->value)], $settlement->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($total)]],
        );

        if ($collection->budget !== []) {
            $this->Ln(2);
            $this->sectionTitle('Discriminación presupuestal');
            $this->table(
                [
                    ['label' => 'Descripción', 'width' => $width - self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $row): array => [trim($row['account'].' '.$row['name']), $this->money((float) $row['value'])], $collection->budget),
                ['label' => 'TOTAL', 'values' => [$this->money($total)]],
            );
        }

        if ($collection->voucher !== []) {
            $this->Ln(2);
            $this->sectionTitle('Discriminación contable');
            $debitTotal = 0.0;
            $creditTotal = 0.0;
            $rows = [];
            foreach ($collection->voucher as $line) {
                $balance = round($line['debit'], 2) - round($line['credit'], 2);
                $debit = max($balance, 0.0);
                $credit = max(-$balance, 0.0);
                $debitTotal += $debit;
                $creditTotal += $credit;
                $rows[] = [$line['account'], $line['name'], $line['detail'], $this->money($debit), $this->money($credit)];
            }
            $this->table(
                [
                    ['label' => 'Cuenta', 'width' => self::CODE_WIDTH, 'align' => 'C'],
                    ['label' => 'Nombre', 'width' => 52.0, 'align' => 'L'],
                    ['label' => 'Detalle', 'width' => $width - self::CODE_WIDTH - 52.0 - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Débito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                    ['label' => 'Crédito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                $rows,
                ['label' => 'TOTALES', 'values' => [$this->money($debitTotal), $this->money($creditTotal)]],
            );
        }

        $this->signatures($this->signatories, $this->signatories === [] ? 'RECIBIDO Y SELLO' : 'FIRMA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->documentName;
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->collection->number,
            'Fecha' => self::displayDate($this->collection->date),
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->collection->status !== 'N' && $this->collection->status !== 'R') {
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

    /**
     * Legacy: only `mediopago` 1 prints the bank ("name - account number"),
     * every other value prints "SSF".
     */
    private function paymentForm(): string
    {
        if (! $this->collection->isCollectedInBank()) {
            return 'SSF';
        }
        $bank = $this->collection->collectedIn;

        return $bank === null ? 'Banco' : $bank->name.($bank->number === '' ? '' : ' - '.$bank->number);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
