<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Ingresos bienes y servicios Buscar screen, on the shared
 * listing layout: the entity (with its logo), the title and the filters on
 * top, then one row per receipt in the columns of the screen's table (plus
 * the taxpayer's document), the annulled and reversed ones in grey, and the
 * total of the others at the bottom. Every receipt of the search is listed.
 *
 *     $spreadsheet = (new IngresoSpreadsheet($issuer, $search, $repository->search($search), '12/12/2026 10:30'))->build();
 */
final readonly class IngresoSpreadsheet
{
    public const string FILE_NAME = 'ingresos_bienes_servicios.xlsx';

    /** Status => label; any other status is shown as it is stored. */
    private const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado'];

    /** The statuses left out of the total. */
    private const array VOID_STATUSES = ['N', 'R'];

    /**
     * @param  list<array{number: string, settlement: string, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string}>  $rows  as ReceiptRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private IngresoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'No recibo', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'No liquidación', 'width' => 13, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contribuyente', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = [];
        $total = 0.0;
        $counted = 0;
        foreach ($this->rows as $receipt) {
            $isVoid = in_array($receipt['status'], self::VOID_STATUSES, true);
            if (! $isVoid) {
                $total += $receipt['value'];
                $counted++;
            }
            $rows[] = ListingSpreadsheet::row([
                $receipt['number'],
                $receipt['settlement'],
                $receipt['date'],
                $receipt['concept'],
                $receipt['third_party'],
                $receipt['third_party_name'],
                $receipt['value'],
                self::STATUSES[$receipt['status']] ?? $receipt['status'],
            ], $isVoid ? ListingSpreadsheet::MUTED : '');
        }

        $void = count($this->rows) - $counted;
        $notes = match (true) {
            $void === 0 => [],
            $void === 1 => ['1 recibo anulado o reversado, fuera del total'],
            default => ["{$void} recibos anulados o reversados, fuera del total"],
        };

        return (new ListingSpreadsheet(
            $this->issuer,
            'Ingresos bienes y servicios',
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $counted === 1 ? 'TOTAL 1 RECIBO' : "TOTAL {$counted} RECIBOS", 'values' => [6 => $total]],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: 'Ingresos',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were searched by: the number, the concept or the
     * document, which replace the dates, or the dates.
     */
    public function filterLabel(): string
    {
        $parts = array_filter([
            $this->search->number !== '' ? 'Recibo: '.$this->search->number : '',
            $this->search->concept !== '' ? 'Concepto: '.$this->search->concept : '',
            $this->search->document !== '' ? 'Documento: '.$this->search->document : '',
        ]);
        if ($parts !== []) {
            return implode('   ·   ', $parts);
        }

        return match (true) {
            $this->search->dateFrom !== '' && $this->search->dateTo !== '' => 'Del '.self::displayDate($this->search->dateFrom).' al '.self::displayDate($this->search->dateTo),
            $this->search->dateFrom !== '' => 'Desde '.self::displayDate($this->search->dateFrom),
            $this->search->dateTo !== '' => 'Hasta '.self::displayDate($this->search->dateTo),
            default => 'Sin filtros',
        };
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
