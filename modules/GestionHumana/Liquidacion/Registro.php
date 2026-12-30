<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/**
 * El renglón de la planilla integrada en el que cae un pago: cada novedad se
 * reporta, y se redondea, aparte de los días trabajados.
 */
enum Registro
{
    case Ordinario;
    case Incapacidad;

    /** Los días de vacaciones dentro de la nómina del mes: el empleado ya aportó al pagárselas. */
    case Vacaciones;

    /** El pago de las vacaciones (variable 40), que puede ser de días de otro mes. */
    case VacacionesPagadas;
}
