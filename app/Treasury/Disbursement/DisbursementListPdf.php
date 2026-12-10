<?php

declare(strict_types=1);

namespace App\Treasury\Disbursement;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * Lays out the check-issuing screen's list of disbursements on landscape
 * pages: one row each, with its payment order, beneficiary, date, amount,
 * concept, payment method and status, and the total.
 *
 *     $pdf = new DisbursementListPdf($issuer, $list, '05/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1', 'Carlos Vega', '05/12/2026 10:30:00');
 *     $pdf->render()->Output('GIRO_CHEQUES.pdf', 'I');
 */
final class DisbursementListPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    public function __construct(
        Issuer $issuer,
        private readonly DisbursementList $list,
        private readonly string $date,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $madeBy = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Giro de cheques');
        $this->SetSubject('Giro de cheques');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->table(
            [
                ['label' => 'Egreso', 'width' => 13.0, 'align' => 'C'],
                ['label' => 'Orden de pago', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Nombre', 'width' => 46.0, 'align' => 'L'],
                ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Concepto', 'width' => $this->contentWidth() - 149.0, 'align' => 'L'],
                ['label' => 'Medio de pago', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Estado', 'width' => 15.0, 'align' => 'C'],
            ],
            array_map(fn (array $row): array => [
                $row['number'],
                $row['paymentOrder'],
                $row['beneficiary'],
                $row['date'],
                $this->money($row['amount']),
                $row['concept'],
                $row['paymentMethod'],
                $row['status'],
            ], $this->list->rows),
            ['label' => 'TOTAL', 'values' => [$this->money($this->list->total()), '', '', '']],
            6.5,
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Giro de cheques';
    }

    protected function headerFields(): array
    {
        return [
            'Fecha' => $this->date,
            'Egresos' => (string) count($this->list->rows),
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
