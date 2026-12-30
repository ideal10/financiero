<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Las tarjetas del reporte: cuántas acciones cumplen los filtros, de cuántos
 * usuarios son y qué módulo, función o acción se repite más (ver Desglose).
 */
final readonly class ResumenAuditoria
{
    /**
     * @param  int  $users  usuarios distintos
     * @param  Desglose|null  $breakdown  null cuando los filtros ya eligieron módulo, función y acción
     * @param  list<array{nombre: string, total: int}>  $groups  las acciones de cada uno, de más a menos
     */
    public function __construct(
        public int $total,
        public int $users,
        public ?Desglose $breakdown,
        private array $groups,
    ) {
    }

    /**
     * @return array{total: int, usuarios: int, destacado: array{tipo: string, nombre: string, total: int, porcentaje: float, empatados: int}|null}
     */
    public function toArray(): array
    {
        return ['total' => $this->total, 'usuarios' => $this->users, 'destacado' => $this->highlight()];
    }

    /**
     * @return array{tipo: string, nombre: string, total: int, porcentaje: float, empatados: int}|null  con nombre '' si no hay acciones
     */
    private function highlight(): ?array
    {
        if ($this->breakdown === null) {
            return null;
        }
        $first = $this->groups[0] ?? null;
        if ($first === null) {
            return ['tipo' => $this->breakdown->value, 'nombre' => '', 'total' => 0, 'porcentaje' => 0.0, 'empatados' => 0];
        }

        return [
            'tipo' => $this->breakdown->value,
            'nombre' => $first['nombre'],
            'total' => $first['total'],
            'porcentaje' => round($first['total'] * 100 / $this->total, 1),
            'empatados' => count(array_keys(array_column($this->groups, 'total'), $first['total'], true)) - 1,
        ];
    }
}
