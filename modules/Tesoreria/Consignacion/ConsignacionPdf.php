<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * El comprobante de consignación en PDF, de lo guardado: el concepto, cada
 * consignación con su banco, el total y el espacio para firmar. Una anulada
 * lleva la marca de agua.
 *
 * Firman los de "Firmas pdf"; si no hay, la firma sale en blanco (la pantalla
 * anterior ponía el nombre de quien imprimía).
 */
final class ConsignacionPdf extends DocumentPdf
{
    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  string  $watermark  la imagen de las anuladas
     * @param  list<Signatory>  $signatories  de "Firmas pdf"; sin ellos queda el espacio para firmar a mano
     */
    public function __construct(
        Issuer $issuer,
        private readonly ConsignacionDetail $consignment,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Consignación '.$consignment->number);
        $this->SetSubject('Consignación');
    }

    public function render(): self
    {
        $consignment = $this->consignment;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Consignaciones', 'value' => (string) count($consignment->lines), 'align' => 'C'],
            ['label' => 'Estado', 'value' => mb_strtoupper($consignment->statusLabel()), 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($consignment->total()), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([['label' => 'Concepto', 'value' => $consignment->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH]]);
        $this->fieldRow([['label' => 'Son', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH]], $this->signaturesHeight(count($this->signatories)));
        $this->Ln(2);

        $this->sectionTitle('Detalle');
        $this->table(
            [
                ['label' => 'N.º consignación', 'width' => 32.0, 'align' => 'L'],
                ['label' => 'Cuenta bancaria', 'width' => 34.0, 'align' => 'L'],
                ['label' => 'Banco', 'width' => $width - 141.0, 'align' => 'L'],
                ['label' => 'Centro de costo', 'width' => 40.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 35.0, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['transaction'],
                $line['account_number'],
                $line['holder_name'],
                trim($line['cost_center'].' - '.$line['cost_center_name'], ' -'),
                $this->money($line['value']),
            ], $consignment->lines),
            ['label' => 'Total', 'values' => [$this->money($consignment->total())]],
            keepAfter: $this->signaturesHeight(count($this->signatories)),
        );
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Comprobante de consignación';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->consignment->number,
            'Fecha' => $this->consignment->date,
            'Vigencia' => $this->consignment->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->consignment->isActive() || ! is_file($this->watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($this->watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }
}
