<?php

declare(strict_types=1);

namespace Modules\Presupuesto\CreacionRubros;

/**
 * La clase de rubro que se crea, con los códigos de la pantalla legacy:
 * I ingresos, G gastos de funcionamiento, IN inversión.
 */
enum TipoRubro: string
{
    case Ingreso = 'I';
    case Funcionamiento = 'G';
    case Inversion = 'IN';

    public function nombre(): string
    {
        return match ($this) {
            self::Ingreso => 'Ingresos',
            self::Funcionamiento => 'Funcionamiento',
            self::Inversion => 'Inversión',
        };
    }

    /** La tabla del presupuesto inicial donde queda el rubro de ingresos o funcionamiento. */
    public function tablaInicial(): string
    {
        return $this === self::Ingreso ? 'ccpetinicialing' : 'ccpetinicialgastosfun';
    }

    public static function desde(mixed $valor): ?self
    {
        return is_string($valor) ? self::tryFrom(strtoupper(trim($valor))) : null;
    }
}
