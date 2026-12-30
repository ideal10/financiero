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

    /** La de las horas extras, dominicales y recargos. */
    public const string HORAS = '02';

    /**
     * @param  array<int, float>  $salarios  la asignación básica por año
     * @param  list<PagoAnterior>  $pagos  del más antiguo al más reciente, sin los de la preliquidación que se calcula
     * @param  list<Vacacion>  $vacaciones  las activas, de la que empieza primero a la última
     * @param  DateTimeImmutable|null  $retiro  el último día que trabajó, si se retiró o ya se sabe cuándo se retira
     * @param  bool  $cesantiasMensuales  si el contrato dice que se pagan cada mes
     */
    public function __construct(
        public TipoVinculacion $vinculacion,
        public DateTimeImmutable $ingreso,
        public array $salarios,
        public array $pagos = [],
        public array $vacaciones = [],
        public ?DateTimeImmutable $retiro = null,
        public bool $cesantiasMensuales = false,
    ) {
    }

    /** El día en que cumple años de servicio ese año; quien ingresó un 29 de febrero, el 28 si no es bisiesto. */
    public function aniversario(int $anio): DateTimeImmutable
    {
        $mes = (int) $this->ingreso->format('n');
        $ultimo = (int) (new Mes($anio, $mes))->ultimoDia()->format('j');

        return $this->ingreso->setDate($anio, $mes, min((int) $this->ingreso->format('j'), $ultimo));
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

    /** La última prima de Navidad pagada hasta un mes, con sus retroactivos: se paga en diciembre. 0 si no hay. */
    public function ultimaPrimaNavidad(Mes $hasta): float
    {
        return $this->ultima(Prestacion::PrimaNavidad, 12, $hasta);
    }

    /** Lo que recibió en promedio cada mes por horas extras y recargos, en el año que termina ese mes o desde que ingresó. */
    public function promedioHoras(Mes $hasta): float
    {
        $meses = min(12, max(1, $hasta->desde(Mes::de($this->ingreso)) + 1));
        $total = array_sum(array_map(
            static fn (PagoAnterior $pago): float => $pago->variable === self::HORAS && $hasta->desde($pago->mes) >= 0 && $hasta->desde($pago->mes) < 12 ? $pago->valor : 0.0,
            $this->pagos,
        ));

        return $total / $meses;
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
