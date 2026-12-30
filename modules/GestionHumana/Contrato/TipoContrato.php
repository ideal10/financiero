<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/** hum_contratos.tipo: la clase de contrato de trabajo, cuando lo hay. */
enum TipoContrato: int
{
    case NoAplica = 0;
    case Indefinido = 1;
    case Fijo = 2;
    case ObraLabor = 3;
    case Aprendizaje = 4;

    public function nombre(): string
    {
        return match ($this) {
            self::NoAplica => 'No aplica',
            self::Indefinido => 'Indefinido',
            self::Fijo => 'Fijo',
            self::ObraLabor => 'Obra o labor',
            self::Aprendizaje => 'Aprendizaje',
        };
    }

    public function ayuda(): string
    {
        return match ($this) {
            self::NoAplica => 'Solo se escoge si hay contrato de trabajo.',
            self::Indefinido => 'Si no se pactó un término, se entiende por seis meses y se prorroga por periodos iguales.',
            self::Fijo => 'Hasta dos años, renovable.',
            self::ObraLabor => 'Dura lo que dure la obra o labor.',
            self::Aprendizaje => 'Siempre es a término fijo, de hasta tres años.',
        };
    }

    /** Los años que puede durar; null si no tiene fecha de terminación obligatoria. */
    public function maximoAnios(): ?int
    {
        return match ($this) {
            self::Fijo => 2,
            self::Aprendizaje => 3,
            default => null,
        };
    }
}
