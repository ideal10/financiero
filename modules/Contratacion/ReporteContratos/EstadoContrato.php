<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

/**
 * En qué va un contrato en la fecha de corte del reporte. No es el estado del
 * registro (`S`, `A`, `N`), que solo dice si ya tiene RP.
 */
enum EstadoContrato: string
{
    case SinRp = 'Sin RP';
    case SinIniciar = 'Sin iniciar';
    case EnEjecucion = 'En ejecución';
    case PorVencer = 'Por vencer';
    case TerminadoConSaldo = 'Terminado con saldo';
    case Terminado = 'Terminado';

    /** Un contrato está por vencer si termina en estos días o menos. */
    public const int DIAS_POR_VENCER = 30;

    /**
     * Las fechas van como aaaa-mm-dd; una terminación vacía no vence.
     */
    public static function en(string $corte, bool $tieneRp, string $inicio, string $terminacion, float $saldo): self
    {
        return match (true) {
            ! $tieneRp => self::SinRp,
            $inicio > $corte => self::SinIniciar,
            $terminacion !== '' && $terminacion < $corte => $saldo > 0 ? self::TerminadoConSaldo : self::Terminado,
            $terminacion !== '' && $terminacion <= date('Y-m-d', (int) strtotime($corte.' +'.self::DIAS_POR_VENCER.' days')) => self::PorVencer,
            default => self::EnEjecucion,
        };
    }
}
