<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the annual procurement plan search screen's list, in the
 * interface palette (see ListingSpreadsheet): one row per entry with the
 * screen's columns plus its UNSPSC codes, and the totals of the estimated
 * and current-year values.
 *
 *     $spreadsheet = (new ListadoPaaSpreadsheet($issuer, $list, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class ListadoPaaSpreadsheet
{
    public const string FILE_NAME = 'plan_anual_adquisiciones.xlsx';

    private const array COLUMNS = [
        ['title' => 'Código', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Descripción', 'width' => 50],
        ['title' => 'Fecha inicio', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Duración estimada', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Modalidad', 'width' => 26],
        ['title' => 'Fuente', 'width' => 24],
        ['title' => 'Valor estimado', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Valor estimado vigencia actual', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Códigos UNSPSC', 'width' => 22],
        ['title' => 'Responsable', 'width' => 32],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     * @param  string  $scope  which entries they are ("vigencia 2026"), added to the title
     */
    public function __construct(
        private Issuer $issuer,
        private ListadoPaa $list,
        private string $generatedAt,
        private string $logoPath = '',
        private string $scope = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (array $row): array => ListingSpreadsheet::row([
            $row['code'],
            $row['description'],
            $row['startDate'],
            $row['duration'],
            $row['procurementMethod'],
            $row['fundingSource'],
            $row['estimatedValue'],
            $row['currentYearValue'],
            $row['unspscCodes'],
            $row['responsible'],
        ]), $this->list->rows);
        $count = count($this->list->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Plan anual de adquisiciones'.($this->scope === '' ? '' : ' - '.$this->scope),
            $count === 1 ? '1 adquisición' : "{$count} adquisiciones",
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [6 => $this->list->estimatedTotal(), 7 => $this->list->currentYearTotal()]],
            logoPath: $this->logoPath,
            sheetName: 'Plan anual',
            subject: 'Planeación',
        ))->build();
    }
}
