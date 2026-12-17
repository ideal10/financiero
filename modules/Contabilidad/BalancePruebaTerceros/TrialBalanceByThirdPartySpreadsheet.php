<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\TrialBalanceCriteria;
use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the trial balance by third party, in the interface palette
 * (see ListingSpreadsheet): the entity, the title and the filters on top;
 * the accounts in the order of the screen, the Mayor ones (above the
 * report's level) in bold and each account at the level that has third
 * parties as a band over them, with the third party's document and name and
 * its debits and credits; and the report's totals at the bottom, which
 * leave the third parties out as the screen does. The legacy Excel
 * (cont-balancepruebaexcel.php) had no totals.
 *
 *     $spreadsheet = (new TrialBalanceByThirdPartySpreadsheet($issuer, $result, $criteria, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class TrialBalanceByThirdPartySpreadsheet
{
    public const string FILE_NAME = 'balance_de_prueba_por_tercero.xlsx';

    private const array COLUMNS = [
        ['title' => 'Código', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Cuenta / tercero', 'width' => 48],
        ['title' => 'Saldo anterior', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Débitos', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Créditos', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo final', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private TrialBalanceByThirdPartyResult $result,
        private TrialBalanceCriteria $criteria,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the exports print them, e.g. "Del 01/01/2026 al
     * 31/03/2026   ·   Nivel 5   ·   Cuentas: Todas   ·   Centros de costo: Todos".
     */
    public static function filterLabel(TrialBalanceCriteria $criteria): string
    {
        return 'Del '.self::date($criteria->dateFrom).' al '.self::date($criteria->dateTo)
            .'   ·   Nivel '.$criteria->level
            .'   ·   Cuentas: '.self::accountRange($criteria)
            .'   ·   Centros de costo: '.self::costCenters($criteria);
    }

    /**
     * "from - to", one end alone when the other is missing, or "Todas".
     */
    public static function accountRange(TrialBalanceCriteria $criteria): string
    {
        $ends = array_filter([$criteria->accountFrom, $criteria->accountTo], fn (string $end): bool => $end !== '');

        return $ends === [] ? 'Todas' : implode(' - ', array_unique($ends));
    }

    /**
     * The chosen cost center codes, or "Todos".
     */
    public static function costCenters(TrialBalanceCriteria $criteria): string
    {
        return $criteria->costCenters === [] ? 'Todos' : implode(', ', $criteria->costCenters);
    }

    /**
     * Y-m-d as d/m/Y.
     */
    public static function date(string $value): string
    {
        return implode('/', array_reverse(explode('-', $value)));
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        $balance = $this->result->balance;
        foreach ($balance->lines as $line) {
            $thirdParties = $this->result->thirdPartiesOf($line);
            $kind = match (true) {
                ! $balance->isDetail($line) => ListingSpreadsheet::BOLD,
                $thirdParties !== [] => ListingSpreadsheet::GROUP,
                default => '',
            };
            $rows[] = ListingSpreadsheet::row([$line->accountCode, $line->accountName, $line->openingBalance, $line->debits, $line->credits, $line->closingBalance], $kind);
            foreach ($thirdParties as $entry) {
                $rows[] = ListingSpreadsheet::row([$entry->thirdParty, $entry->thirdPartyName, null, $entry->debits, $entry->credits, null]);
            }
        }
        $totals = $balance->exportedTotals();
        $count = count($balance->lines);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Balance de prueba por tercero',
            self::filterLabel($this->criteria),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => 'TOTALES',
                'values' => [2 => $totals['opening_balance'], 3 => $totals['debits'], 4 => $totals['credits'], 5 => $totals['closing_balance']],
            ],
            notes: [$count === 1 ? '1 cuenta' : "{$count} cuentas"],
            logoPath: $this->logoPath,
            sheetName: 'Balance por tercero',
            subject: 'Contabilidad',
        ))->build();
    }
}
