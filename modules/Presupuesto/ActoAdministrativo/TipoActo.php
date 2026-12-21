<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

/**
 * Cómo se expidió un acto administrativo (`ccpetacuerdos.tipo_acto_adm`).
 */
enum TipoActo: int
{
    case Acuerdo = 1;
    case Resolucion = 2;
    case Decreto = 3;

    public function label(): string
    {
        return match ($this) {
            self::Acuerdo => 'Por acuerdo',
            self::Resolucion => 'Por resolución',
            self::Decreto => 'Por decreto',
        };
    }
}
