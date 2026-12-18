<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Buscar (new: the legacy screen had none): the withholdings
 * the filters find, with the columns the list shows, on the shared listing
 * layout. Inactive ones are greyed.
 *
 *     $spreadsheet = (new RetencionPagoSpreadsheet($issuer, $search, $repository->search($search), '12/12/2026 10:30'))->build();
 */
final readonly class RetencionPagoSpreadsheet
{
    public const string FILE_NAME = 'retenciones_pago.xlsx';

    public const string TITLE = 'Retenciones de pago';

    /**
     * @param  list<array{code: string, name: string, type_label: string, status: string, account: string, classifier_account: string}>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private RetencionPagoSearch $search,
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
            ['title' => 'Cuenta presupuestal', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cuenta clasificadora', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tipo', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(fn (array $row): array => ListingSpreadsheet::row(
            [$row['code'], $row['name'], $row['account'], $row['classifier_account'], $row['type_label'], $row['status'] === 'S' ? 'ACTIVO' : 'INACTIVO'],
            $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            notes: [$count === 1 ? '1 retención.' : "{$count} retenciones."],
            logoPath: $this->logoPath,
            sheetName: 'Retenciones de pago',
            subject: 'Tesorería',
        ))->build();
    }
}
