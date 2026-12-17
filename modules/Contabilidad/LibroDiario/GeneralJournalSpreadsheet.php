<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Libro diario, in the interface palette (see
 * ListingSpreadsheet): the entity, the title and the filters on top; a band
 * per date, voucher type or account (as the screen groups them) over its
 * lines, each with every column so the sheet can be filtered and sorted;
 * in the date order, the running totals between the dates; and the month's
 * totals at the bottom. The legacy button posted to cont-librodiarioexcel.php,
 * which does not exist.
 *
 *     $spreadsheet = (new GeneralJournalSpreadsheet($issuer, $result, $criteria, 'MARZO', 'Fecha', '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class GeneralJournalSpreadsheet
{
    public const string FILE_NAME = 'libro_diario.xlsx';

    private const array COLUMNS = [
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Tipo comprobante', 'width' => 22],
        ['title' => 'Número comprobante', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre cuenta', 'width' => 30],
        ['title' => 'CC', 'width' => 6, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Tercero', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre tercero', 'width' => 30],
        ['title' => 'Detalle', 'width' => 40],
        ['title' => 'Débitos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Créditos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $monthName  the month as the `meses` table names it
     * @param  string  $orderName  the order as the ORDENA_LIBROS domain names it
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private GeneralJournalResult $journal,
        private GeneralJournalCriteria $criteria,
        private string $monthName,
        private string $orderName,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the exports print them, e.g. "Periodo: MARZO 2026   ·
     * Ordenado por: Fecha   ·   Resumido".
     */
    public static function filterLabel(GeneralJournalCriteria $criteria, string $monthName, string $orderName): string
    {
        return implode('   ·   ', array_filter([
            'Periodo: '.($monthName !== '' ? $monthName : (string) $criteria->month).' '.$criteria->year,
            'Ordenado por: '.($orderName !== '' ? $orderName : (string) $criteria->order->value),
            $criteria->summarized ? 'Resumido' : '',
        ]));
    }

    /**
     * Whether a running total goes before this line: in the date order, at
     * each date but the first, as the legacy screen showed it.
     */
    public static function showsRunningTotal(GeneralJournalCriteria $criteria, int $index, GeneralJournalEntry $entry): bool
    {
        return $criteria->order === GeneralJournalOrder::ByDate && $index > 0 && $entry->startsGroup;
    }

    /**
     * The band over a group of lines: the date as d/m/Y in the date order,
     * the voucher type or the account otherwise.
     */
    public static function bandLabel(GeneralJournalCriteria $criteria, GeneralJournalEntry $entry): string
    {
        return $criteria->order === GeneralJournalOrder::ByDate
            ? implode('/', array_reverse(explode('-', $entry->group)))
            : $entry->group;
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        foreach ($this->journal->entries as $index => $entry) {
            if (self::showsRunningTotal($this->criteria, $index, $entry)) {
                $rows[] = ListingSpreadsheet::row(['Acumulado', null, null, null, null, null, null, null, null, $entry->debitsBefore, $entry->creditsBefore], ListingSpreadsheet::SUBTOTAL);
            }
            if ($entry->startsGroup) {
                $rows[] = ListingSpreadsheet::row([self::bandLabel($this->criteria, $entry)], ListingSpreadsheet::GROUP);
            }
            $rows[] = ListingSpreadsheet::row([
                $entry->date,
                $entry->voucherTypeName,
                $entry->voucherNumber,
                $entry->account,
                $entry->accountName,
                $entry->costCenter,
                $entry->thirdParty,
                $entry->thirdPartyName,
                $entry->detail,
                $entry->debit,
                $entry->credit,
            ]);
        }
        $lines = count($this->journal->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Libro diario',
            self::filterLabel($this->criteria, $this->monthName, $this->orderName),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => $lines === 1 ? 'TOTAL 1 LÍNEA' : "TOTAL {$lines} LÍNEAS",
                'values' => [9 => $this->journal->totalDebits, 10 => $this->journal->totalCredits],
            ],
            logoPath: $this->logoPath,
            sheetName: 'Libro diario',
            subject: 'Contabilidad',
        ))->build();
    }
}
