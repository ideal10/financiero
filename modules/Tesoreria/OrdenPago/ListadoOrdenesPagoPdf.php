<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OrdenPago;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the accounts-payable settlements screen's (liquidaciones CxP)
 * list of payment orders on the shared listing layout (see ListingPdf): one
 * row each, with its fiscal year, budget registration, beneficiary,
 * concept, amount, date and status (annulled ones in grey), and the total.
 *
 *     $pdf = (new ListadoOrdenesPagoPdf($issuer, $list, '05/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1', '05/12/2026 10:30'))->build();
 *     $pdf->render()->Output(ListadoOrdenesPagoPdf::FILE_NAME, 'I');
 */
final readonly class ListadoOrdenesPagoPdf
{
    public const string FILE_NAME = 'liquidaciones_cxp.pdf';

    /**
     * @param  string  $date  the export date shown in the header
     */
    public function __construct(
        private Issuer $issuer,
        private ListadoOrdenesPago $list,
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
                $row['fiscalYear'],
                $row['budgetRegistration'],
                $row['beneficiary'],
                $row['concept'],
                $money($row['amount']),
                $row['date'],
                $row['status'],
            ],
            'kind' => $row['status'] === 'Anulado' ? 'muted' : '',
        ], $this->list->rows);

        return new ListingPdf(
            $this->issuer,
            'Liquidaciones CxP',
            [
                'Fecha' => $this->date,
                'Liquidaciones' => (string) count($this->list->rows),
                'Total' => $money($this->list->total()),
            ],
            [
                ['label' => 'Orden de pago', 'width' => 15.0, 'align' => 'C'],
                ['label' => 'Vigencia', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Número RP', 'width' => 15.0, 'align' => 'C'],
                ['label' => 'Tercero', 'width' => 50.0],
                ['label' => 'Detalle'],
                ['label' => 'Valor', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Estado', 'width' => 16.0, 'align' => 'C'],
            ],
            $rows,
            ['label' => 'TOTAL', 'values' => [$money($this->list->total()), '', '']],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
