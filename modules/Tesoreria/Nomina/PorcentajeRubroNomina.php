<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Nomina;

/**
 * Qué porcentaje de un pago va a cada rubro de su CDP
 * (`ccpetcdp_proyecto_aux`), para que el egreso de nómina lo reparta.
 *
 * El egreso solo conocía el porcentaje del contrato
 * (`hum_contratos_ptto_pagos`), que es de una sección y centro de costo.
 * Cuando el CDP reparte un pago entre varias fuentes o cuentas de la misma
 * sección y centro, todas traían el porcentaje completo, o ninguno: el
 * egreso duplicaba el valor o lo dejaba en cero. Ahora se lo dividen según
 * lo que certificó cada una; lo que no está repartido queda como estaba.
 */
final readonly class PorcentajeRubroNomina
{
    /**
     * @param  list<array<string, mixed>>  $rows  filas del CDP con `porcentaje`, el del contrato o vacío si no tiene
     * @return list<array<string, mixed>>
     */
    public static function apply(array $rows): array
    {
        $key = static fn (array $row): string => implode('|', [$row['codFuncionario'], $row['tipoPago'], $row['tipoGasto'], $row['seccionPresu'], $row['centroCosto']]);

        $totals = $counts = [];
        foreach ($rows as $row) {
            $totals[$key($row)] = ($totals[$key($row)] ?? 0.0) + (float) $row['valor'];
            $counts[$key($row)] = ($counts[$key($row)] ?? 0) + 1;
        }

        return array_map(static function (array $row) use ($key, $totals, $counts): array {
            if ($counts[$key($row)] === 1 || $totals[$key($row)] <= 0) {
                return $row;
            }
            $contract = ($row['porcentaje'] ?? '') === '' ? 100.0 : (float) $row['porcentaje'];

            return [...$row, 'porcentaje' => $contract * (float) $row['valor'] / $totals[$key($row)]];
        }, $rows);
    }
}
