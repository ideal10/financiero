<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Por qué se reparten las acciones en la tarjeta y en la gráfica que dependen
 * de los filtros: siempre el primer nivel que no se ha elegido.
 */
enum Desglose: string
{
    case Modulo = 'modulo';
    case Funcion = 'funcion';
    case Accion = 'accion';

    /**
     * Sin módulo, los módulos; con él, sus funciones; con módulo y función, las
     * acciones. Con los tres elegidos ya no queda nada que repartir.
     */
    public static function of(AuditoriaSearch $search): ?self
    {
        return match (true) {
            $search->moduleId === null => self::Modulo,
            $search->function === '' => self::Funcion,
            $search->action === '' => self::Accion,
            default => null,
        };
    }

    /** El nombre que se muestra; el vacío también se cuenta, y se dice que lo es. */
    public function label(string $value): string
    {
        return match ($this) {
            self::Modulo => $value === '' ? 'Sin módulo' : $value,
            self::Funcion => $value === '' ? 'Sin función' : $value,
            self::Accion => RegistroAuditoria::actionLabel($value),
        };
    }
}
