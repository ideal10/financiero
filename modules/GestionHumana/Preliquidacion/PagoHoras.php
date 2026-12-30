<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/** Lo que se le paga a un empleado por sus horas extras y recargos de un mes. */
final readonly class PagoHoras
{
    /** @param  array<string, float>  $valores  por TipoHora::value */
    private function __construct(public float $valorHora, public array $valores, public float $extras, public float $recargos)
    {
    }

    /**
     * @param  int  $horasMensuales  de HorasPreliquidacion::de(); en cero, todo queda en cero
     * @param  array<string, mixed>  $horas  por TipoHora::value; las que falten son cero
     *
     * @throws InvalidHoras si alguna no es un número entero de horas
     */
    public static function calcular(float $salario, int $horasMensuales, array $horas): self
    {
        $valorHora = $horasMensuales > 0 ? round($salario / $horasMensuales) : 0.0;
        $valores = [];
        $extras = $recargos = 0.0;
        foreach (TipoHora::cases() as $tipo) {
            $cuantas = $horas[$tipo->value] ?? 0;
            $cuantas = $cuantas === '' ? 0 : filter_var($cuantas, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($cuantas === false) {
                throw new InvalidHoras('Las horas se escriben en números enteros, sin decimales ni negativos.');
            }
            $valores[$tipo->value] = $valor = round($valorHora * $tipo->factor() * $cuantas);
            if ($tipo->esRecargo()) {
                $recargos += $valor;
            } else {
                $extras += $valor;
            }
        }

        return new self($valorHora, $valores, $extras, $recargos);
    }

    /**
     * Desde una fila de `hum_novedadextras`, con las horas mensuales de su preliquidación.
     *
     * @param  array<string, mixed>  $fila
     */
    public static function fromRow(array $fila, int $horasMensuales): self
    {
        $horas = [];
        foreach (TipoHora::cases() as $tipo) {
            $horas[$tipo->value] = max(0, (int) $fila[$tipo->columna()]);
        }

        return self::calcular((float) $fila['salario'], $horasMensuales, $horas);
    }

    public function total(): float
    {
        return $this->extras + $this->recargos;
    }
}
