<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Pdf\TitleCase;

/**
 * The identified income receipt PDF, with the data of the legacy
 * teso-pdfidentificar.php (which printed ten lines at most): the taxpayer,
 * the bank account, the concept, every line, the total and the amount in
 * words, the entries of its voucher (type 35), and the signers of the
 * Firmas pdf catalog, or room to sign and stamp as received. An identification that is
 * not active carries a watermark.
 *
 *     $pdf = new IdentificacionPdf($issuer, $detail, 'MIL PESOS M/CTE', Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('identificado.pdf', 'I');
 */
final class IdentificacionPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 35.0;

    private const float ENTRY_AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page of an identification that is not active
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly IdentificacionDetail $identification,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Ingreso identificado '.$identification->number);
        $this->SetSubject('Ingreso identificado');
    }

    public function render(): self
    {
        $identification = $this->identification;
        $width = $this->contentWidth();
        $half = ($width - 2 * self::LABEL_WIDTH) / 2;
        $total = (float) $identification->total();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Contribuyente', 'value' => trim($identification->thirdPartyName) !== '' ? mb_convert_case($identification->thirdPartyName, MB_CASE_TITLE) : '-'],
            ['label' => 'C.C. o NIT', 'value' => $identification->thirdParty !== '' ? $identification->thirdParty : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $identification->statusLabel(), 'width' => 32.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($total), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $identification->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Cuenta', 'value' => $identification->bankAccountNumber, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'Banco', 'value' => mb_strtoupper($identification->bankName), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Recaudo', 'value' => $identification->collection, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'Centro de costo', 'value' => trim($identification->costCenter.' - '.$identification->costCenterName, ' -'), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Son', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ], $this->signaturesHeight(count($this->signatories)));
        $this->Ln(2);

        $this->sectionTitle('Detalle del ingreso identificado');
        $this->table(
            [
                ['label' => 'Código', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 22.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [$line['code'], $line['name'], $this->money((float) $line['value'])], $identification->lines),
            ['label' => 'Total', 'values' => [$this->money($total)]],
            keepAfter: $identification->accountingEntries === [] ? $this->signaturesHeight(count($this->signatories)) : 0.0,
        );
        if ($identification->accountingEntries !== []) {
            $this->sectionTitle('Discriminación contable');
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
                ], $identification->accountingEntries),
                ['label' => 'TOTALES', 'values' => [$this->money($identification->debitTotal()), $this->money($identification->creditTotal())]],
                keepAfter: $this->signaturesHeight(count($this->signatories)),
            );
        }
        $this->signatures($this->signatories, $this->signatories === [] ? 'RECIBIDO Y SELLO' : 'FIRMA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Ingresos identificados';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->identification->number,
            'Fecha' => preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/', '$3/$2/$1', $this->identification->date),
            'Vigencia' => $this->identification->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->identification->isActive()) {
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
}
