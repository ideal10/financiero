<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * El comprobante del egreso en PDF, de lo guardado: el tercero, con qué se
 * pagó, lo que se paga, las retenciones con los rubros que afectan, el neto y las firmas. Uno anulado
 * lleva la marca de agua.
 *
 * Reemplaza los tres formatos anteriores (municipal, departamental y el de
 * Crear), que imprimían lo que enviara el navegador. Firman los de "Firmas pdf";
 * si no hay, queda el espacio para firmar a mano.
 */
final class EgresoNoPresupuestalPdf extends DocumentPdf
{
    private const float LABEL_WIDTH = 30.0;

    /**
     * @param  string  $watermark  la imagen de los anulados
     * @param  list<Signatory>  $signatories
     * @param  list<array{rubro: string, rubro_name: string, source: string, source_name: string, value: float}>  $budget  ver RubroLiquidacion::budget()
     */
    public function __construct(
        Issuer $issuer,
        private readonly EgresoNoPresupuestalDetail $egreso,
        private readonly string $netInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
        private readonly array $signatories = [],
        private readonly array $budget = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Egreso no presupuestal '.$egreso->number);
        $this->SetSubject('Egreso no presupuestal');
    }

    public function render(): self
    {
        $egreso = $this->egreso;
        $signatures = $this->signaturesHeight(count($this->signatories));

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Estado', 'value' => mb_strtoupper($egreso->statusLabel()), 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($egreso->value), 'width' => 45.0, 'align' => 'R'],
            ['label' => 'Retenciones', 'value' => $this->money($egreso->withheld()), 'width' => 45.0, 'align' => 'R'],
            ['label' => 'Neto pagado', 'value' => $this->money($egreso->net()), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->field('Tercero', trim($egreso->thirdParty.' - '.$egreso->thirdPartyName, ' -'));
        $this->field('Forma de pago', implode(' · ', array_filter([
            $egreso->paymentLabel().($egreso->document === '' ? '' : ' '.$egreso->document),
            trim($egreso->payer.' '.$egreso->accountNumber),
        ])));
        if ($egreso->resolution !== '') {
            $this->field('Resolución', $egreso->resolution.($egreso->resolutionDate === '' ? '' : ' del '.implode('/', array_reverse(explode('-', $egreso->resolutionDate)))));
        }
        $this->field('Concepto', $egreso->concept);
        $this->field('Son', mb_strtoupper($this->netInWords), $signatures);
        $this->Ln(2);

        $hasWithholdings = $egreso->withholdings !== [];
        $this->amounts('Lo que se paga', array_map(static fn (array $line): array => [
            trim(($line['kind'] === EgresoLinea::WITHHOLDING ? 'Retención' : 'Ingreso').' '.$line['code'].' - '.$line['name'], ' -'),
            trim($line['cost_center'].' - '.$line['cost_center_name'], ' -'),
            $line['account'],
            $line['value'],
        ], $egreso->lines), $egreso->linesTotal(), $hasWithholdings ? 0.0 : $signatures);
        if ($hasWithholdings) {
            $this->Ln(2);
            $this->amounts('Retenciones que se practican', array_map(static fn (array $line): array => [trim($line['code'].' - '.$line['name'], ' -'), '', '', $line['value']], $egreso->withholdings), $egreso->withheld(), $this->budget === [] ? $signatures : 0.0);
        }
        if ($this->budget !== []) {
            $this->Ln(2);
            $this->sectionTitle('Afectación del presupuesto de ingresos');
            $this->table(
                [
                    ['label' => 'Rubro', 'width' => $this->contentWidth() - 95.0, 'align' => 'L'],
                    ['label' => 'Fuente', 'width' => 60.0, 'align' => 'L'],
                    ['label' => 'Valor', 'width' => 35.0, 'align' => 'R'],
                ],
                array_map(fn (array $row): array => [trim($row['rubro'].' - '.$row['rubro_name'], ' -'), trim($row['source'].' - '.$row['source_name'], ' -'), $this->money($row['value'])], $this->budget),
                ['label' => 'Total', 'values' => [$this->money(round(array_sum(array_column($this->budget, 'value')), 2))]],
                keepAfter: $signatures,
            );
        }
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Egreso no presupuestal';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->egreso->number,
            'Fecha' => $this->egreso->date,
            'Vigencia' => substr($this->egreso->date, 0, 4),
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->egreso->isActive() || ! is_file($this->watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($this->watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }

    private function field(string $label, string $value, float $keepAfter = 0.0): void
    {
        $this->fieldRow([['label' => $label, 'value' => $value, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $this->contentWidth() - self::LABEL_WIDTH]], $keepAfter);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: float}>  $rows  concepto, centro de costo, cuenta y valor
     */
    private function amounts(string $title, array $rows, float $total, float $keepAfter): void
    {
        $isPaid = array_filter(array_column($rows, 1)) !== [];
        $columns = $isPaid
            ? [
                ['label' => 'Concepto', 'width' => $this->contentWidth() - 105.0, 'align' => 'L'],
                ['label' => 'Centro de costo', 'width' => 45.0, 'align' => 'L'],
                ['label' => 'Cuenta', 'width' => 25.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 35.0, 'align' => 'R'],
            ]
            : [
                ['label' => 'Concepto', 'width' => $this->contentWidth() - 35.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 35.0, 'align' => 'R'],
            ];

        $this->sectionTitle($title);
        $this->table(
            $columns,
            array_map(fn (array $row): array => $isPaid ? [$row[0], $row[1], $row[2], $this->money($row[3])] : [$row[0], $this->money($row[3])], $rows),
            ['label' => 'Total', 'values' => [$this->money($total)]],
            keepAfter: $keepAfter,
        );
    }
}
