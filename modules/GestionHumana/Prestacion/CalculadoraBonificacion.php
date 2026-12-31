<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

/**
 * La bonificación por servicios prestados de los empleados públicos territoriales
 * (Decreto 2418 de 2015, modificado por el Decreto 320 de 2026): un porcentaje de la
 * asignación básica y los gastos de representación del día en que se cumple cada año
 * continuo. Reglas: docs/es/gestion-humana/prestaciones.md.
 */
final class CalculadoraBonificacion
{
    /**
     * @param  Mes  $mes  el de la preliquidación
     * @param  array<int, VariablesGenerales>  $variables  por año; puede faltar alguno
     */
    public static function calcular(ContratoPrestacion $contrato, Mes $mes, array $variables): ResultadoPrestacion
    {
        $manual = $contrato->porqueManual();
        if ($manual !== null) {
            return ResultadoPrestacion::manual($manual);
        }

        $causacion = $contrato->aniversario($mes->anio);
        // El de diciembre se puede pagar en enero.
        if ($causacion > $mes->ultimoDia() && $mes->mes === 1 && (int) $contrato->ingreso->format('n') === 12) {
            $causacion = $contrato->aniversario($mes->anio - 1);
        }
        if ($causacion <= $contrato->ingreso) {
            return ResultadoPrestacion::noSeDebe('Cumple su primer año el '.$contrato->aniversario((int) $contrato->ingreso->format('Y') + 1)->format('d/m/Y').'.');
        }
        if ($causacion > $mes->ultimoDia()) {
            return ResultadoPrestacion::noSeDebe('Cumple otro año el '.$causacion->format('d/m/Y').'.');
        }

        $pago = $contrato->pagoDesde(Prestacion::BonificacionServicios, Mes::de($causacion));
        if ($pago !== null) {
            return ResultadoPrestacion::noSeDebe("La del año que cumplió el {$causacion->format('d/m/Y')} ya está en la preliquidación {$pago->preliquidacion}, de {$pago->mes->nombre()}.");
        }

        $anual = self::anual($contrato, $causacion, $variables[(int) $causacion->format('Y')] ?? null);

        return is_string($anual)
            ? ResultadoPrestacion::manual($anual)
            : ResultadoPrestacion::calculado($anual[0], DiasTrabajados::ANIO, "{$anual[1]}. Cumplió otro año el {$causacion->format('d/m/Y')}.");
    }

    /**
     * La de un año completo, con el sueldo de ese día y los gastos de representación de su mes.
     *
     * @return array{float, string}|string  el valor y su cuenta, o por qué no se puede calcular
     */
    public static function anual(ContratoPrestacion $contrato, DateTimeImmutable $fecha, ?VariablesGenerales $variables): array|string
    {
        $mes = Mes::de($fecha);
        $valores = $variables?->valores;
        if (($valores['tope_bonificacion'] ?? 0.0) <= 0 || $valores['bonificacion_menor'] <= 0 || $valores['bonificacion_mayor'] <= 0) {
            return "No se calcula: faltan el tope o los porcentajes de la bonificación en las variables generales de {$mes->anio}.";
        }

        $salario = $contrato->salario($fecha);
        $gastos = $contrato->gastosRepresentacion($mes);
        $porcentaje = $valores[$salario + $gastos <= $valores['tope_bonificacion'] ? 'bonificacion_menor' : 'bonificacion_mayor'];
        $base = Pesos::escribir($salario).($gastos > 0 ? ' de sueldo y '.Pesos::escribir($gastos).' de gastos de representación' : '');

        return [($salario + $gastos) * $porcentaje / 100, Pesos::numero($porcentaje)." % de {$base}"];
    }
}
