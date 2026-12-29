<?php

declare(strict_types=1);

namespace Modules\GestionHumana\ListaNomina;

use Modules\GestionHumana\Norma\ConceptoNorma;

/**
 * Las dos listas cortas de la nómina: un número que entra en el cálculo y, en los
 * periodos, su nombre. Solo cambian en la tabla y en estos textos.
 */
enum ListaNomina: string
{
    case HorasMensuales = 'hum_horas_mesuales';
    case Periodos = 'humperiodos';

    public function clave(): string
    {
        return $this === self::HorasMensuales ? 'id' : 'id_periodo';
    }

    /** La columna del número. */
    public function columna(): string
    {
        return $this === self::HorasMensuales ? 'valor' : 'dias';
    }

    public function etiqueta(): string
    {
        return $this === self::HorasMensuales ? 'Horas al mes' : 'Días';
    }

    /** 240 es la base de la jornada de 48 horas; el mes de nómina tiene 30 días. */
    public function maximo(): int
    {
        return $this === self::HorasMensuales ? 240 : 30;
    }

    /** Las horas no tienen nombre: las identifica el número. */
    public function tieneNombre(): bool
    {
        return $this === self::Periodos;
    }

    /** El nombre de la función en el reporte de auditoría. */
    public function funcion(): string
    {
        return $this === self::HorasMensuales ? 'Horas mensuales' : 'Periodos de pago';
    }

    public function norma(): ConceptoNorma
    {
        return $this === self::HorasMensuales ? ConceptoNorma::HorasMensuales : ConceptoNorma::PeriodoPago;
    }
}
