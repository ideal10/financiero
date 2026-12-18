<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Buscar screen (the legacy screen had none), on the
 * shared listing layout: one row per refund the filters find (every page),
 * in the columns of the screen's table, the annulled ones in grey and out
 * of the total.
 *
 *     $spreadsheet = (new DevolucionComisionSpreadsheet($issuer, $search, $repository->search($search)['rows'], '12/12/2026 10:30'))->build();
 */
final readonly class DevolucionComisionSpreadsheet
{
    public const string FILE_NAME = 'devoluciones_comision.xlsx';

    public const string TITLE = 'Devoluciones de comisión';

    /**
     * @param  list<array{number: int, date: string, obligation: string, third_party: string, third_party_name: string, obligation_value: float, value: float, detail: string, status: string}>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private DevolucionComisionSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Consecutivo', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Obligación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Beneficiario', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor obligación', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Valor devolución', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Detalle', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = [];
        $obligationTotal = $refundTotal = 0.0;
        $counted = 0;
        foreach ($this->rows as $refund) {
            $isVoid = $refund['status'] !== 'S';
            if (! $isVoid) {
                $obligationTotal += $refund['obligation_value'];
                $refundTotal += $refund['value'];
                $counted++;
            }
            $rows[] = ListingSpreadsheet::row([
                $refund['number'],
                $refund['date'],
                $refund['obligation'],
                $refund['third_party'],
                $refund['third_party_name'],
                $refund['obligation_value'],
                $refund['value'],
                $refund['detail'],
                DevolucionComisionDetail::STATUSES[$refund['status']] ?? 'Reversado',
            ], $isVoid ? ListingSpreadsheet::MUTED : '');
        }

        $void = count($this->rows) - $counted;
        $notes = match (true) {
            $void === 0 => [],
            $void === 1 => ['1 devolución anulada, fuera del total'],
            default => ["{$void} devoluciones anuladas, fuera del total"],
        };

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $counted === 1 ? 'TOTAL 1 DEVOLUCIÓN' : "TOTAL {$counted} DEVOLUCIONES", 'values' => [5 => $obligationTotal, 6 => $refundTotal]],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: 'Devoluciones',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were searched by; a single date does not filter, so it is not shown.
     */
    public function filterLabel(): string
    {
        $parts = array_filter([
            $this->search->text !== '' ? 'Buscar: '.$this->search->text : '',
            $this->search->filtersByDate() ? 'Del '.self::displayDate($this->search->dateFrom).' al '.self::displayDate($this->search->dateTo) : '',
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
