<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

/**
 * El "Estado del proyecto" que Planeación le pone a mano
 * (`plan_banco_proyectos.estado_proyecto`). Solo informa: no impide inscribir.
 */
enum Viabilidad: string
{
    case Viabilizado = 'viabilizado';
    case Priorizado = 'priorizado';
    case Desactualizado = 'desactualizado';
    case NoViabilizado = 'no viabilizado';
    case Actualizado = 'actualizado';

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function opciones(): array
    {
        return array_map(static fn (self $viabilidad): array => ['code' => $viabilidad->value, 'name' => ucfirst($viabilidad->value)], self::cases());
    }
}
