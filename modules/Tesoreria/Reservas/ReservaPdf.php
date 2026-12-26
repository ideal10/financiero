<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The reserve collection PDF (new: the legacy screens had none), on the shared
 * document layout: the agreement, the concept, the total and the income
 * lines as Ver shows them, with who made it in the footer. An annulled
 * collection carries a watermark.
 *
 *     $pdf = new ReservaPdf($issuer, $reserve, 'jdoe', Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('reserva_7.pdf', 'I');
 */
final class ReservaPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 32.0;

    private const float LABEL_WIDTH = 26.0;

    /**
     * @param  string  $madeBy  who made it, as the footer shows it
     * @param  list<string>  $watermarks  images laid faintly over every page of an annulled collection
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly ReservaDetail $reserve,
        private readonly string $madeBy,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Reserva '.$reserve->number);
        $this->SetSubject('Reserva');
    }

    public function render(): self
    {
        $reserve = $this->reserve;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Acto administrativo', 'value' => $reserve->agreementLabel !== '' ? $reserve->agreementLabel : (string) $reserve->agreement, 'width' => 46.0, 'align' => 'C'],
            ['label' => 'Vigencia', 'value' => $reserve->fiscalYear, 'width' => 26.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => ReservaDetail::statusLabel($reserve->status), 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Valor total', 'value' => $this->money($reserve->total), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Acto', 'value' => $reserve->agreementName !== '' ? $reserve->agreementName : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $reserve->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        if ($reserve->lines !== []) {
            $this->sectionTitle('Ingresos');
            $this->table(
                [
                    ['label' => 'Rubro', 'width' => 52.0, 'align' => 'L'],
                    ['label' => 'Fuente', 'width' => $width - 104.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Vig. gasto', 'width' => 26.0, 'align' => 'C'],
                    ['label' => 'Medio de pago', 'width' => 26.0, 'align' => 'C'],
                    ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $line): array => [
                    $line['account'],
                    $line['source'],
                    $line['expense_validity'],
                    $line['payment_method'],
                    $this->money($line['value']),
                ], $reserve->lines),
                ['label' => 'TOTAL', 'values' => [$this->money($reserve->linesTotal())]],
            );
        }

        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Recaudo de reservas';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->reserve->number,
            'Fecha' => self::displayDate($this->reserve->date),
            'Vigencia' => $this->reserve->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->madeBy !== '' ? ['Hecho por: '.$this->madeBy] : []), ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        if ($this->reserve->isActive()) {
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
