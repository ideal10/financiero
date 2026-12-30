<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use Modules\GestionHumana\Norma\ConceptoNorma;

/** Las prestaciones que calcula el sistema, por su código de `ccpethumvariables`. */
enum Prestacion: string
{
    case PrimaServicios = '06';
    case BonificacionServicios = '07';
    case PrimaNavidad = '15';
    case PrimaVacaciones = '16';
    case Cesantias = '27';
    case Vacaciones = '40';
    case IndemnizacionVacaciones = '41';
    case BonificacionRecreacion = '42';
    case InteresesCesantias = '52';

    /** @return list<self>  las que salen de unas vacaciones registradas */
    public static function deVacaciones(): array
    {
        return [self::PrimaVacaciones, self::Vacaciones, self::IndemnizacionVacaciones, self::BonificacionRecreacion];
    }

    public function norma(): ConceptoNorma
    {
        return match ($this) {
            self::PrimaServicios => ConceptoNorma::PrimaServicios,
            self::BonificacionServicios => ConceptoNorma::BonificacionServicios,
            self::PrimaNavidad => ConceptoNorma::PrimaNavidad,
            self::PrimaVacaciones => ConceptoNorma::PrimaVacaciones,
            self::Cesantias => ConceptoNorma::Cesantias,
            self::InteresesCesantias => ConceptoNorma::InteresesCesantias,
            self::Vacaciones => ConceptoNorma::Vacaciones,
            self::IndemnizacionVacaciones => ConceptoNorma::IndemnizacionVacaciones,
            self::BonificacionRecreacion => ConceptoNorma::BonificacionRecreacion,
        };
    }
}
