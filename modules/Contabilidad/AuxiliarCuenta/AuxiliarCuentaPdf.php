<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The account ledger's PDF in the shared listing layout (ListingPdf), with
 * what the legacy pdfauxiliarcuentacon.php printed: one row per entry with
 * the date, the voucher, the third party, the cost center and the running
 * balance, and the totals. The account, the period and the options go in
 * the header and the summary boxes.
 *
 *     $pdf = (new AuxiliarCuentaPdf($issuer, $criteria, $ledger, Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output(AuxiliarCuentaPdf::FILE_NAME, 'I');
 */
final readonly class AuxiliarCuentaPdf
{
    public const string FILE_NAME = 'auxiliar_cuenta.pdf';

    public function __construct(
        private Issuer $issuer,
        private AuxiliarCuentaCriteria $criteria,
        private AuxiliarCuentaResult $ledger,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = fn (float $amount): string => number_format($amount, 2);
        $rows = array_map(fn (AuxiliarCuentaEntry $entry): array => [
            AuxiliarCuentaSpreadsheet::displayDate($entry->date),
            trim("{$entry->voucherTypeName} {$entry->voucherNumber}"),
            trim("{$entry->thirdParty} - {$entry->thirdPartyName}", ' -'),
            $entry->detail,
            $entry->costCenter,
            $money(AuxiliarCuentaResult::exported($entry->balanceBefore)),
            $money($entry->debit),
            $money($entry->credit),
            $money(AuxiliarCuentaResult::exported($entry->balanceAfter)),
        ], $this->ledger->entries);
        $totals = $this->ledger->exportedTotals();

        $options = array_keys(array_filter([
            'Resumido' => $this->criteria->summarized,
            'Sin reversión' => $this->criteria->withoutReversals,
            'Consolidado' => $this->criteria->consolidated,
            'Con cierre' => $this->criteria->includeClosing,
        ]));

        return new ListingPdf(
            $this->issuer,
            'Auxiliar por cuenta',
            [
                'Desde' => AuxiliarCuentaSpreadsheet::displayDate($this->criteria->dateFrom),
                'Hasta' => AuxiliarCuentaSpreadsheet::displayDate($this->criteria->dateTo),
                'Movimientos' => (string) count($this->ledger->entries),
            ],
            [
                ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Comprobante', 'width' => 30.0],
                ['label' => 'Tercero', 'width' => 50.0],
                ['label' => 'Detalle'],
                ['label' => 'CC', 'width' => 9.0, 'align' => 'C'],
                ['label' => 'Saldo anterior', 'width' => 25.0, 'align' => 'R'],
                ['label' => 'Débito', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Crédito', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Nuevo saldo', 'width' => 25.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'TOTALES', 'values' => [$money($totals['opening_balance']), $money($totals['total_debits']), $money($totals['total_credits']), $money($totals['closing_balance'])]],
            [
                ['label' => 'Cuenta', 'value' => trim("{$this->ledger->account} - {$this->ledger->accountName}", ' -')],
                ['label' => 'Centro de costo', 'value' => $this->criteria->costCenter === '' ? 'Todos' : $this->criteria->costCenter, 'width' => 35.0],
                ['label' => 'Opciones', 'value' => $options === [] ? 'Ninguna' : implode(', ', $options), 'width' => 70.0],
            ],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
        );
    }
}
