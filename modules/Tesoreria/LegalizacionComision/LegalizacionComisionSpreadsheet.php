<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar, que la pantalla anterior no tenía: una fila por
 * legalización encontrada (todas las páginas); las anuladas, en gris y fuera del
 * total.
 */
final readonly class LegalizacionComisionSpreadsheet
{
    public const string FILE_NAME = 'legalizaciones_comision.xlsx';

    public const string TITLE = 'Legalizaciones de comisión';

    /**
     * @param  list<array{number: int, date: string, obligation: string, third_party: string, third_party_name: string, settleable: float, value: float, detail: string, attachments: int, status: string}>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private LegalizacionComisionSearch $search,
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
            ['title' => 'Detalle', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Por legalizar', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Legalizado', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Anexos', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = [];
        $settleable = $settled = 0.0;
        $counted = 0;
        foreach ($this->rows as $row) {
            $isVoid = $row['status'] !== 'S';
            if (! $isVoid) {
                $settleable += $row['settleable'];
                $settled += $row['value'];
                $counted++;
            }
            $rows[] = ListingSpreadsheet::row([
                $row['number'],
                $row['date'],
                $row['obligation'],
                $row['third_party'],
                $row['third_party_name'],
                $row['detail'],
                $row['settleable'],
                $row['value'],
                $row['attachments'],
                LegalizacionComisionDetail::STATUSES[$row['status']] ?? 'Reversado',
            ], $isVoid ? ListingSpreadsheet::MUTED : '');
        }
        $void = count($this->rows) - $counted;

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $counted === 1 ? 'TOTAL 1 LEGALIZACIÓN' : "TOTAL {$counted} LEGALIZACIONES", 'values' => [6 => round($settleable, 2), 7 => round($settled, 2)]],
            notes: match (true) {
                $void === 0 => [],
                $void === 1 => ['1 legalización anulada, fuera del total'],
                default => ["{$void} legalizaciones anuladas, fuera del total"],
            },
            logoPath: $this->logoPath,
            sheetName: 'Legalizaciones',
            subject: 'Tesorería',
        ))->build();
    }
}
