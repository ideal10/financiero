<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use DateTimeImmutable;
use Modules\Contratacion\RegistroContrato\TipoContrato;

/**
 * En qué plazo está la liquidación de un contrato terminado, si el contrato no
 * pactó otro: cuatro meses de común acuerdo, dos más para hacerla unilateral y
 * hasta dos años después de esos (Ley 1150 de 2007, art. 11).
 */
enum PlazoLiquidacion: string
{
    case NoObligatoria = 'No es obligatoria';
    case ComunAcuerdo = 'De común acuerdo';
    case Unilateral = 'Unilateral';
    case UltimosDosAnios = 'En los dos años siguientes';
    case Vencido = 'Plazo vencido';

    /**
     * Los de prestación de servicios profesionales y de apoyo a la gestión no
     * hay que liquidarlos (Decreto 19 de 2012, art. 217).
     *
     * @param  int  $tipo  el de `ccp_registro_contrato.tipo_contrato`
     */
    public static function en(string $corte, string $terminacion, int $tipo): self
    {
        if (in_array(TipoContrato::tryFrom($tipo), [TipoContrato::ServiciosProfesionales, TipoContrato::ApoyoGestion], true)) {
            return self::NoObligatoria;
        }

        return match (true) {
            $corte <= self::mas($terminacion, 4) => self::ComunAcuerdo,
            $corte <= self::mas($terminacion, 6) => self::Unilateral,
            $corte <= self::mas($terminacion, 30) => self::UltimosDosAnios,
            default => self::Vencido,
        };
    }

    /** Meses de calendario: del 31 de octubre, cuatro después es el último de febrero. */
    private static function mas(string $fecha, int $meses): string
    {
        $inicio = new DateTimeImmutable($fecha);
        $mes = $inicio->modify("first day of +{$meses} months");

        return $mes->format('Y-m-').str_pad((string) min((int) $inicio->format('d'), (int) $mes->format('t')), 2, '0', STR_PAD_LEFT);
    }
}
