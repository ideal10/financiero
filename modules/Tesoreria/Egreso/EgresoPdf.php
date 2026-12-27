<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\TitleCase;

/**
 * Lays out the disbursement (egreso) in the order of the legacy one: its key
 * data, the general information, the beneficiary, the withholdings applied,
 * the budget items paid, the accounting entries, the third parties and
 * accounts it was split into and the signature cards.
 *
 *     $pdf = new EgresoPdf($issuer, $disbursement, Branding::logoPath(), 'jdoe', '10.0.0.1', 'assets/img/reversado.png');
 *     $pdf->render()->Output('egreso.pdf', 'I');
 */
final class EgresoPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 28.0;

    /**
     * @param  string|null  $reversedWatermark  image laid faintly over every
     *                                          page when the disbursement is
     *                                          not active
     */
    public function __construct(
        Issuer $issuer,
        private readonly Egreso $disbursement,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly ?string $reversedWatermark = null,
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Egreso '.$disbursement->number);
        $this->SetSubject('Egreso');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->keyData();
        $this->generalInformation();
        $this->beneficiary();
        $this->withholdings();
        $this->items();
        $this->accountingEntries();
        $this->thirdPartyAccounts();
        $this->signatures($this->disbursement->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Egreso';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->disbursement->number,
            'Fecha' => $this->disbursement->date,
            'Vigencia' => $this->disbursement->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return ['Hecho por: '.$this->disbursement->madeBy, ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        if (! $this->disbursement->isActive && $this->reversedWatermark !== null && is_file($this->reversedWatermark)) {
            $this->SetAlpha(0.35);
            $this->Image($this->reversedWatermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    private function keyData(): void
    {
        $disbursement = $this->disbursement;

        $this->fieldRow([
            ['label' => 'Consecutivo', 'value' => $disbursement->number, 'labelWidth' => 24.0, 'valueWidth' => 18.0, 'align' => 'C'],
            ['label' => 'Fecha', 'value' => $disbursement->date, 'labelWidth' => 14.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'Obligación', 'value' => $disbursement->paymentOrder, 'labelWidth' => 22.0, 'valueWidth' => 18.0, 'align' => 'C'],
            ['label' => 'Valor a pagar', 'value' => $this->money($disbursement->amountToPay), 'labelWidth' => 26.0, 'valueWidth' => $this->contentWidth() - 144.0, 'align' => 'R'],
        ]);
        $this->Ln(2);
    }

    private function generalInformation(): void
    {
        $disbursement = $this->disbursement;
        $width = $this->contentWidth();

        $this->sectionTitle('Información general');
        $this->fieldRow([
            ['label' => 'Plan de compras', 'value' => $disbursement->procurementPlan, 'labelWidth' => 30.0, 'valueWidth' => 25.0, 'align' => 'C'],
            ['label' => 'Modalidad de contratación', 'value' => $disbursement->procurementMethod, 'labelWidth' => 42.0, 'valueWidth' => $width - 97.0],
        ]);
        $this->optionRow('Tipo de presupuesto asignado', 50.0, [
            'Funcionamiento' => $disbursement->budgetType === Egreso::OPERATING,
            'Inversión' => $disbursement->budgetType === Egreso::INVESTMENT,
            'Fun/Inv' => ! in_array($disbursement->budgetType, [Egreso::OPERATING, Egreso::INVESTMENT], true),
        ]);

        if ($disbursement->budgetType === Egreso::OPERATING) {
            $this->fieldRow([
                ['label' => 'Tipo de gasto', 'value' => $disbursement->expenseType, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
        } elseif ($disbursement->budgetType === Egreso::INVESTMENT) {
            $this->fieldRow([
                ['label' => 'Código sector', 'value' => $disbursement->sectorCode, 'labelWidth' => 50.0, 'valueWidth' => 25.0, 'align' => 'C'],
                ['label' => 'Nombre sector', 'value' => $disbursement->sectorName, 'labelWidth' => 30.0, 'valueWidth' => $width - 105.0],
            ]);
        }

        $this->optionRow('Tipo de documento', 50.0, [
            'Tipo de contrato' => $disbursement->isContract,
            'Acto administrativo' => ! $disbursement->isContract,
        ]);

        if ($disbursement->isContract) {
            $this->fieldRow([
                ['label' => 'Número contrato', 'value' => $disbursement->contractNumber, 'labelWidth' => 50.0, 'valueWidth' => 30.0, 'align' => 'C'],
                ['label' => 'Tipo de contrato', 'value' => $disbursement->contractType, 'labelWidth' => 30.0, 'valueWidth' => $width - 110.0],
            ]);
        } else {
            $this->fieldRow([
                ['label' => 'Número contrato', 'value' => $disbursement->contractNumber, 'labelWidth' => 50.0, 'valueWidth' => $width - 50.0],
            ]);
            $this->fieldRow([
                ['label' => 'Número de acto', 'value' => $disbursement->actNumber, 'labelWidth' => 50.0, 'valueWidth' => 45.0, 'align' => 'C'],
                ['label' => 'Fecha de acto', 'value' => $disbursement->actDate, 'labelWidth' => 30.0, 'valueWidth' => $width - 125.0, 'align' => 'C'],
            ]);
        }

        $this->fieldRow([
            ['label' => 'Cuenta bancaria entidad', 'value' => $disbursement->entityBankAccount, 'labelWidth' => 50.0, 'valueWidth' => $width - 120.0],
            ['label' => 'Forma de pago', 'value' => $disbursement->paymentMethod, 'labelWidth' => 26.0, 'valueWidth' => 44.0, 'align' => 'C'],
        ]);
        $this->Ln(2);
    }

    private function beneficiary(): void
    {
        $disbursement = $this->disbursement;
        $width = $this->contentWidth();
        $third = ($width - 3 * 30.0) / 3;

        $this->sectionTitle('Información beneficiario');
        $this->fieldRow([
            ['label' => 'Beneficiario', 'value' => $disbursement->beneficiaryName, 'labelWidth' => 30.0, 'valueWidth' => $width - 100.0],
            ['label' => 'Documento', 'value' => $disbursement->beneficiaryDocument, 'labelWidth' => 22.0, 'valueWidth' => 48.0, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Cuenta bancaria', 'value' => $disbursement->beneficiaryBankAccount, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0],
        ]);
        $this->fieldRow([
            ['label' => 'Detalle', 'value' => $disbursement->detail, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0],
        ]);
        $this->fieldRow([
            ['label' => $disbursement->partialNote === '' ? 'Valor orden' : 'Valor bruto', 'value' => $this->money($disbursement->orderAmount), 'labelWidth' => 30.0, 'valueWidth' => $third, 'align' => 'R'],
            ['label' => 'Retenciones', 'value' => $this->money($disbursement->withholdingsAmount), 'labelWidth' => 30.0, 'valueWidth' => $third, 'align' => 'R'],
            ['label' => 'Valor a pagar', 'value' => $this->money($disbursement->amountToPay), 'labelWidth' => 30.0, 'valueWidth' => $third, 'align' => 'R'],
        ]);
        if ($disbursement->partialNote !== '') {
            $this->fieldRow([
                ['label' => 'Tipo de pago', 'value' => $disbursement->partialNote, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0],
            ]);
        }
        $this->Ln(2);
    }

    private function withholdings(): void
    {
        if ($this->disbursement->withholdings === []) {
            return;
        }

        $this->sectionTitle('Retenciones aplicadas');
        $this->table(
            [
                ['label' => 'Retención', 'width' => $this->contentWidth() - 88.0, 'align' => 'L'],
                ['label' => 'Código', 'width' => 30.0, 'align' => 'C'],
                ['label' => 'Porcentaje', 'width' => 30.0, 'align' => 'C'],
                ['label' => 'Valor retención', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $withholding): array => [
                $withholding['name'],
                $withholding['code'],
                $withholding['percentage'].'%',
                $this->money($withholding['value']),
            ], $this->disbursement->withholdings),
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
            ], $this->disbursement->items),
            ['label' => 'VALOR TOTAL', 'values' => [$this->money($this->disbursement->orderAmount)]],
            keepAfter: $this->keepAfter('items'),
        );
    }

    private function accountingEntries(): void
    {
        if ($this->disbursement->accountingEntries === []) {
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
            ], $this->disbursement->accountingEntries),
            ['label' => 'TOTALES', 'values' => [
                $this->money($this->disbursement->debitTotal()),
                $this->money($this->disbursement->creditTotal()),
            ]],
            keepAfter: $this->keepAfter('accounting'),
        );
    }

    private function thirdPartyAccounts(): void
    {
        if ($this->disbursement->thirdPartyAccounts === []) {
            return;
        }

        $this->sectionTitle('Terceros y cuentas');
        $this->table(
            [
                ['label' => 'Documento', 'width' => 26.0, 'align' => 'C'],
                ['label' => 'Nombre tercero', 'width' => 50.0, 'align' => 'L'],
                ['label' => 'Cuenta', 'width' => 32.0, 'align' => 'C'],
                ['label' => 'Nombre cuenta', 'width' => $this->contentWidth() - 108.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $account): array => [
                $account['document'],
                $account['name'],
                $account['account'],
                $account['accountName'],
                $this->money($account['value']),
            ], $this->disbursement->thirdPartyAccounts),
            keepAfter: $this->keepAfter('thirdParties'),
        );
    }

    /**
     * The signatures' height for the last table before them, so they never
     * sit alone on a page, and nothing for the others.
     */
    private function keepAfter(string $table): float
    {
        $last = match (true) {
            $this->disbursement->thirdPartyAccounts !== [] => 'thirdParties',
            $this->disbursement->accountingEntries !== [] => 'accounting',
            default => 'items',
        };

        return $table === $last ? $this->signaturesHeight(count($this->disbursement->signatories)) : 0.0;
    }
}
