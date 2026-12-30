<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Incapacidad;

use DateTimeImmutable;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/**
 * Lo que se paga por una licencia o incapacidad, agrupado por mes y porcentaje,
 * que es como lo toma la nómina.
 */
final readonly class CalculadoraIncapacidad
{
    private const int DIAS_MES = 30;

    /** @param  array<int, float>  $salariosMinimos  por año, de VariablesGeneralesRepository::salariosMinimos() */
    public function __construct(private array $salariosMinimos)
    {
    }

    /**
     * El día de enfermedad general nunca vale menos que el del salario mínimo de
     * su año (Sentencia C-543 de 2007), ni más que el del empleado. El valor del
     * día se redondea hacia arriba, como antes.
     *
     * @param  int  $diasPrevios  los de las incapacidades que esta prorroga
     * @return list<array{mes: int, vigencia: int, dias: int, porcentaje: float, valor_dia: float, valor_total: float, minimo: bool}>
     *                `minimo`: se pagó el salario mínimo porque el porcentaje daba menos
     *
     * @throws SinVariablesGenerales si falta el salario mínimo de un año que se necesita
     * @throws InvalidIncapacidad si la fecha final es anterior a la inicial
     */
    public function calcular(Licencia $licencia, float $salario, DateTimeImmutable $desde, DateTimeImmutable $hasta, int $diasPrevios = 0): array
    {
        if ($hasta < $desde) {
            throw new InvalidIncapacidad('La fecha final no puede ser menor a la inicial.');
        }
        $completo = ceil($salario / self::DIAS_MES);
        $grupos = [];
        $dia = $diasPrevios;
        for ($fecha = $desde; $fecha <= $hasta; $fecha = $fecha->modify('+1 day')) {
            $fraccion = $licencia->fraccion(++$dia);
            $vigencia = (int) $fecha->format('Y');
            $valor = round($completo * $fraccion);
            $esMinimo = false;
            if ($fraccion > 0 && $fraccion < 1) {
                $minimo = $this->salariosMinimos[$vigencia] ?? throw new SinVariablesGenerales($vigencia);
                $piso = min($completo, ceil($minimo / self::DIAS_MES));
                $esMinimo = $piso > $valor;
                $valor = max($valor, $piso);
            }
            $porcentaje = round($fraccion * 100, 2);
            $clave = $fecha->format('Y-m').'|'.$porcentaje;
            $grupos[$clave] ??= ['mes' => (int) $fecha->format('n'), 'vigencia' => $vigencia, 'dias' => 0, 'porcentaje' => $porcentaje, 'valor_dia' => $valor, 'valor_total' => 0.0, 'minimo' => $esMinimo];
            $grupos[$clave]['dias']++;
            $grupos[$clave]['valor_total'] += $valor;
        }

        return array_values($grupos);
    }
}
