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

        $causacion = self::aniversario($contrato->ingreso, $mes->anio);
        // El de diciembre se puede pagar en enero.
        if ($causacion > $mes->ultimoDia() && $mes->mes === 1 && (int) $contrato->ingreso->format('n') === 12) {
            $causacion = self::aniversario($contrato->ingreso, $mes->anio - 1);
        }
        if ($causacion <= $contrato->ingreso) {
            return ResultadoPrestacion::noSeDebe('Cumple su primer año el '.self::aniversario($contrato->ingreso, (int) $contrato->ingreso->format('Y') + 1)->format('d/m/Y').'.');
        }
        if ($causacion > $mes->ultimoDia()) {
            return ResultadoPrestacion::noSeDebe('Cumple otro año el '.$causacion->format('d/m/Y').'.');
        }

        $pago = $contrato->pagoDesde(Prestacion::BonificacionServicios, Mes::de($causacion));
        if ($pago !== null) {
            return ResultadoPrestacion::noSeDebe("La del año que cumplió el {$causacion->format('d/m/Y')} ya está en la preliquidación {$pago->preliquidacion}, de {$pago->mes->nombre()}.");
        }

        $anio = (int) $causacion->format('Y');
        $valores = ($variables[$anio] ?? null)?->valores;
        if (($valores['tope_bonificacion'] ?? 0.0) <= 0 || $valores['bonificacion_menor'] <= 0 || $valores['bonificacion_mayor'] <= 0) {
            return ResultadoPrestacion::manual("No se calcula: faltan el tope o los porcentajes de la bonificación en las variables generales de {$anio}.");
        }

        $salario = $contrato->salarios[$anio] ?? 0.0;
        $gastos = $contrato->gastosRepresentacion(Mes::de($causacion));
        $porcentaje = $valores[$salario + $gastos <= $valores['tope_bonificacion'] ? 'bonificacion_menor' : 'bonificacion_mayor'];
        $base = Pesos::escribir($salario).($gastos > 0 ? ' de sueldo y '.Pesos::escribir($gastos).' de gastos de representación' : '');

        return ResultadoPrestacion::calculado(($salario + $gastos) * $porcentaje / 100, 360, Pesos::numero($porcentaje)." % de {$base}. Cumplió otro año el {$causacion->format('d/m/Y')}.");
    }

    /** El día en que cumple años de servicio ese año; quien ingresó un 29 de febrero, el 28 si no es bisiesto. */
    private static function aniversario(DateTimeImmutable $ingreso, int $anio): DateTimeImmutable
    {
        $mes = (int) $ingreso->format('n');
        $ultimo = (int) (new Mes($anio, $mes))->ultimoDia()->format('j');

        return $ingreso->setDate($anio, $mes, min((int) $ingreso->format('j'), $ultimo));
    }
}
