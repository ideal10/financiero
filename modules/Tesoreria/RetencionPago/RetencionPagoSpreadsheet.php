<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\Parametrizacion\Situacion;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: las retenciones que deja el filtro, con las columnas
 * de la lista; en negrilla las que tienen algo por corregir y en gris las
 * inactivas.
 */
final readonly class RetencionPagoSpreadsheet
{
    public const string FILE_NAME = 'retenciones_pago.xlsx';

    public const string TITLE = 'Retenciones de pago';

    /**
     * @param  list<array{code: string, name: string, active: bool, type_label: string, value: float, owner: string, accounts: list<string>, anomalies: list<array{type: string, message: string, error: bool}>}>  $rows  de RetencionPagoRepository::search()
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private FiltroListado $search,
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
            ['title' => 'Valor (%)', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Propia o de terceros', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tipo', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cuentas presupuestales', 'width' => 28, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Situación', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Observación', 'width' => 70, 'type' => ListingSpreadsheet::TEXT],
        ];
        $rows = array_map(static function (array $row): array {
            $hasError = array_filter($row['anomalies'], static fn (array $anomaly): bool => $anomaly['error']) !== [];
            $situacion = match (true) {
                ! $row['active'] => Situacion::Inactiva,
                $hasError => Situacion::Error,
                $row['anomalies'] !== [] => Situacion::Aviso,
                default => Situacion::Completa,
            };

            return ListingSpreadsheet::row(
                [$row['code'], $row['name'], (string) $row['value'], $row['owner'], $row['type_label'], implode(', ', $row['accounts']), $situacion->label(), implode(' ', array_column($row['anomalies'], 'message'))],
                match (true) {
                    ! $row['active'] => ListingSpreadsheet::MUTED,
                    $row['anomalies'] !== [] => ListingSpreadsheet::BOLD,
                    default => '',
                },
            );
        }, $this->rows);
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
