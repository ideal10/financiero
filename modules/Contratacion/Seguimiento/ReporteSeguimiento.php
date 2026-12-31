<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Spreadsheet\ListingSpreadsheet;

/** Un reporte ya armado: sus columnas, sus filas y sus totales, iguales en la pantalla, el PDF y el Excel. */
final readonly class ReporteSeguimiento
{
    /**
     * @param  list<array{key: string, titulo: string, tipo: string, ancho: int}>  $columnas  tipo es el de ListingSpreadsheet; las cifras van al final. ancho es el del Excel
     * @param  list<array<string, string|int|float|null>>  $filas  por la key; las fechas, aaaa-mm-dd
     */
    public function __construct(public TipoReporte $tipo, public string $filtros, public array $columnas, public array $filas)
    {
    }

    /**
     * @return array<string, float>  de las columnas de dinero
     */
    public function totales(): array
    {
        $totales = [];
        foreach ($this->columnas as ['key' => $key, 'tipo' => $tipo]) {
            if ($tipo === ListingSpreadsheet::AMOUNT) {
                $totales[$key] = round(array_sum(array_column($this->filas, $key)), 2);
            }
        }

        return $totales;
    }

    public function nombreArchivo(string $extension): string
    {
        return 'contratos-'.$this->tipo->value.'.'.$extension;
    }
}
