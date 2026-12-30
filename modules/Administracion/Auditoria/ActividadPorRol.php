<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Qué hace cada rol: sus funciones más usadas y, en cada una, cuántas acciones
 * de cada tipo. Van todos los roles de una vez, para que la gráfica cambie de
 * uno a otro sin volver a consultar.
 */
final readonly class ActividadPorRol
{
    /**
     * @param  list<array{rol_id: int, rol: string, funcion: string, accion: string, total: int}>  $totals  de más a menos
     * @param  int  $top  cuántas funciones van por rol
     * @return list<array{id: int, nombre: string, total: int, cuantas: int, funciones: list<array{nombre: string, total: int, acciones: array<string, int>}>}>
     *     del rol con más acciones al que menos
     */
    public static function of(array $totals, int $top): array
    {
        $roles = [];
        foreach ($totals as ['rol_id' => $id, 'rol' => $role, 'funcion' => $function, 'accion' => $action, 'total' => $total]) {
            $roles[$id] ??= ['id' => $id, 'nombre' => $role === '' ? 'Sin rol' : $role, 'total' => 0, 'funciones' => []];
            $roles[$id]['total'] += $total;

            // "Cdp" y "CDP" son la misma función, como en el filtro; queda la escritura con más acciones.
            $key = AuditoriaRepository::folded($function);
            $roles[$id]['funciones'][$key] ??= ['nombre' => Desglose::Funcion->label($function), 'total' => 0, 'acciones' => []];
            $roles[$id]['funciones'][$key]['total'] += $total;
            $name = Desglose::Accion->label($action);
            $roles[$id]['funciones'][$key]['acciones'][$name] = ($roles[$id]['funciones'][$key]['acciones'][$name] ?? 0) + $total;
        }

        return array_map(static fn (array $role): array => [
            'id' => $role['id'],
            'nombre' => $role['nombre'],
            'total' => $role['total'],
            'cuantas' => count($role['funciones']),
            'funciones' => array_slice(self::mostFirst($role['funciones']), 0, $top),
        ], self::mostFirst($roles));
    }

    /**
     * De más a menos acciones; en un empate, por nombre.
     *
     * @template T of array{nombre: string, total: int}
     *
     * @param  array<array-key, T>  $groups
     * @return list<T>
     */
    private static function mostFirst(array $groups): array
    {
        usort($groups, static fn (array $a, array $b): int => [$b['total'], $a['nombre']] <=> [$a['total'], $b['nombre']]);

        return $groups;
    }
}
