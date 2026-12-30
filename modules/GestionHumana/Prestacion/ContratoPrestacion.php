<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Vacacion\Vacacion;

/** Lo que hay que saber de un contrato para calcular sus prestaciones. */
final readonly class ContratoPrestacion
{
    /** La variable de los gastos de representación en `ccpethumvariables`. */
    public const string GASTOS_REPRESENTACION = '03';

    /**
     * @param  array<int, float>  $salarios  la asignación básica por año
     * @param  list<PagoAnterior>  $pagos  del más antiguo al más reciente, sin los de la preliquidación que se calcula
     * @param  list<Vacacion>  $vacaciones  las activas, de la que empieza primero a la última
     */
    public function __construct(public TipoVinculacion $vinculacion, public DateTimeImmutable $ingreso, public array $salarios, public array $pagos = [], public array $vacaciones = [])
    {
    }

    /** Por qué el sistema no calcula las prestaciones de este contrato, o null si las calcula. */
    public function porqueManual(): ?string
    {
        return match ($this->vinculacion) {
            TipoVinculacion::EmpleadoPublico, TipoVinculacion::EleccionPopular => null,
            TipoVinculacion::PorDefinir => 'No se calcula: falta el tipo de vinculación en el contrato.',
            TipoVinculacion::TrabajadorOficial => 'No se calcula: la de un trabajador oficial depende de su contrato y de la convención.',
            TipoVinculacion::Pensionado, TipoVinculacion::Aprendiz => 'No se calcula: la norma es para empleados públicos.',
        };
    }

    /** El primer pago de esa prestación desde un mes, o null si no hay. */
    public function pagoDesde(Prestacion $prestacion, Mes $mes): ?PagoAnterior
    {
        return array_find($this->pagos, static fn (PagoAnterior $pago): bool => $pago->variable === $prestacion->value && $pago->valor > 0 && $pago->mes->desde($mes) >= 0);
    }

    /** Lo pagado por esa prestación entre dos meses, los dos incluidos. */
    public function pagado(Prestacion $prestacion, Mes $desde, Mes $hasta): float
    {
        return array_sum(array_map(
            static fn (PagoAnterior $pago): float => $pago->variable === $prestacion->value && $pago->mes->desde($desde) >= 0 && $hasta->desde($pago->mes) >= 0 ? $pago->valor : 0.0,
            $this->pagos,
        ));
    }

    /**
     * La última prima de servicios pagada hasta un mes, con sus retroactivos: la de este año, que
     * se paga desde junio, o la del anterior. 0 si no hay.
     */
    public function ultimaPrimaServicios(Mes $hasta): float
    {
        return $this->ultima(Prestacion::PrimaServicios, 6, $hasta);
    }

    /** La última bonificación por servicios pagada hasta un mes, con sus retroactivos: la del último año que cumplió o la del anterior. 0 si no hay. */
    public function ultimaBonificacion(Mes $hasta): float
    {
        return $this->ultima(Prestacion::BonificacionServicios, (int) $this->ingreso->format('n'), $hasta);
    }

    /** Lo pagado por prima de vacaciones, con sus retroactivos, en ese año hasta ese mes; si no hay, en el anterior. 0 si no hay. */
    public function ultimaPrimaVacaciones(Mes $hasta): float
    {
        return $this->ultima(Prestacion::PrimaVacaciones, 1, $hasta);
    }

    /** @param  int  $causacion  el mes en que se causa cada año */
    private function ultima(Prestacion $prestacion, int $causacion, Mes $hasta): float
    {
        $anio = $hasta->mes >= $causacion ? $hasta->anio : $hasta->anio - 1;

        return $this->pagado($prestacion, new Mes($anio, $causacion), $hasta)
            ?: $this->pagado($prestacion, new Mes($anio - 1, $causacion), $hasta);
    }

    /** Los últimos gastos de representación pagados en el año que termina ese mes; 0 si no los recibe. */
    public function gastosRepresentacion(Mes $hasta): float
    {
        $valor = 0.0;
        foreach ($this->pagos as $pago) {
            if ($pago->variable === self::GASTOS_REPRESENTACION && $pago->valor > 0 && $hasta->desde($pago->mes) >= 0 && $hasta->desde($pago->mes) < 12) {
                $valor = $pago->valor;
            }
        }

        return $valor;
    }
}
