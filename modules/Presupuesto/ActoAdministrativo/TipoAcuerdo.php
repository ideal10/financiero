<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

/**
 * Qué hace un acto administrativo con el presupuesto (`ccpetacuerdos.tipo`):
 * fija el presupuesto inicial o lo modifica (adiciones, reducciones y traslados).
 */
enum TipoAcuerdo: string
{
    case Inicial = 'I';
    case Modificacion = 'M';

    public function label(): string
    {
        return match ($this) {
            self::Inicial => 'Inicial',
            self::Modificacion => 'Modificación',
        };
    }
}
