<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Las tres modificaciones a la programación presupuestal, con los valores
 * que usaba la pantalla legacy (1 adición, 2 reducción, 3 traslado), la
 * tabla donde se guarda su detalle y la columna del acto con su valor.
 */
enum TipoModificacion: int
{
    case Adicion = 1;
    case Reduccion = 2;
    case Traslado = 3;

    public function nombre(): string
    {
        return match ($this) {
            self::Adicion => 'Adición',
            self::Reduccion => 'Reducción',
            self::Traslado => 'Traslado',
        };
    }

    /** La tabla del detalle en cada base de la red. */
    public function tabla(): string
    {
        return match ($this) {
            self::Adicion => 'ccpet_adiciones',
            self::Reduccion => 'ccpet_reducciones',
            self::Traslado => 'ccpet_traslados',
        };
    }

    /** La tabla del detalle de los actos de Planeación. */
    public function tablaPlaneacion(): string
    {
        return match ($this) {
            self::Adicion => 'plan_adiciones',
            self::Reduccion => 'plan_reducciones',
            self::Traslado => 'plan_traslados',
        };
    }

    /** La columna de `ccpetacuerdos` con el valor del acto para esta modificación. */
    public function columnaValor(): string
    {
        return match ($this) {
            self::Adicion => 'valoradicion',
            self::Reduccion => 'valorreduccion',
            self::Traslado => 'valortraslado',
        };
    }

    /** La columna del detalle con el tipo de la línea: `tipo` en traslados, `tipo_cuenta` en las demás. */
    public function columnaTipo(): string
    {
        return $this === self::Traslado ? 'tipo' : 'tipo_cuenta';
    }

    /** El título del certificado en PDF y Excel. */
    public function tituloCertificado(): string
    {
        return match ($this) {
            self::Adicion => 'CERTIFICADO DE ADICIÓN PRESUPUESTAL',
            self::Reduccion => 'CERTIFICADO DE REDUCCIÓN PRESUPUESTAL',
            self::Traslado => 'CERTIFICADO DE TRASLADO PRESUPUESTAL',
        };
    }

    /** La columna de entrada: ingreso, o crédito en un traslado. */
    public function etiquetaCredito(): string
    {
        return $this === self::Traslado ? 'Crédito' : 'Ingreso';
    }

    /** La columna de salida: gasto, o contracrédito en un traslado. */
    public function etiquetaContracredito(): string
    {
        return $this === self::Traslado ? 'Contracrédito' : 'Gasto';
    }

    /**
     * Cómo mueve una línea el saldo de su rubro: las adiciones y los
     * créditos lo suben (+1); las reducciones y los contracréditos lo bajan
     * (-1).
     */
    public function signo(string $tipoLinea): int
    {
        return match ($this) {
            self::Adicion => 1,
            self::Reduccion => -1,
            self::Traslado => $tipoLinea === LineaModificacion::CONTRACREDITO ? -1 : 1,
        };
    }

    public static function desde(mixed $value): ?self
    {
        return is_numeric($value) ? self::tryFrom((int) $value) : null;
    }
}
