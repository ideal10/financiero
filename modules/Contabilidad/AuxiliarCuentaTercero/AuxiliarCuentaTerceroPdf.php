<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of Auxiliar por cuenta y tercero, on the shared listing layout
 * (ListingPdf): the period in the header, the filters in boxes, each account
 * as a band over its third parties (opening balance, debits, credits and
 * balance) with the account's subtotal, and the totals of the report. It
 * replaces the legacy pdfauxiliarcuentacon.php for this screen, with the
 * amounts rounded to cents as the screen handed them to it.
 *
 *     $pdf = (new AuxiliarCuentaTerceroPdf($issuer, $criteria, $result, Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output('auxiliar_cuenta_tercero.pdf', 'I');
 */
final readonly class AuxiliarCuentaTerceroPdf
{
    public const string FILE_NAME = 'auxiliar_cuenta_tercero.pdf';

    public function __construct(
        private Issuer $issuer,
        private AuxiliarCuentaTerceroCriteria $criteria,
        private AuxiliarCuentaTerceroResult $report,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = fn (float $amount): string => number_format($amount, 2);
        $line = fn (float $amount): string => $money(AuxiliarCuentaTerceroResult::exportedLineAmount($amount));

        $rows = [];
        foreach ($this->report->byAccount() as $group) {
            $rows[] = ['cells' => ["{$group['account']} - {$group['account_name']}"], 'kind' => 'group'];
            foreach ($group['lines'] as $balance) {
                $rows[] = [
                    $balance->thirdParty,
                    $balance->thirdPartyName,
                    $line($balance->openingBalance),
                    $line($balance->debits),
                    $line($balance->credits),
                    $line($balance->closingBalance),
                ];
            }
            $rows[] = ['cells' => ['', 'Total cuenta '.$group['account'], $money($group['opening_balance']), $money($group['debits']), $money($group['credits']), $money($group['closing_balance'])], 'kind' => 'subtotal'];
        }
        $totals = $this->report->exportedTotals();

        return new ListingPdf(
            $this->issuer,
            'Auxiliar por cuenta y tercero',
            [
                'Desde' => self::date($this->criteria->dateFrom),
                'Hasta' => self::date($this->criteria->dateTo),
                'Líneas' => (string) count($this->report->lines),
            ],
            [
                ['label' => 'Tercero', 'width' => 28.0, 'align' => 'C'],
                ['label' => 'Nombre tercero'],
                ['label' => 'Saldo inicial', 'width' => 30.0, 'align' => 'R'],
                ['label' => 'Débitos', 'width' => 30.0, 'align' => 'R'],
                ['label' => 'Créditos', 'width' => 30.0, 'align' => 'R'],
                ['label' => 'Saldo', 'width' => 30.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'TOTALES', 'values' => [
                $money($totals['opening_balance']),
                $money($totals['debits']),
                $money($totals['credits']),
                $money($totals['closing_balance']),
            ]],
            [
                ['label' => 'Cuentas', 'value' => AuxiliarCuentaTerceroSpreadsheet::accountsLabel($this->criteria)],
                ['label' => 'Tercero', 'value' => $this->criteria->thirdParty !== '' ? $this->criteria->thirdParty : 'Todos', 'width' => 40.0],
                ['label' => 'Centro de costo', 'value' => $this->criteria->costCenter !== '' ? $this->criteria->costCenter : 'Todos', 'width' => 35.0],
                ['label' => 'Consolidación', 'value' => $this->criteria->consolidated ? 'Incluida' : 'Sin consolidación', 'width' => 35.0],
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
