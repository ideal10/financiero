<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * The withholding's PDF (new: the legacy screens had none), on the shared
 * document layout, landscape: the header as Ver shows it and the lines
 * with their concepts, accounts, source, section, destination and share.
 *
 *     (new RetencionPagoPdf($issuer, $withholding, 'jdoe', Branding::logoPath()))->render()->Output('retencion_7.pdf', 'I');
 */
final class RetencionPagoPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    private const float LABEL_WIDTH = 26.0;

    /**
     * @param  string  $madeBy  who created it, as the footer shows it
     */
    public function __construct(
        Issuer $issuer,
        private readonly RetencionPagoDetail $withholding,
        private readonly string $madeBy = '',
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Retención de pago '.$withholding->code);
        $this->SetSubject('Retención de pago');
    }

    public function render(): self
    {
        $withholding = $this->withholding;
        $width = $this->contentWidth();
        $yesNo = fn (bool $value): string => $value ? 'Sí' : 'No';

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Código', 'value' => $withholding->code, 'width' => 24.0, 'align' => 'C'],
            ['label' => 'Tipo', 'value' => $withholding->typeLabel(), 'width' => 30.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $withholding->statusLabel(), 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Terceros', 'value' => $yesNo($withholding->forThirdParties), 'width' => 24.0, 'align' => 'C'],
            ['label' => 'IVA', 'value' => $yesNo($withholding->isVat), 'width' => 24.0, 'align' => 'C'],
            ['label' => 'Nómina', 'value' => $yesNo($withholding->isPayroll), 'width' => 24.0, 'align' => 'C'],
            ['label' => 'Valor retención', 'value' => self::number($withholding->value), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Nombre', 'value' => $withholding->name, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Detalle');
        $label = RetencionPagoDetail::label(...);
        $this->table(
            [
                ['label' => 'Causación', 'width' => 32.0, 'align' => 'L'],
                ['label' => 'Ingreso', 'width' => 32.0, 'align' => 'L'],
                ['label' => 'SGR', 'width' => 26.0, 'align' => 'L'],
                ['label' => 'Cuenta CCPET', 'width' => 40.0, 'align' => 'L'],
                ['label' => 'Sección', 'width' => 22.0, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => $width - 230.0, 'align' => 'L'],
                ['label' => 'Clasificadora', 'width' => 40.0, 'align' => 'L'],
                ['label' => 'Destino', 'width' => 22.0, 'align' => 'C'],
                ['label' => '%', 'width' => 16.0, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $label($line['causation'], $line['stored']['causation']),
                $label($line['income'], $line['stored']['income']),
                $label($line['sgr'], $line['stored']['sgr']),
                $label($line['account'], $line['stored']['account']),
                $label($line['section'], $line['stored']['section']),
                $label($line['source'], $line['stored']['source']),
                $label($line['classifier_account'], $line['stored']['classifier_account']),
                $line['destination_label'],
                self::number($line['percentage']),
            ], $withholding->lines),
            $withholding->lines === [] ? null : ['label' => 'TOTAL', 'values' => [self::number($withholding->percentageTotal())]],
            7.0,
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Retención de pago';
    }

    protected function headerFields(): array
    {
        return [
            'Código' => $this->withholding->code,
            'Estado' => $this->withholding->statusLabel(),
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->madeBy !== '' ? ['Hecho por: '.$this->madeBy] : []), ...parent::footerPeople()];
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ','), '0'), '.');
    }
}
