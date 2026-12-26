<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Pdf\TitleCase;

/**
 * El PDF de una legalización de comisión: la obligación y su beneficiario, lo que
 * se legalizó, los gastos, los anexos, la discriminación contable y las firmas de
 * "Firmas pdf". Una anulada lleva marca de agua.
 *
 * El anterior se armaba con los datos que enviaba el navegador: cualquiera podía
 * imprimir uno con otros valores.
 */
final class LegalizacionComisionPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 30.0;

    /**
     * @param  string  $madeBy  quién la hizo, para el pie
     * @param  string  $amountInWords  el valor legalizado en letras
     * @param  string  $watermark  la imagen de una anulada
     * @param  list<Signatory>  $signatories  de "Firmas pdf"; sin ellos queda el espacio para firmar
     */
    public function __construct(
        Issuer $issuer,
        private readonly LegalizacionComisionDetail $settlement,
        private readonly string $madeBy,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Legalización de comisión '.$settlement->number);
        $this->SetSubject('Legalización de comisión');
    }

    public function render(): self
    {
        $settlement = $this->settlement;
        $width = $this->contentWidth();
        $half = ($width - 2 * self::LABEL_WIDTH) / 2;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Beneficiario', 'value' => trim($settlement->thirdPartyName) !== '' ? mb_convert_case($settlement->thirdPartyName, MB_CASE_TITLE) : '-'],
            ['label' => 'C.C. o NIT', 'value' => $settlement->thirdParty !== '' ? $settlement->thirdParty : '-', 'width' => 34.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $settlement->statusLabel(), 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Valor legalizado', 'value' => $this->money($settlement->value), 'width' => 42.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Obligación', 'value' => $settlement->obligation, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'Por legalizar', 'value' => $this->money($settlement->settleable), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half, 'align' => 'R'],
        ]);
        $this->field('Objeto', $settlement->purpose);
        $this->field('Detalle', $settlement->detail);
        $this->field('Son', mb_strtoupper($this->amountInWords));
        if ($settlement->attachments !== []) {
            $this->field('Anexos', implode(', ', array_column($settlement->attachments, 'name')));
        }
        $this->Ln(2);

        $signatures = $this->signaturesHeight(count($this->signatories));
        $this->sectionTitle('Gastos de la comisión');
        $this->table(
            [
                ['label' => 'Tercero', 'width' => ($width - 24.0 - self::AMOUNT_WIDTH) / 2, 'align' => 'L'],
                ['label' => 'Concepto', 'width' => ($width - 24.0 - self::AMOUNT_WIDTH) / 2, 'align' => 'L'],
                ['label' => 'Cuenta', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $expense): array => [
                trim($expense['third_party'].' - '.TitleCase::fromUpperCase($expense['third_party_name']), ' -'),
                trim($expense['concept'].' - '.$expense['concept_name'], ' -'),
                $expense['account'],
                $this->money($expense['value']),
            ], $settlement->expenses),
            ['label' => 'TOTAL', 'values' => [$this->money($settlement->value)]],
            keepAfter: $settlement->accountingEntries === [] ? $signatures : 0.0,
        );

        if ($settlement->accountingEntries !== []) {
            $this->Ln(2);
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
                ], $settlement->accountingEntries),
                ['label' => 'TOTALES', 'values' => [$this->money($settlement->debitTotal()), $this->money($settlement->creditTotal())]],
                keepAfter: $signatures,
            );
        }
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Legalización de comisión';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->settlement->number,
            'Fecha' => implode('/', array_reverse(explode('-', $this->settlement->date))),
            'Obligación' => $this->settlement->obligation,
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->madeBy !== '' ? ['Hecho por: '.$this->madeBy] : []), ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        if ($this->settlement->isActive() || ! is_file($this->watermark)) {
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
}
