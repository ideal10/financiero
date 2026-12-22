<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the third-party search, in the interface palette (see
 * ListingSpreadsheet): every third party the filters find, with the columns
 * of tercerosExcel.php (item, document, company name, name) and the state;
 * inactive ones in grey.
 *
 * The search screen used tercerosExcel.php, which wrote the rows the
 * browser posted.
 */
final readonly class BusquedaTerceroSpreadsheet
{
    public const string FILE_NAME = 'listado_terceros_ideal.xlsx';

    private const array COLUMNS = [
        ['title' => 'Item', 'width' => 7, 'type' => ListingSpreadsheet::NUMBER],
        ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Razón social', 'width' => 45],
        ['title' => 'Nombre', 'width' => 45],
        ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  list<TerceroEncontrado>  $rows
     * @param  string  $type  the type and status filters of the search (BusquedaTerceroQuery::search())
     */
    public function __construct(
        private Issuer $issuer,
        private string $text,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
        private string $type = '',
        private string $status = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        foreach ($this->rows as $index => $row) {
            $rows[] = ListingSpreadsheet::row(
                [$index + 1, $row->document, $row->companyName, $row->name, $row->status === 'S' ? 'Activo' : 'Desactivado'],
                $row->status === 'S' ? '' : ListingSpreadsheet::MUTED,
            );
        }
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Listado de terceros',
            implode(' · ', array_filter([
                $this->text !== '' ? 'Búsqueda: '.$this->text : '',
                BusquedaTerceroQuery::TYPES[$this->type] ?? '',
                ['S' => 'Activos', 'N' => 'Desactivados'][$this->status] ?? '',
                $count === 1 ? '1 tercero' : number_format($count, 0, ',', '.').' terceros',
            ])),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            logoPath: $this->logoPath,
            sheetName: 'Terceros',
            subject: 'Tesorería',
        ))->build();
    }
}
