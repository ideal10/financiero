<?php

declare(strict_types=1);

namespace App\Search;

/**
 * Los filtros de una búsqueda en palabras, para el encabezado de su Excel:
 * "Buscar: META   ·   Estado: Activo   ·   Del 01/01/2026 al 31/01/2026".
 */
final class FilterLabel
{
    /**
     * @param  array<string, int|string|null>  $filters  nombre => valor; los vacíos no se nombran
     * @param  string  $dateFrom  Y-m-d, o '' si no se aplicó
     * @param  string  $dateTo  Y-m-d, o '' si no se aplicó
     */
    public static function of(array $filters, string $dateFrom = '', string $dateTo = ''): string
    {
        $parts = [];
        foreach ($filters as $name => $value) {
            if ($value !== null && $value !== '') {
                $parts[] = "{$name}: {$value}";
            }
        }
        $dates = match (true) {
            $dateFrom !== '' && $dateTo !== '' => 'Del '.self::displayDate($dateFrom).' al '.self::displayDate($dateTo),
            $dateFrom !== '' => 'Desde '.self::displayDate($dateFrom),
            $dateTo !== '' => 'Hasta '.self::displayDate($dateTo),
            default => '',
        };
        if ($dates !== '') {
            $parts[] = $dates;
        }

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    /**
     * Un valor buscado, con sus comas y dos decimales, o null si no se buscó por valor.
     */
    public static function amount(?string $value): ?string
    {
        return $value === null ? null : number_format((float) $value, 2);
    }

    private static function displayDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
