<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the screens that list cash receipts, Recibo de caja › Buscar
 * (teso-buscarecibocaja.php) and Anular recibo de caja
 * (teso-anularecibocaja.php), on the shared listing layout: the entity (with
 * its logo), the title and the filters on top, then one row per receipt with
 * its taxpayer, address, value and status (the annulled and reversed ones in
 * grey), and the total of the others at the bottom. Every receipt of the
 * search is listed, not only the page on screen.
 *
 *     $spreadsheet = (new CashReceiptSpreadsheet($issuer, $search, $rows, '11/12/2026 10:30'))->build();
 *     $spreadsheet = (new CashReceiptSpreadsheet($issuer, $annulmentSearch, $rows, $now, title: 'Anular recibos de caja'))->build();
 */
final readonly class CashReceiptSpreadsheet
{
    public const string FILE_NAME = 'recibos_caja.xlsx';

    /** Status => label; any other status is shown as it is stored. */
    private const array STATUSES = ['S' => 'Activo', 'P' => 'Pago', 'N' => 'Anulado', 'R' => 'Reversado'];

    /** The statuses left out of the totals. */
    private const array VOID_STATUSES = ['N', 'R'];

    /**
     * @param  list<array{number: string, concept: string, date: string, third_party: string, third_party_name: string, address: string, value: float, settlement: string, type: string, type_label: string, status: string}>  $rows  as CashReceiptRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     * @param  string  $title  the title under the entity, printed in capitals
     */
    public function __construct(
        private Issuer $issuer,
        private CashReceiptFilters $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
        private string $title = 'Recibos de caja',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Recibo', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Tipo', 'width' => 18, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contribuyente', 'width' => 32, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Dirección', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'N° liquidación', 'width' => 13, 'type' => ListingSpreadsheet::NUMBER],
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
                $receipt['date'],
                $receipt['type_label'],
                $receipt['third_party'],
                $receipt['third_party_name'],
                $receipt['address'],
                $receipt['concept'],
                $receipt['value'],
                $receipt['settlement'],
                self::statusLabel($receipt['status']),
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
            $this->title,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $counted === 1 ? 'TOTAL 1 RECIBO' : "TOTAL {$counted} RECIBOS", 'values' => [7 => $total]],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: 'Recibos de caja',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were searched by, as the filters describe it.
     */
    public function filterLabel(): string
    {
        return $this->search->filterLabel();
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }
}
