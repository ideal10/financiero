<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

/**
 * La prima de Navidad de un empleado público (Decreto 1045 de 1978, arts. 32 y 33; Decreto
 * 312 de 2026, art. 17): un mes del salario que tiene al 30 de noviembre, o la parte de los
 * días trabajados en el año civil. Reglas: docs/es/gestion-humana/prestaciones.md.
 */
final class CalculadoraPrimaNavidad
{
    /**
     * @param  Mes  $mes  el de la preliquidación
     * @param  VariablesGenerales  $variables  las del año de la preliquidación
     */
    public static function calcular(ContratoPrestacion $contrato, Mes $mes, VariablesGenerales $variables): ResultadoPrestacion
    {
        $manual = $contrato->porqueManual();
        if ($manual !== null) {
            return ResultadoPrestacion::manual($manual);
        }
        if ($mes->mes < 12) {
            return ResultadoPrestacion::noSeDebe("Se paga en diciembre de {$mes->anio}, con el salario del 30 de noviembre.");
        }
        $noviembre = new Mes($mes->anio, 11);
        $pago = $contrato->pagoDesde(Prestacion::PrimaNavidad, $noviembre);
        if ($pago !== null) {
            return ResultadoPrestacion::noSeDebe("La de {$mes->anio} ya está en la preliquidación {$pago->preliquidacion}, de {$pago->mes->nombre()}.");
        }

        $dias = DiasTrabajados::entre($contrato->ingreso, new DateTimeImmutable("{$mes->anio}-01-01"), $mes->ultimoDia());
        if ($dias <= 0) {
            return ResultadoPrestacion::noSeDebe("Ingresó el {$contrato->ingreso->format('d/m/Y')}, después de {$mes->nombre()}.");
        }
        $salario = $contrato->salarios[$mes->anio] ?? 0.0;
        $servicios = $contrato->ultimaPrimaServicios($noviembre);
        $vacaciones = $contrato->ultimaPrimaVacaciones($noviembre);
        $bonificacion = $contrato->ultimaBonificacion($noviembre);
        $factores = Factores::de($salario, $variables, [
            'gastos de representación' => $contrato->gastosRepresentacion($noviembre),
            'la doceava de la prima de servicios' => $servicios / 12,
            'la doceava de la prima de vacaciones' => $vacaciones / 12,
            'la doceava de la bonificación' => $bonificacion / 12,
        ]);

        return ResultadoPrestacion::calculado(
            $factores->total() * $dias / DiasTrabajados::ANIO,
            $dias,
            'Un mes de '.Pesos::escribir($factores->total())." ({$factores->cuenta()})"
                .($dias < DiasTrabajados::ANIO ? ", por {$dias} de ".DiasTrabajados::ANIO.' días' : '').'.',
            self::aviso($contrato, $mes->anio, $salario, $servicios, $vacaciones, $bonificacion),
        );
    }

    /** Lo que conviene revisar: una doceava que no está guardada, o una prima de vacaciones de más de un año. */
    private static function aviso(ContratoPrestacion $contrato, int $anio, float $salario, float $servicios, float $vacaciones, float $bonificacion): string
    {
        $cumplioUnAnio = $contrato->ingreso->modify('+1 year') <= new DateTimeImmutable("{$anio}-11-30");
        $faltan = array_keys(array_filter([
            'la prima de servicios' => $servicios <= 0 && $contrato->ingreso <= new DateTimeImmutable("{$anio}-06-30"),
            'la prima de vacaciones' => $vacaciones <= 0 && $cumplioUnAnio,
            'la bonificación por servicios' => $bonificacion <= 0 && $cumplioUnAnio,
        ]));

        return implode(' ', array_filter([
            $faltan === [] ? '' : 'No está guardada '.implode(' ni ', $faltan).'. Si la recibió, falta su doceava parte.',
            // La de un año es media remuneración: algo más que medio sueldo.
            $salario > 0 && $vacaciones > $salario ? 'La prima de vacaciones guardada pasa de la de un año: revise si cuenta completa.' : '',
        ]));
    }
}
