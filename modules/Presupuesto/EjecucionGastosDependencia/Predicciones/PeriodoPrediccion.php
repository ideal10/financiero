<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use DateTimeImmutable;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * El año que proyectan las predicciones y su último mes completo.
 *
 * La legacy proyectaba siempre 2026 con el mes anterior a hoy. Aquí el año
 * es el de la fecha final y el último mes completo depende de hoy: el mes
 * anterior si es el año en curso, diciembre si ya pasó y ninguno (0) si
 * aún no empieza. En enero del año en curso no hay mes completo (la legacy
 * tomaba diciembre en la tendencia y el agotamiento).
 */
final readonly class PeriodoPrediccion
{
    public function __construct(public int $anio, public int $ultimoMes)
    {
    }

    public static function para(string $fechaFinal, DateTimeImmutable $hoy): self
    {
        $anio = (int) substr($fechaFinal, 0, 4);
        $anioHoy = (int) $hoy->format('Y');

        return new self($anio, match (true) {
            $anioHoy > $anio => 12,
            $anioHoy === $anio => (int) $hoy->format('n') - 1,
            default => 0,
        });
    }

    /**
     * El mes `aaaa-mm` del año.
     */
    public function mes(int $mes): string
    {
        return sprintf('%04d-%02d', $this->anio, $mes);
    }

    /**
     * El número de mes del registro si es del año y llega al último mes completo; null si no.
     */
    public function mesDe(RegistroEjecucion $registro): ?int
    {
        if ($registro->fecha === '' || (int) substr($registro->fecha, 0, 4) !== $this->anio) {
            return null;
        }
        $mes = (int) substr($registro->fecha, 5, 2);

        return $mes <= $this->ultimoMes ? $mes : null;
    }

    /**
     * Los meses por proyectar, del siguiente al último completo hasta diciembre.
     *
     * @return list<int>
     */
    public function mesesPorProyectar(): array
    {
        return $this->ultimoMes < 12 ? range($this->ultimoMes + 1, 12) : [];
    }
}
