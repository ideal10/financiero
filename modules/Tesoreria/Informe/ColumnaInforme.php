<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

/**
 * Las columnas que se repiten en los informes, con el mismo ancho en todos.
 */
final class ColumnaInforme
{
    /**
     * @param  float|null  $pdf  mm; null, lo que sobre
     * @return array{title: string, type: string, pdf?: float, excel: int}
     */
    public static function text(string $title, ?float $pdf = null, int $excel = 40): array
    {
        return ['title' => $title, 'type' => TablaInforme::TEXT, ...($pdf === null ? [] : ['pdf' => $pdf]), 'excel' => $excel];
    }

    /**
     * @return array{title: string, type: string, pdf: float, excel: int}
     */
    public static function code(string $title, float $pdf = 19.0, int $excel = 16): array
    {
        return ['title' => $title, 'type' => TablaInforme::CODE, 'pdf' => $pdf, 'excel' => $excel];
    }

    /**
     * @return array{title: string, type: string, pdf: float, excel: int}
     */
    public static function number(string $title, float $pdf = 18.0): array
    {
        return ['title' => $title, 'type' => TablaInforme::NUMBER, 'pdf' => $pdf, 'excel' => 12];
    }

    /**
     * @return array{title: string, type: string, pdf: float, excel: int}
     */
    public static function date(string $title = 'Fecha'): array
    {
        return ['title' => $title, 'type' => TablaInforme::DATE, 'pdf' => 16.0, 'excel' => 12];
    }

    /**
     * @param  bool  $isTotal  si se suma; un avalúo, p. ej., no
     * @return array{title: string, type: string, pdf: float, excel: int, total: bool}
     */
    public static function amount(string $title, bool $isTotal = true, float $pdf = 23.0): array
    {
        return ['title' => $title, 'type' => TablaInforme::AMOUNT, 'pdf' => $pdf, 'excel' => 18, 'total' => $isTotal];
    }
}
