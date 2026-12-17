<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of Movimientos por periodo on the shared listing layout (see
 * ListingPdf): the period and the voucher type in the header, a band per
 * voucher over its lines (account, cost center, third party, detail,
 * debits and credits) and the period's totals. It replaces the legacy
 * pdfauxiliarcuentacon.php, which printed the lines the screen posted.
 *
 *     $pdf = (new MovimientosPeriodoPdf($issuer, $result, $criteria, 'Recibo de caja', Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output(MovimientosPeriodoPdf::FILE_NAME, 'I');
 */
final readonly class MovimientosPeriodoPdf
{
    public const string FILE_NAME = 'movimientos_por_periodo.pdf';

    public function __construct(
        private Issuer $issuer,
        private MovimientosPeriodoResult $movements,
        private MovimientosPeriodoCriteria $criteria,
        private string $voucherTypeName,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $date = fn (string $value): string => implode('/', array_reverse(explode('-', $value)));
        $money = fn (float $value): string => number_format($value, 2);

        $rows = [];
        foreach ($this->movements->entries as $entry) {
            if ($entry->startsVoucher) {
                $rows[] = ['cells' => [$date($entry->date).'   ·   '.$entry->voucherTypeName.' '.$entry->voucherNumber], 'kind' => 'group'];
            }
            $rows[] = [
                $entry->account,
                $entry->accountName,
                $entry->costCenter,
                trim($entry->thirdParty.' '.$entry->thirdPartyName),
                $entry->detail,
                $money($entry->debit),
                $money($entry->credit),
            ];
        }

        return new ListingPdf(
            $this->issuer,
            'Movimientos por periodo',
            [
                'Desde' => $date($this->criteria->dateFrom),
                'Hasta' => $date($this->criteria->dateTo),
                'Tipo' => $this->criteria->voucherType === '' ? 'Todos' : ($this->voucherTypeName !== '' ? $this->voucherTypeName : $this->criteria->voucherType),
            ],
            [
                ['label' => 'Cuenta', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Nombre cuenta', 'width' => 45.0],
                ['label' => 'CC', 'width' => 9.0, 'align' => 'C'],
                ['label' => 'Tercero', 'width' => 50.0],
                ['label' => 'Detalle'],
                ['label' => 'Débitos', 'width' => 26.0, 'align' => 'R'],
                ['label' => 'Créditos', 'width' => 26.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'TOTAL', 'values' => [$money($this->movements->totalDebits), $money($this->movements->totalCredits)]],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
