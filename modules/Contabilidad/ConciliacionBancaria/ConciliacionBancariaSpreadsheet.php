<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Informe Conciliación screen, in the interface palette (see
 * ListingSpreadsheet): the entity, the title and the period on top; one
 * numbered row per bank account, with its amounts as numbers and its status
 * as text; the sums of every account at the bottom, and a note with how many
 * accounts there are of each status.
 *
 *     $spreadsheet = (new ConciliacionBancariaSpreadsheet($issuer, $lines, $criteria, '11/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class ConciliacionBancariaSpreadsheet
{
    public const string FILE_NAME = 'informe_conciliacion_bancaria.xlsx';

    private const array COLUMNS = [
        ['title' => 'N°', 'width' => 6, 'type' => ListingSpreadsheet::NUMBER],
        ['title' => 'Cuenta contable', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Banco', 'width' => 40],
        ['title' => 'Saldo extracto', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo extracto calc', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Diferencia', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo libros', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Estado', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  list<ConciliacionBancariaLine>  $lines
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private array $lines,
        private ConciliacionBancariaCriteria $criteria,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        foreach ($this->lines as $index => $line) {
            $rows[] = ListingSpreadsheet::row([
                $index + 1,
                $line->account,
                $line->bankName,
                $line->statementBalance,
                $line->calculatedBalance,
                $line->difference,
                $line->bookBalance,
                $line->status->label(),
            ]);
        }
        $count = count($this->lines);
        $sum = fn (callable $amount): float => array_sum(array_map($amount, $this->lines));
        $summary = self::statusSummary($this->lines);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Informe conciliación bancaria',
            'Del '.self::displayDate($this->criteria->dateFrom).' al '.self::displayDate($this->criteria->dateTo),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => $count === 1 ? 'TOTAL 1 CUENTA' : "TOTAL {$count} CUENTAS",
                'values' => [
                    3 => $sum(fn (ConciliacionBancariaLine $line): float => $line->statementBalance),
                    4 => $sum(fn (ConciliacionBancariaLine $line): float => $line->calculatedBalance),
                    5 => $sum(fn (ConciliacionBancariaLine $line): float => $line->difference),
                    6 => $sum(fn (ConciliacionBancariaLine $line): float => $line->bookBalance),
                ],
            ],
            notes: $summary !== '' ? [$summary] : [],
            logoPath: $this->logoPath,
            sheetName: 'Conciliación',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * How many accounts there are of each status, those with any: "2
     * Conciliado   ·   1 En Proceso".
     *
     * @param  list<ConciliacionBancariaLine>  $lines
     */
    public static function statusSummary(array $lines): string
    {
        $parts = [];
        foreach (self::statusCounts($lines) as $position => $count) {
            if ($count > 0) {
                $parts[] = $count.' '.ConciliacionBancariaStatus::cases()[$position]->label();
            }
        }

        return implode('   ·   ', $parts);
    }

    /**
     * How many accounts there are of each status, in the order of
     * ConciliacionBancariaStatus::cases().
     *
     * @param  list<ConciliacionBancariaLine>  $lines
     * @return list<int>
     */
    public static function statusCounts(array $lines): array
    {
        return array_map(
            fn (ConciliacionBancariaStatus $status): int => count(array_filter($lines, fn (ConciliacionBancariaLine $line): bool => $line->status === $status)),
            ConciliacionBancariaStatus::cases(),
        );
    }

    private static function displayDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
