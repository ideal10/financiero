<?php

declare(strict_types=1);

namespace Modules\GestionHumana\DiferenciasAportes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel del informe de diferencias en aportes, con los mismos renglones de la pantalla. */
final readonly class DiferenciasAportesSpreadsheet
{
    public const string FILE_NAME = 'diferencias en aportes.xlsx';

    private const array COLUMNS = [
        ['title' => 'Mes', 'width' => 14],
        ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Empleado', 'width' => 42],
        ['title' => 'Aporte', 'width' => 24],
        ['title' => 'Lo paga', 'width' => 12],
        ['title' => 'Liquidado', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Recalculado', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Diferencia', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  list<Diferencia>  $diferencias
     * @param  array<int, string>  $meses  el nombre de cada mes
     */
    public function __construct(
        private Issuer $issuer,
        private array $diferencias,
        private array $meses,
        private string $subtitulo,
        private string $generado,
        private string $logo = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        return (new ListingSpreadsheet(
            $this->issuer,
            'Diferencias en aportes',
            $this->subtitulo,
            self::COLUMNS,
            array_map(fn (Diferencia $d): array => ListingSpreadsheet::row([
                $this->meses[$d->mes] ?? (string) $d->mes, $d->documento, $d->nombre, $d->aporte->titulo(),
                $d->aporte->loPagaElEmpleado() ? 'Empleado' : 'Entidad', $d->liquidado, $d->recalculado, $d->valor(),
            ]), $this->diferencias),
            $this->generado,
            totals: ['label' => 'TOTALES', 'values' => [
                5 => array_sum(array_map(static fn (Diferencia $d): float => $d->liquidado, $this->diferencias)),
                6 => array_sum(array_map(static fn (Diferencia $d): float => $d->recalculado, $this->diferencias)),
                7 => array_sum(array_map(static fn (Diferencia $d): float => $d->valor(), $this->diferencias)),
            ]],
            notes: ['Recalculado con los parámetros, contratos y novedades de hoy. Es solo una consulta: no cambia lo liquidado ni genera ajustes.'],
            logoPath: $this->logo,
            sheetName: 'Diferencias',
        ))->build();
    }
}
