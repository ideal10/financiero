<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use Modules\GestionHumana\Norma\ConceptoNorma;

/** Las prestaciones que calcula el sistema, por su código de `ccpethumvariables`. */
enum Prestacion: string
{
    case PrimaServicios = '06';
    case BonificacionServicios = '07';

    public function norma(): ConceptoNorma
    {
        return match ($this) {
            self::PrimaServicios => ConceptoNorma::PrimaServicios,
            self::BonificacionServicios => ConceptoNorma::BonificacionServicios,
        };
    }
}
