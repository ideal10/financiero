<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: una fila por liquidación reversada, con todas las de la
 * búsqueda (no solo la página en pantalla) y su total.
 *
 *     $spreadsheet = (new ReversionSpreadsheet($issuer, $type, $search, $result['rows'], '12/12/2026 10:30'))->build();
 */
final readonly class ReversionSpreadsheet
{
    /** Excel no admite más caracteres en el nombre de una hoja. */
    private const string SHEET_NAME = 'Liquidaciones reversadas';

    /**
     * @param  list<array{number: int, date: string, third_party: string, third_party_name: string, value: float, concept: string, reversal_date: string, reversal_concept: string}>  $rows  las de ReversionRepository::search()
     * @param  string  $generatedAt  cuándo se generó, como sale bajo el título
     */
    public function __construct(
        private Issuer $issuer,
        private TipoLiquidacion $type,
        private ReversionSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public static function fileName(TipoLiquidacion $type): string
    {
        return 'reversiones_'.str_replace('-', '_', $type->value).'.xlsx';
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Liquidación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha liquidación', 'width' => 16, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Fecha reversión', 'width' => 16, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Concepto reversión', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto liquidación', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
        ];
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row([
            (string) $row['number'],
            $row['date'],
            $row['reversal_date'],
            $row['reversal_concept'],
            $row['concept'],
            $row['third_party'],
            $row['third_party_name'],
            $row['value'],
        ]), $this->rows);
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->type->title(),
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 REVERSIÓN' : "TOTAL {$count} REVERSIONES", 'values' => [7 => (float) array_sum(array_column($this->rows, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: self::SHEET_NAME,
            subject: 'Tesorería',
        ))->build();
    }
}
