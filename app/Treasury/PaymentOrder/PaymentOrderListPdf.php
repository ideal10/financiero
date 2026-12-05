<?php

declare(strict_types=1);

namespace App\Treasury\PaymentOrder;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * Lays out the accounts-payable settlements screen's list of payment orders
 * on landscape pages: one row each, with its fiscal year, budget
 * registration, beneficiary, concept, amount, date and status, and the total.
 *
 *     $pdf = new PaymentOrderListPdf($issuer, $list, '05/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1', 'Carlos Vega', '05/12/2026 10:30:00');
 *     $pdf->render()->Output('LIQUIDACIONES_CXP.pdf', 'I');
 */
final class PaymentOrderListPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    public function __construct(
        Issuer $issuer,
        private readonly PaymentOrderList $list,
        private readonly string $date,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $madeBy = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Liquidaciones CxP');
        $this->SetSubject('Liquidaciones CxP');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->table(
            [
                ['label' => 'Orden', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Vigencia', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'RP', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Tercero', 'width' => 50.0, 'align' => 'L'],
                ['label' => 'Detalle', 'width' => $this->contentWidth() - 146.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Estado', 'width' => 13.0, 'align' => 'C'],
            ],
            array_map(fn (array $row): array => [
                $row['number'],
                $row['fiscalYear'],
                $row['budgetRegistration'],
                $row['beneficiary'],
                $row['concept'],
                $this->money($row['amount']),
                $row['date'],
                $row['status'],
            ], $this->list->rows),
            ['label' => 'TOTAL', 'values' => [$this->money($this->list->total()), '', '']],
            6.5,
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Liquidaciones CxP';
    }

    protected function headerFields(): array
    {
        return [
            'Fecha' => $this->date,
            'Liquidaciones' => (string) count($this->list->rows),
            'Total' => $this->money($this->list->total()),
        ];
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([
            $this->madeBy !== '' ? 'Hecho por: '.$this->madeBy : '',
            ...parent::footerPeople(),
            $this->printedAt !== '' ? 'Fecha: '.$this->printedAt : '',
        ]));
    }
}
