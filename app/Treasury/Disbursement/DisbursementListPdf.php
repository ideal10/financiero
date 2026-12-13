<?php

declare(strict_types=1);

namespace App\Treasury\Disbursement;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the check-issuing screen's (girar cheques) list of
 * disbursements on the shared listing layout (see ListingPdf): one row each,
 * with its payment order, beneficiary, date, amount, concept, payment
 * method and status (annulled ones in grey), and the total.
 *
 *     $pdf = (new DisbursementListPdf($issuer, $list, '05/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1', '05/12/2026 10:30'))->build();
 *     $pdf->render()->Output(DisbursementListPdf::FILE_NAME, 'I');
 */
final readonly class DisbursementListPdf
{
    public const string FILE_NAME = 'giro_cheques.pdf';

    /**
     * @param  string  $date  the export date shown in the header
     */
    public function __construct(
        private Issuer $issuer,
        private DisbursementList $list,
        private string $date,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = fn (float $value): string => number_format($value, 2);

        $rows = array_map(fn (array $row): array => [
            'cells' => [
                $row['number'],
                $row['paymentOrder'],
                $row['beneficiary'],
                $row['date'],
                $money($row['amount']),
                $row['concept'],
                $row['paymentMethod'],
                $row['status'],
            ],
            'kind' => $row['status'] === 'Anulado' ? 'muted' : '',
        ], $this->list->rows);

        return new ListingPdf(
            $this->issuer,
            'Giro de cheques',
            [
                'Fecha' => $this->date,
                'Egresos' => (string) count($this->list->rows),
                'Total' => $money($this->list->total()),
            ],
            [
                ['label' => 'Egreso', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Orden de pago', 'width' => 15.0, 'align' => 'C'],
                ['label' => 'Nombre', 'width' => 50.0],
                ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Concepto'],
                ['label' => 'Medio de pago', 'width' => 21.0, 'align' => 'C'],
                ['label' => 'Estado', 'width' => 16.0, 'align' => 'C'],
            ],
            $rows,
            ['label' => 'TOTAL', 'values' => [$money($this->list->total()), '', '', '']],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
