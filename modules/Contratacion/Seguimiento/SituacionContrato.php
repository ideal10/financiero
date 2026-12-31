<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use Modules\Contratacion\ReporteContratos\EstadoContrato;

/**
 * En qué va un contrato: el estado que calcula el Reporte de contratos
 * (EstadoContrato) y, encima, lo que dicen sus novedades.
 */
enum SituacionContrato: string
{
    case SinRp = 'sin_rp';
    case SinIniciar = 'sin_iniciar';
    case EnEjecucion = 'en_ejecucion';
    case PorVencer = 'por_vencer';
    case Suspendido = 'suspendido';
    case ConSaldo = 'con_saldo';
    case Terminado = 'terminado';
    case Liquidado = 'liquidado';

    public static function de(EstadoContrato $estado, HistorialNovedades $novedades, float $saldo): self
    {
        return match (true) {
            $novedades->estaLiquidado() => self::Liquidado,
            $novedades->estaTerminado() => $saldo > 0 ? self::ConSaldo : self::Terminado,
            $estado === EstadoContrato::SinRp => self::SinRp,
            $novedades->estaSuspendido() => self::Suspendido,
            default => match ($estado) {
                EstadoContrato::SinIniciar => self::SinIniciar,
                EstadoContrato::EnEjecucion => self::EnEjecucion,
                EstadoContrato::PorVencer => self::PorVencer,
                EstadoContrato::TerminadoConSaldo => self::ConSaldo,
                EstadoContrato::Terminado => self::Terminado,
            },
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::SinRp => 'Sin RP',
            self::SinIniciar => 'Sin iniciar',
            self::EnEjecucion => 'En ejecución',
            self::PorVencer => 'Por vencer',
            self::Suspendido => 'Suspendido',
            self::ConSaldo => 'Terminado con saldo',
            self::Terminado => 'Terminado',
            self::Liquidado => 'Liquidado',
        };
    }

    /** El tono del stylebook. */
    public function tono(): string
    {
        return match ($this) {
            self::SinRp, self::PorVencer, self::ConSaldo => 'warning',
            self::Suspendido => 'danger',
            self::EnEjecucion => 'info',
            self::Terminado, self::Liquidado => 'success',
            self::SinIniciar => 'neutral',
        };
    }

    /** Si todavía no ha terminado. */
    public function estaActivo(): bool
    {
        return in_array($this, [self::SinIniciar, self::EnEjecucion, self::PorVencer, self::Suspendido], true);
    }

    /**
     * @return array<string, array{label: string, tone: string}>
     */
    public static function opciones(): array
    {
        $opciones = [];
        foreach (self::cases() as $caso) {
            $opciones[$caso->value] = ['label' => $caso->nombre(), 'tone' => $caso->tono()];
        }

        return $opciones;
    }
}
