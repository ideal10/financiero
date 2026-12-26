<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Pdf\TitleCase;

/**
 * The commission refund PDF, with the data of the legacy
 * DevolucionComisionExportController.php on the shared document layout:
 * the obligation, its beneficiary and purpose, the bank, the values, the
 * detail and the accounting entries of its voucher (type 49), with who made
 * it in the footer, the value in words and the signers of the
 * Firmas pdf catalog, or a card to sign by hand. A refund that is not active
 * carries a watermark.
 *
 * The legacy PDF printed a value field it was never sent ($0.00 always);
 * this one prints the obligation's value and the refund's.
 *
 *     $pdf = new DevolucionComisionPdf($issuer, $refund, 'jdoe', Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('devolucion_comision_7.pdf', 'I');
 */
final class DevolucionComisionPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 30.0;

    /**
     * @param  string  $madeBy  who made it, as the footer shows it
     * @param  list<string>  $watermarks  images laid faintly over every page of a refund that is not active
     * @param  string  $amountInWords  the refund's value in words; left out when empty
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly DevolucionComisionDetail $refund,
        private readonly string $madeBy,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly string $amountInWords = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Devolución de comisión '.$refund->number);
        $this->SetSubject('Devolución de comisión');
    }

    public function render(): self
    {
        $refund = $this->refund;
        $width = $this->contentWidth();
        $half = ($width - 2 * self::LABEL_WIDTH) / 2;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Beneficiario', 'value' => trim($refund->thirdPartyName) !== '' ? mb_convert_case($refund->thirdPartyName, MB_CASE_TITLE) : '-'],
            ['label' => 'C.C. o NIT', 'value' => $refund->thirdParty !== '' ? $refund->thirdParty : '-', 'width' => 34.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $refund->statusLabel(), 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Valor devolución', 'value' => $this->money($refund->value), 'width' => 42.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Obligación', 'value' => $refund->obligation, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'Valor obligación', 'value' => $this->money($refund->obligationValue), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half, 'align' => 'R'],
        ]);
        $this->fieldRow([
            ['label' => 'Objeto', 'value' => $refund->purpose, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Banco', 'value' => trim($refund->bankAccountNumber.' - '.mb_strtoupper($refund->bankName), ' -'), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Detalle', 'value' => $refund->detail, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        if ($this->amountInWords !== '') {
            $this->fieldRow([
                ['label' => 'Son', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
            ]);
        }
        $this->Ln(2);

        if ($refund->accountingEntries !== []) {
            $this->sectionTitle('Discriminación contable');
            $this->table(
                [
                    ['label' => 'Cuenta', 'width' => 24.0, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => 50.0, 'align' => 'L'],
                    ['label' => 'Detalle', 'width' => $width - 74.0 - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Débito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                    ['label' => 'Crédito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $entry): array => [
                    $entry['account'],
                    TitleCase::fromUpperCase($entry['name']),
                    $entry['detail'],
                    $this->money($entry['debit']),
                    $this->money($entry['credit']),
                ], $refund->accountingEntries),
                ['label' => 'TOTALES', 'values' => [$this->money($refund->debitTotal()), $this->money($refund->creditTotal())]],
                keepAfter: $this->signaturesHeight(count($this->signatories)),
            );
        }
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Devolución de comisión';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->refund->number,
            'Fecha' => self::displayDate($this->refund->date),
            'Obligación' => $this->refund->obligation,
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->madeBy !== '' ? ['Hecho por: '.$this->madeBy] : []), ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        if ($this->refund->isActive()) {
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
