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
    /** Las prestaciones que son factor de esta (art. 33). */
    public const array DOCEAVAS = [Prestacion::PrimaServicios, Prestacion::PrimaVacaciones, Prestacion::BonificacionServicios];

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
        $salario = $contrato->salario($noviembre->ultimoDia());
        $doceavas = Doceavas::de($contrato, $noviembre->ultimoDia(), $noviembre, self::DOCEAVAS);
        $factores = Factores::de($salario, $variables, ['gastos de representación' => $contrato->gastosRepresentacion($noviembre)] + $doceavas->factores());

        return ResultadoPrestacion::calculado(
            $factores->total() * $dias / DiasTrabajados::ANIO,
            $dias,
            'Un mes de '.Pesos::escribir($factores->total())." ({$factores->cuenta()})"
                .($dias < DiasTrabajados::ANIO ? ", por {$dias} de ".DiasTrabajados::ANIO.' días' : '').'.',
            $doceavas->aviso($salario),
        );
    }
}
