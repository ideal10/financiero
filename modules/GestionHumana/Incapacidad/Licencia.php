<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Incapacidad;

/**
 * Las licencias e incapacidades (`hum_incapacidades.tipo_inca`) y qué parte del
 * salario se paga cada día (Decreto 3135 de 1968, artículo 18).
 */
enum Licencia: string
{
    /** Desde este día la norma ya no fija un porcentaje. */
    public const int DIAS_NORMA = 180;

    private const int DIAS_COMPLETOS = 2;

    private const int DIAS_DOS_TERCIOS = 90;

    case Remunerada = 'LR';
    case NoRemunerada = 'LNR';
    case EnfermedadLaboral = 'EP';
    case EnfermedadGeneral = 'EG';
    case Maternidad = 'LM';
    case Paternidad = 'LP';
    case AccidenteLaboral = 'LB';

    /**
     * La parte del salario de ese día. Solo la enfermedad general baja: los dos
     * primeros días completos, dos tercios hasta el 90 y la mitad después.
     *
     * @param  int  $dia  desde 1, contando los de las incapacidades que esta prorroga
     */
    public function fraccion(int $dia): float
    {
        return match (true) {
            $this === self::NoRemunerada => 0.0,
            $this !== self::EnfermedadGeneral, $dia <= self::DIAS_COMPLETOS => 1.0,
            $dia <= self::DIAS_DOS_TERCIOS => 2 / 3,
            default => 0.5,
        };
    }

    /** Si los días de una prórroga siguen la cuenta de la anterior. */
    public function acumulaDias(): bool
    {
        return $this === self::EnfermedadGeneral || $this === self::EnfermedadLaboral || $this === self::AccidenteLaboral;
    }
}
