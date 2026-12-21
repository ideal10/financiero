<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Buscar: the property tax income codes the filter finds, with
 * the columns the list shows, on the shared listing layout. Inactive ones
 * are greyed. The legacy button posted to teso-buscaingresosexcel.php,
 * which exported the general income codes (`tesoingresos`), not these.
 *
 *     $spreadsheet = (new IngresoPredialSpreadsheet($issuer, $search, $repository->search($search), '21/12/2026 10:30'))->build();
 */
final readonly class IngresoPredialSpreadsheet
{
    public const string FILE_NAME = 'ingresos_predial.xlsx';

    public const string TITLE = 'Ingresos predial';

    /**
     * @param  list<IngresoPredial>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private IngresoPredialSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Presupuesto', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Concepto', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tipo ingreso', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(static fn (IngresoPredial $row): array => ListingSpreadsheet::row(
            [$row->code, $row->name, $row->budgetAccount, $row->concept, $row->incomeType, $row->isActive() ? 'ACTIVO' : 'INACTIVO'],
            $row->isActive() ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            notes: [$count === 1 ? '1 ingreso.' : "{$count} ingresos."],
            logoPath: $this->logoPath,
            sheetName: 'Ingresos predial',
            subject: 'Tesorería',
        ))->build();
    }
}
