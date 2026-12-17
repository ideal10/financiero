<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\TrialBalanceCriteria;
use Modules\Contabilidad\BalancePrueba\TrialBalancePdf;
use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Pdf\TitleCase;

/**
 * The PDF of the trial balance by third party on the shared listing layout
 * (see ListingPdf): the period and the level in the header, the account
 * range and the cost centers as summary boxes, the accounts in the order of
 * the screen with each account at the level that has third parties as a
 * band over them (document, name, debits and credits), and the report's
 * totals. It replaces the plain trial balance PDF the screen printed, which
 * listed the third parties as if they were accounts.
 *
 *     $pdf = (new TrialBalanceByThirdPartyPdf($issuer, $result, $criteria, Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output(TrialBalanceByThirdPartyPdf::FILE_NAME, 'I');
 */
final readonly class TrialBalanceByThirdPartyPdf
{
    public const string FILE_NAME = 'balance_de_prueba_por_tercero.pdf';

    public function __construct(
        private Issuer $issuer,
        private TrialBalanceByThirdPartyResult $result,
        private TrialBalanceCriteria $criteria,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $amount = TrialBalancePdf::amount(...);
        $balance = $this->result->balance;

        $rows = [];
        foreach ($balance->lines as $line) {
            $thirdParties = $this->result->thirdPartiesOf($line);
            $cells = [$line->accountCode, TitleCase::convert($line->accountName), $amount($line->openingBalance), $amount($line->debits), $amount($line->credits), $amount($line->closingBalance)];
            $rows[] = ['cells' => $cells, 'kind' => match (true) {
                ! $balance->isDetail($line) => 'bold',
                $thirdParties !== [] => 'group',
                default => '',
            }];
            foreach ($thirdParties as $entry) {
                $rows[] = [$entry->thirdParty, TitleCase::convert($entry->thirdPartyName), '', $amount($entry->debits), $amount($entry->credits), ''];
            }
        }
        $totals = $balance->exportedTotals();

        return new ListingPdf(
            $this->issuer,
            'Balance de prueba por tercero',
            [
                'Desde' => TrialBalanceByThirdPartySpreadsheet::date($this->criteria->dateFrom),
                'Hasta' => TrialBalanceByThirdPartySpreadsheet::date($this->criteria->dateTo),
                'Nivel' => (string) $this->criteria->level,
            ],
            TrialBalancePdf::columns('Código', 'Cuenta / tercero'),
            $rows,
            [
                'label' => 'TOTALES',
                'values' => [$amount($totals['opening_balance']), $amount($totals['debits']), $amount($totals['credits']), $amount($totals['closing_balance'])],
            ],
            [
                ['label' => 'Cuentas', 'value' => TrialBalanceByThirdPartySpreadsheet::accountRange($this->criteria)],
                ['label' => 'Centros de costo', 'value' => TrialBalanceByThirdPartySpreadsheet::costCenters($this->criteria)],
            ],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
        );
    }
}
