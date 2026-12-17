<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OrdenPago;

use Modules\Presupuesto\DiscriminacionPresupuestalTables;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\TitleCase;

/**
 * Lays out the payment order (obligación) in the order of the legacy one:
 * its key data, the general information, the beneficiary, the withholdings
 * applied, the budget breakdown, the budget items, the accounting entries
 * and the signature cards.
 *
 *     $pdf = new PaymentOrderPdf($issuer, $order, Branding::logoPath(), 'jdoe', '10.0.0.1', ['N' => 'assets/img/anulado.png', 'R' => 'assets/img/reversado.png']);
 *     $pdf->render()->Output('obligacion.pdf', 'I');
 */
final class PaymentOrderPdf extends DocumentPdf
{
    use DiscriminacionPresupuestalTables;

    private const float AMOUNT_WIDTH = 28.0;

    /**
     * @param  array{N?: string, R?: string}  $watermarks  the voided and
     *                                                     reversed stamps,
     *                                                     laid faintly over
     *                                                     every page
     */
    public function __construct(
        Issuer $issuer,
        private readonly PaymentOrder $order,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Obligación '.$order->number);
        $this->SetSubject('Obligación');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->keyData();
        $this->generalInformation();
        $this->beneficiary();
        $this->withholdings();
        $this->operatingBreakdown($this->order->operatingLines);
        $this->investmentBreakdown($this->order->investmentLines);
        $this->items();
        $this->accountingEntries();
        $this->signatures($this->order->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Obligación';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->order->number,
            'Fecha' => $this->order->date,
            'Vigencia' => $this->order->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return ['Hecho por: '.$this->order->madeBy, ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        $watermark = match (true) {
            $this->order->isVoided() => $this->watermarks['N'] ?? null,
            $this->order->isReversed() => $this->watermarks['R'] ?? null,
            default => null,
        };

        if ($watermark !== null && is_file($watermark)) {
            $this->SetAlpha(0.35);
            $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    private function keyData(): void
    {
        $order = $this->order;

        $this->fieldRow([
            ['label' => 'Consecutivo', 'value' => $order->number, 'labelWidth' => 24.0, 'valueWidth' => 16.0, 'align' => 'C'],
            ['label' => 'Fecha', 'value' => $order->date, 'labelWidth' => 14.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Registro presupuestal', 'value' => $order->budgetRegistration, 'labelWidth' => 36.0, 'valueWidth' => 16.0, 'align' => 'C'],
            ['label' => 'Valor a pagar', 'value' => $this->money($order->amountToPay), 'labelWidth' => 26.0, 'valueWidth' => $this->contentWidth() - 154.0, 'align' => 'R'],
        ]);
        $this->Ln(2);
    }

    private function generalInformation(): void
    {
        $order = $this->order;
        $width = $this->contentWidth();

        $this->sectionTitle('Información general');
        $this->fieldRow([
            ['label' => 'Plan de compras', 'value' => $order->procurementPlan, 'labelWidth' => 30.0, 'valueWidth' => 25.0, 'align' => 'C'],
            ['label' => 'Modalidad de contratación', 'value' => $order->procurementMethod, 'labelWidth' => 42.0, 'valueWidth' => $width - 97.0],
        ]);
        $this->optionRow('Tipo de presupuesto asignado', 50.0, [
            'Funcionamiento' => $order->budgetType === PaymentOrder::OPERATING,
            'Inversión' => $order->budgetType === PaymentOrder::INVESTMENT,
            'Fun/Inv' => ! in_array($order->budgetType, [PaymentOrder::OPERATING, PaymentOrder::INVESTMENT], true),
        ]);

        if ($order->budgetType === PaymentOrder::OPERATING) {
            $this->fieldRow([
                ['label' => 'Tipo de gasto', 'value' => $order->expenseType, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
        } elseif ($order->budgetType === PaymentOrder::INVESTMENT) {
            $this->fieldRow([
                ['label' => 'Código sector', 'value' => $order->sectorCode, 'labelWidth' => 50.0, 'valueWidth' => 25.0, 'align' => 'C'],
                ['label' => 'Nombre sector', 'value' => $order->sectorName, 'labelWidth' => 30.0, 'valueWidth' => $width - 105.0],
            ]);
        }

        $this->optionRow('Tipo de documento', 50.0, [
            'Tipo de contrato' => $order->isContract,
            'Acto administrativo' => ! $order->isContract,
        ]);

        if ($order->isContract) {
            $this->fieldRow([
                ['label' => 'Número contrato', 'value' => $order->contractNumber, 'labelWidth' => 50.0, 'valueWidth' => 30.0, 'align' => 'C'],
                ['label' => 'Tipo de contrato', 'value' => $order->contractType, 'labelWidth' => 30.0, 'valueWidth' => $width - 110.0],
            ]);
        } else {
            $this->fieldRow([
                ['label' => 'Número contrato', 'value' => $order->contractNumber, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
            $this->fieldRow([
                ['label' => 'Número de acto', 'value' => $order->actNumber, 'labelWidth' => 50.0, 'valueWidth' => 45.0, 'align' => 'C'],
                ['label' => 'Fecha de acto', 'value' => $order->actDate, 'labelWidth' => 30.0, 'valueWidth' => $width - 125.0, 'align' => 'C'],
            ]);
        }
        $this->Ln(2);
    }

    private function beneficiary(): void
    {
        $order = $this->order;
        $width = $this->contentWidth();
        $quarter = ($width - 4 * 22.0) / 4;

        $this->sectionTitle('Información beneficiario');
        $this->fieldRow([
            ['label' => 'Beneficiario', 'value' => $order->beneficiaryName, 'labelWidth' => 30.0, 'valueWidth' => $width - 100.0],
            ['label' => 'Documento', 'value' => $order->beneficiaryDocument, 'labelWidth' => 22.0, 'valueWidth' => 48.0, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Detalle', 'value' => $order->detail, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0],
        ]);
        $this->fieldRow([
            ['label' => 'Valor pago', 'value' => $this->money($order->amount), 'labelWidth' => 22.0, 'valueWidth' => $quarter, 'align' => 'R'],
            ['label' => 'Retenciones', 'value' => $this->money($order->withholdingsAmount), 'labelWidth' => 22.0, 'valueWidth' => $quarter, 'align' => 'R'],
            ['label' => 'Base ret.', 'value' => $this->money($order->withholdingBase), 'labelWidth' => 22.0, 'valueWidth' => $quarter, 'align' => 'R'],
            ['label' => 'IVA', 'value' => $this->money($order->vat), 'labelWidth' => 22.0, 'valueWidth' => $quarter, 'align' => 'R'],
        ]);
        $this->Ln(2);
    }

    private function withholdings(): void
    {
        if ($this->order->withholdings === []) {
            return;
        }

        $this->sectionTitle('Retenciones aplicadas');
        $this->table(
            [
                ['label' => 'Retención', 'width' => $this->contentWidth() - 2 * self::AMOUNT_WIDTH - 30.0, 'align' => 'L'],
                ['label' => 'Base', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ['label' => 'Porcentaje', 'width' => 30.0, 'align' => 'C'],
                ['label' => 'Valor retención', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $withholding): array => [
                $withholding['name'],
                $this->money($withholding['base']),
                $withholding['percentage'].'%',
                $this->money($withholding['value']),
            ], $this->order->withholdings),
        );
    }

    private function items(): void
    {
        $this->sectionTitle('Rubros');
        $this->table(
            [
                ['label' => 'Rubro', 'width' => 62.0, 'align' => 'L'],
                ['label' => 'Descripción', 'width' => $this->contentWidth() - 62.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $item): array => [
                $item['code'],
                $item['description'],
                $this->money($item['value']),
            ], $this->order->items),
            ['label' => 'VALOR TOTAL', 'values' => [$this->money($this->order->amount)]],
            keepAfter: $this->order->accountingEntries === [] ? $this->signaturesHeight(count($this->order->signatories)) : 0.0,
        );
    }

    private function accountingEntries(): void
    {
        if ($this->order->accountingEntries === []) {
            return;
        }

        $this->sectionTitle('Discriminación contable');
        $this->table(
            [
                ['label' => 'Cuenta', 'width' => 26.0, 'align' => 'L'],
                ['label' => 'Nombre', 'width' => 50.0, 'align' => 'L'],
                ['label' => 'Detalle', 'width' => $this->contentWidth() - 76.0 - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Débito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ['label' => 'Crédito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $entry): array => [
                $entry['account'],
                TitleCase::fromUpperCase($entry['name']),
                $entry['detail'],
                $this->money($entry['debit']),
                $this->money($entry['credit']),
            ], $this->order->accountingEntries),
            ['label' => 'TOTALES', 'values' => [
                $this->money($this->order->debitTotal()),
                $this->money($this->order->creditTotal()),
            ]],
            keepAfter: $this->signaturesHeight(count($this->order->signatories)),
        );
    }
}
