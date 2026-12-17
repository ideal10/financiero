<?php

declare(strict_types=1);

namespace Modules\Contabilidad\RazonabilidadSaldos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Razonabilidad Saldos Finales screen, in the interface
 * palette (see ListingSpreadsheet): the entity, the title and the filters
 * on top, then every account of the report with the screen's columns
 * (account, name, closing balance and the review notice), the parent
 * accounts in bold as the screen shows them, and the count of accounts and
 * of those to review at the bottom.
 *
 * The legacy xlsvalidarchip.php sheet listed the opening balance and an
 * always empty CHIP balance instead of what the screen showed.
 *
 *     $spreadsheet = (new BalanceReasonablenessSpreadsheet($issuer, $result, $criteria, '01 - Central', '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class BalanceReasonablenessSpreadsheet
{
    public const string FILE_NAME = 'razonabilidad_saldos_finales.xlsx';

    /** The notice the screen shows beside the accounts whose balance goes against their nature. */
    public const string REVIEW_NOTICE = 'Revisar saldo o naturaleza de la cuenta';

    private const array COLUMNS = [
        ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre', 'width' => 50],
        ['title' => 'Saldo final', 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Estado saldo', 'width' => 38],
    ];

    /**
     * @param  string  $costCenterName  the filtered cost center as the filter shows it ("01 - Central"), blank for every cost center
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private BalanceReasonablenessResult $result,
        private BalanceReasonablenessCriteria $criteria,
        private string $costCenterName,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the sheet prints them, e.g. "Del 01/01/2026 al
     * 31/03/2026   ·   Centro de costo: 01 - Central".
     */
    public static function filterLabel(BalanceReasonablenessCriteria $criteria, string $costCenterName): string
    {
        $date = fn (string $value): string => implode('/', array_reverse(explode('-', $value)));
        $costCenter = $criteria->costCenter === '' ? 'Todos' : ($costCenterName !== '' ? $costCenterName : $criteria->costCenter);

        return 'Del '.$date($criteria->dateFrom).' al '.$date($criteria->dateTo).'   ·   Centro de costo: '.$costCenter;
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        $toReview = 0;
        foreach ($this->result->lines as $line) {
            $rows[] = ListingSpreadsheet::row(
                [$line->account, $line->name, $line->closingBalance, $line->needsReview ? self::REVIEW_NOTICE : ''],
                $line->isDetail ? '' : ListingSpreadsheet::BOLD,
            );
            $toReview += $line->needsReview ? 1 : 0;
        }
        $accounts = count($rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Razonabilidad saldos finales',
            self::filterLabel($this->criteria, $this->costCenterName),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            notes: [
                $accounts === 1 ? '1 cuenta' : "{$accounts} cuentas",
                $toReview === 1 ? '1 cuenta para revisar' : "{$toReview} cuentas para revisar",
            ],
            logoPath: $this->logoPath,
            sheetName: 'Razonabilidad saldos',
            subject: 'Contabilidad',
        ))->build();
    }
}
