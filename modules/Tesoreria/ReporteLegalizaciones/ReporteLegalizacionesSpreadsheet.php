<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReporteLegalizaciones;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte: una fila por obligación de comisión, con los números de sus
 * legalizaciones y devoluciones, y los totales.
 */
final readonly class ReporteLegalizacionesSpreadsheet
{
    public const string FILE_NAME = 'reporte_legalizaciones.xlsx';

    public const string TITLE = 'Reporte de legalizaciones de comisión';

    /**
     * @param  list<Comision>  $commissions
     */
    public function __construct(
        private Issuer $issuer,
        private ReporteLegalizacionesSearch $search,
        private array $commissions,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Obligación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Beneficiario', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor neto', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Legalizaciones', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Legalizado', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Devoluciones', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Devuelto', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Saldo', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ];
        $numbers = static fn (array $documents): string => implode(', ', array_column($documents, 'number'));
        $total = fn (string $field): float => round(array_sum(array_column($this->commissions, $field)), 2);
        $count = count($this->commissions);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            array_map(static fn (Comision $commission): array => ListingSpreadsheet::row([
                $commission->number,
                $commission->date,
                $commission->thirdParty,
                $commission->thirdPartyName,
                $commission->purpose,
                $commission->net,
                $numbers($commission->settlements),
                $commission->settled,
                $numbers($commission->refunds),
                $commission->refunded,
                $commission->balance,
                Comision::STATUSES[$commission->status],
            ]), $this->commissions),
            $this->generatedAt,
            totals: [
                'label' => $count === 1 ? 'TOTAL 1 COMISIÓN' : "TOTAL {$count} COMISIONES",
                'values' => [5 => $total('net'), 7 => $total('settled'), 9 => $total('refunded'), 10 => $total('balance')],
            ],
            notes: ['Valor neto: el de la obligación menos sus retenciones. Saldo: valor neto − legalizado − devuelto; negativo si se pasó. No cuentan los documentos anulados.'],
            logoPath: $this->logoPath,
            sheetName: 'Legalizaciones',
            subject: 'Tesorería',
        ))->build();
    }
}
