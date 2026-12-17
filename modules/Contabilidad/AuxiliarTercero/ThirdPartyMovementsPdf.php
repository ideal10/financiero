<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTercero;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of Auxiliar por tercero, on the shared listing layout
 * (ListingPdf): the period and the third party in the header, the filters
 * and the balances in boxes, the opening balance, one row per voucher line
 * with its running balance and the totals. It replaces the legacy
 * pdfauxiliarcuentacon.php for this screen and shows the same columns.
 *
 *     $pdf = (new ThirdPartyMovementsPdf($issuer, $criteria, $result, Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output('auxiliar_tercero.pdf', 'I');
 */
final readonly class ThirdPartyMovementsPdf
{
    public const string FILE_NAME = 'auxiliar_tercero.pdf';

    public function __construct(
        private Issuer $issuer,
        private ThirdPartyMovementsCriteria $criteria,
        private ThirdPartyMovementsResult $movements,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = fn (float $amount): string => number_format($amount, 2);
        $totals = $this->movements->exportedTotals();

        $rows = [['cells' => ['', '', '', '', 'Saldo inicial', '', '', '', $money($totals['opening_balance'])], 'kind' => 'subtotal']];
        foreach ($this->movements->entries as $entry) {
            $rows[] = [
                self::date($entry->date),
                trim("{$entry->voucherTypeName} {$entry->voucherNumber}"),
                $entry->costCenter,
                trim("{$entry->account} {$entry->accountName}"),
                $entry->detail,
                $money(ThirdPartyMovementsResult::exported($entry->balanceBefore)),
                $money($entry->debit),
                $money($entry->credit),
                $money(ThirdPartyMovementsResult::exported($entry->balanceAfter)),
            ];
        }

        return new ListingPdf(
            $this->issuer,
            'Auxiliar por tercero',
            [
                'Tercero' => $this->criteria->thirdParty,
                'Desde' => self::date($this->criteria->dateFrom),
                'Hasta' => self::date($this->criteria->dateTo),
            ],
            [
                ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Comprobante', 'width' => 34.0],
                ['label' => 'CC', 'width' => 9.0, 'align' => 'C'],
                ['label' => 'Cuenta', 'width' => 45.0],
                ['label' => 'Detalle'],
                ['label' => 'Saldo anterior', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Débitos', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Créditos', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Saldo final', 'width' => 24.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'TOTALES', 'values' => [
                $money($totals['opening_balance']),
                $money($totals['total_debits']),
                $money($totals['total_credits']),
                $money($totals['closing_balance']),
            ]],
            [
                ['label' => 'Tercero', 'value' => implode(' - ', array_filter([$this->criteria->thirdParty, $this->movements->thirdPartyName]))],
                ['label' => 'Centro de costo', 'value' => $this->criteria->costCenter !== '' ? $this->criteria->costCenter : 'Todos', 'width' => 40.0],
                ['label' => 'Movimientos', 'value' => (string) count($this->movements->entries), 'width' => 30.0, 'align' => 'R'],
                ['label' => 'Saldo final', 'value' => $money($totals['closing_balance']), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
            ],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
        );
    }

    private static function date(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
