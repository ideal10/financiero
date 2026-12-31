<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

/**
 * Lo que se paga por unas vacaciones de un empleado público (Decreto 1045 de 1978, arts. 8,
 * 17, 20, 25 y 29; Decreto 312 de 2026, art. 16): el descanso o su indemnización, la prima
 * de vacaciones y la bonificación especial de recreación. Reglas:
 * docs/es/gestion-humana/prestaciones.md.
 */
final class CalculadoraVacaciones
{
    /** Entre los que se divide la remuneración del mes. */
    private const int DIAS_MES = 30;

    private const int DIAS_PRIMA = 15;

    /**
     * @param  Prestacion  $prestacion  una de las de vacaciones
     * @param  Mes  $mes  el de la preliquidación
     * @param  VariablesGenerales  $variables  las del año de la preliquidación
     */
    public static function calcular(Prestacion $prestacion, ContratoPrestacion $contrato, Mes $mes, VariablesGenerales $variables): ResultadoPrestacion
    {
        $manual = $contrato->porqueManual();
        if ($manual !== null) {
            return ResultadoPrestacion::manual($manual);
        }

        $modalidad = match ($prestacion) {
            Prestacion::Vacaciones => Modalidad::Disfrutadas,
            Prestacion::IndemnizacionVacaciones => Modalidad::Compensadas,
            default => null,
        };
        // Se pagan antes de empezar: las de este mes, las del siguiente o las que quedaron del anterior.
        $vacaciones = array_filter($contrato->vacaciones, static fn (Vacacion $vacacion): bool => ($modalidad === null || $vacacion->modalidad === $modalidad) && abs(Mes::de($vacacion->desde)->desde($mes)) <= 1);
        if ($vacaciones === []) {
            return ResultadoPrestacion::noSeDebe('No hay vacaciones'.($modalidad === null ? '' : ' '.mb_strtolower($modalidad->nombre()))." registradas que empiecen cerca de {$mes->nombre()}. Regístrelas en Vacaciones.");
        }

        foreach ($vacaciones as $vacacion) {
            $pago = $contrato->pagoDesde($prestacion, Mes::de($vacacion->desde->modify('first day of previous month')));
            if ($pago === null) {
                return self::pagar($prestacion, $vacacion, $contrato, $mes, $variables);
            }
        }

        return ResultadoPrestacion::noSeDebe("La de las vacaciones que empiezan el {$vacacion->desde->format('d/m/Y')} ya está en la preliquidación {$pago->preliquidacion}, de {$pago->mes->nombre()}.");
    }

    private static function pagar(Prestacion $prestacion, Vacacion $vacacion, ContratoPrestacion $contrato, Mes $mes, VariablesGenerales $variables): ResultadoPrestacion
    {
        $fechas = " Vacaciones del {$vacacion->desde->format('d/m/Y')} al {$vacacion->hasta->format('d/m/Y')}.";
        $esDescanso = $prestacion === Prestacion::Vacaciones || $prestacion === Prestacion::IndemnizacionVacaciones;
        if (! $esDescanso && $vacacion->anios() === 0) {
            return ResultadoPrestacion::noSeDebe('Son menos de '.Vacacion::DIAS_POR_ANIOS[1].' días: se toman como el resto de unas vacaciones interrumpidas, que ya la pagaron. Si no, escriba el valor y el motivo.'.$fechas);
        }

        // El del día en que empieza el descanso (art. 17), en el año de esta nómina.
        $salario = $contrato->salario(max(new DateTimeImmutable("{$mes->anio}-01-01"), min($vacacion->desde, $mes->ultimoDia())));
        if ($prestacion === Prestacion::BonificacionRecreacion) {
            $dias = (int) ($variables->valores['dias_recreacion'] ?? 0) * $vacacion->anios();

            return $dias === 0
                ? ResultadoPrestacion::manual("No se calcula: faltan los días de la bonificación de recreación en las variables generales de {$mes->anio}.")
                : ResultadoPrestacion::calculado($salario / self::DIAS_MES * $dias, $dias, "{$dias} días de sueldo de ".Pesos::escribir($salario).'.'.$fechas);
        }

        $prima = $contrato->ultimaPrimaServicios($mes);
        $bonificacion = $contrato->ultimaBonificacion($mes);
        $factores = Factores::de($salario, $variables, [
            'gastos de representación' => $contrato->gastosRepresentacion($mes),
            'la doceava de la prima de servicios' => $prima / 12,
            'la doceava de la bonificación' => $bonificacion / 12,
        ]);
        $dias = $esDescanso ? $vacacion->diasCalendario() : self::DIAS_PRIMA * $vacacion->anios();
        $faltan = array_keys(array_filter([
            'la prima de servicios' => $prima <= 0 && Mes::de($contrato->ingreso)->desde(self::ultimoJunio($mes)) <= 0,
            'la bonificación por servicios' => $bonificacion <= 0 && $contrato->ingreso->modify('+1 year') <= $vacacion->desde,
        ]));

        return ResultadoPrestacion::calculado(
            $factores->total() / self::DIAS_MES * $dias,
            $dias,
            "{$dias} días de ".Pesos::escribir($factores->total())." al mes ({$factores->cuenta()}).".$fechas,
            $faltan === [] ? '' : 'No está guardada '.implode(' ni ', $faltan).' del último año. Si la recibió, falta su doceava parte.',
        );
    }

    private static function ultimoJunio(Mes $mes): Mes
    {
        return new Mes($mes->mes >= 6 ? $mes->anio : $mes->anio - 1, 6);
    }
}
