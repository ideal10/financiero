<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Cuántas acciones hubo cada día y de qué tipo, para la vista por fecha del
 * mapa de actividad.
 */
final readonly class CalendarioActividad
{
    /**
     * @param  list<array{dia: string, accion: string, total: int}>  $totals  el día en Y-m-d; en cada uno, de más a menos
     * @return array<string, array{total: int, acciones: array<string, int>}> por día; el que no está no tuvo acciones
     */
    public static function of(array $totals): array
    {
        $days = [];
        foreach ($totals as ['dia' => $day, 'accion' => $action, 'total' => $total]) {
            $days[$day] ??= ['total' => 0, 'acciones' => []];
            $days[$day]['total'] += $total;
            $days[$day]['acciones'][Desglose::Accion->label($action)] = $total;
        }

        return $days;
    }
}
