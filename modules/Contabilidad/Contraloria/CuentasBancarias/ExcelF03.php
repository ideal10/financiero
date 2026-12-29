<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\CuentasBancarias;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Contabilidad\Contraloria\Fecha;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** The F03 as a listing in Excel, account numbers kept as text. */
final class ExcelF03
{
    /**
     * @param  list<CuentaBancariaF03>  $rows
     */
    public static function build(Issuer $issuer, FiltrosF03 $filters, array $rows, string $generatedAt, string $logoPath = ''): Spreadsheet
    {
        $amount = static fn (string $title): array => ['title' => $title, 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT];
        $columns = [
            ['title' => 'Banco o entidad financiera', 'width' => 38],
            ['title' => 'Código contable', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cuenta No.', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Destinación de la cuenta', 'width' => 48],
            $amount('Ingresos'),
            $amount('Saldo libro contabilidad'),
            $amount('Saldo extracto bancario'),
            $amount('Saldo libro Tesorería'),
        ];

        return (new ListingSpreadsheet(
            $issuer,
            'Formato F03 - Cuentas bancarias',
            'Del '.Fecha::dmy($filters->dateFrom).' al '.Fecha::dmy($filters->dateTo),
            $columns,
            array_map(static fn (CuentaBancariaF03 $row): array => ListingSpreadsheet::row($row->cells()), $rows),
            $generatedAt,
            logoPath: $logoPath,
        ))->build();
    }

    public static function fileName(FiltrosF03 $filters): string
    {
        return str_replace('.csv', '.xlsx', CsvF03::fileName($filters));
    }
}
