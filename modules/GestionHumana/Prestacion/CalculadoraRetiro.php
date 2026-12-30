<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Vacacion\Vacacion;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

/**
 * Lo que se debe a un empleado público que se retira: la parte de cada prestación por los
 * días trabajados desde que empezó su año (Decreto 2418 de 2015, art. 4; Decreto 312 de
 * 2026, arts. 7 y 17; Ley 995 de 2005; Decreto 404 de 2006). Reglas:
 * docs/es/gestion-humana/prestaciones.md.
 */
final class CalculadoraRetiro
{
    private const int DIAS_MES = 30;

    /** Los quince días hábiles de un año de vacaciones: tres semanas, sin contar festivos. */
    private const int DIAS_VACACIONES = 21;

    private const int DIAS_PRIMA = 15;

    /**
     * @param  DateTimeImmutable  $retiro  el último día que trabajó
     * @param  array<int, VariablesGenerales>  $variables  por año; puede faltar alguno
     */
    public static function calcular(Prestacion $prestacion, ContratoPrestacion $contrato, DateTimeImmutable $retiro, array $variables): ResultadoPrestacion
    {
        $esCesantia = $prestacion === Prestacion::Cesantias || $prestacion === Prestacion::InteresesCesantias;
        $manual = $contrato->porqueManual() ?? ($esCesantia ? CalculadoraCesantias::porqueManual($contrato) : null);
        if ($manual !== null) {
            return ResultadoPrestacion::manual($manual);
        }
        $fin = "Se retira el {$retiro->format('d/m/Y')}.";
        if ($prestacion === Prestacion::Vacaciones) {
            return ResultadoPrestacion::noSeDebe("{$fin} Las vacaciones que no disfrutó se pagan como indemnización, en la variable 41.");
        }
        $mes = Mes::de($retiro);
        $pago = $contrato->pagoDesde($prestacion, $mes);
        if ($pago !== null) {
            return ResultadoPrestacion::noSeDebe("{$fin} Ya está en la preliquidación {$pago->preliquidacion}, de {$pago->mes->nombre()}.");
        }
        $generales = $variables[$mes->anio] ?? null;
        if ($generales === null) {
            return ResultadoPrestacion::manual("No se calcula: faltan las variables generales de {$mes->anio}.");
        }

        // Lo del mes del retiro es la propia liquidación: no es factor de ella.
        $antes = Mes::de($retiro->modify('first day of previous month'));
        if ($esCesantia) {
            $anterior = new Mes($mes->anio - 1, 12);
            $falta = $mes->mes <= 2 && $contrato->ingreso <= $anterior->ultimoDia() && $contrato->pagoDesde($prestacion, $anterior) === null
                ? "No está guardado lo de {$anterior->anio}: si no se ha pagado, súmelo."
                : '';

            return CalculadoraCesantias::liquidar($prestacion, $contrato, $retiro, $antes, $generales, $falta);
        }

        $desde = self::comienzo($prestacion, $contrato, $retiro);
        $dias = DiasTrabajados::entre($contrato->ingreso, $desde, $retiro);
        if ($prestacion === Prestacion::BonificacionServicios) {
            $anual = CalculadoraBonificacion::anual($contrato, $mes, $generales);
            if (is_string($anual)) {
                return ResultadoPrestacion::manual($anual);
            }
            [$completa, $cuenta, $aviso] = [...$anual, ''];
        } elseif ($prestacion === Prestacion::BonificacionRecreacion) {
            $diasRecreacion = (int) ($generales->valores['dias_recreacion'] ?? 0);
            if ($diasRecreacion === 0) {
                return ResultadoPrestacion::manual("No se calcula: faltan los días de la bonificación de recreación en las variables generales de {$mes->anio}.");
            }
            $salario = $contrato->salarios[$mes->anio] ?? 0.0;
            [$completa, $cuenta, $aviso] = [$salario / self::DIAS_MES * $diasRecreacion, "{$diasRecreacion} días de sueldo de ".Pesos::escribir($salario), ''];
        } else {
            [$completa, $cuenta, $aviso] = self::remuneracion($prestacion, $contrato, $retiro, $antes, $generales);
        }

        return ResultadoPrestacion::calculado(
            $completa * $dias / DiasTrabajados::ANIO,
            $dias,
            $cuenta.($dias < DiasTrabajados::ANIO ? ", por {$dias} de ".DiasTrabajados::ANIO.' días' : '').". {$fin}",
            trim($aviso.' '.self::pendiente($prestacion, $contrato, $desde)),
        );
    }

    /**
     * La de un año completo de las que se pagan sobre la remuneración, no solo sobre el sueldo.
     *
     * @return array{float, string, string}  el valor, su cuenta y lo que falte
     */
    private static function remuneracion(Prestacion $prestacion, ContratoPrestacion $contrato, DateTimeImmutable $retiro, Mes $antes, VariablesGenerales $variables): array
    {
        $doceavas = Doceavas::de($contrato, $retiro, $antes, match ($prestacion) {
            Prestacion::PrimaServicios => [Prestacion::BonificacionServicios],
            Prestacion::PrimaNavidad => CalculadoraPrimaNavidad::DOCEAVAS,
            default => [Prestacion::PrimaServicios, Prestacion::BonificacionServicios],
        });
        $salario = $contrato->salarios[(int) $retiro->format('Y')] ?? 0.0;
        // En la prima de servicios solo son factor para gobernadores y alcaldes.
        $conGastos = $prestacion !== Prestacion::PrimaServicios || $contrato->vinculacion === TipoVinculacion::EleccionPopular;
        $factores = Factores::de($salario, $variables, ['gastos de representación' => $conGastos ? $contrato->gastosRepresentacion($antes) : 0.0] + $doceavas->factores());
        [$parte, $nombre] = match ($prestacion) {
            Prestacion::PrimaServicios => [1 / 2, 'La mitad de'],
            Prestacion::PrimaNavidad => [1, 'Un mes de'],
            Prestacion::PrimaVacaciones => [self::DIAS_PRIMA / self::DIAS_MES, self::DIAS_PRIMA.' días de'],
            default => [self::DIAS_VACACIONES / self::DIAS_MES, self::DIAS_VACACIONES.' días de'],
        };

        return [$factores->total() * $parte, "{$nombre} ".Pesos::escribir($factores->total())." al mes ({$factores->cuenta()})", $doceavas->aviso($salario)];
    }

    /** El día en que empezó el año que se liquida: el de servicio, el de julio o el civil. */
    private static function comienzo(Prestacion $prestacion, ContratoPrestacion $contrato, DateTimeImmutable $retiro): DateTimeImmutable
    {
        $anio = (int) $retiro->format('Y');
        $comienzo = static fn (int $anio): DateTimeImmutable => match ($prestacion) {
            Prestacion::PrimaServicios => new DateTimeImmutable("{$anio}-07-01"),
            Prestacion::PrimaNavidad => new DateTimeImmutable("{$anio}-01-01"),
            default => $contrato->aniversario($anio),
        };

        return $comienzo($anio) <= $retiro ? $comienzo($anio) : $comienzo($anio - 1);
    }

    /** Lo del año anterior que no aparece en el sistema: no se suma, porque pudo pagarse antes de usarlo. */
    private static function pendiente(Prestacion $prestacion, ContratoPrestacion $contrato, DateTimeImmutable $desde): string
    {
        if ($desde <= $contrato->ingreso || $prestacion === Prestacion::PrimaNavidad) {
            return '';
        }
        if ($prestacion === Prestacion::PrimaServicios || $prestacion === Prestacion::BonificacionServicios) {
            $causacion = Mes::de($prestacion === Prestacion::PrimaServicios ? $desde->modify('-1 day') : $desde);

            return $contrato->pagoDesde($prestacion, $causacion) === null ? "No está guardada la de {$causacion->nombre()}: si no se ha pagado, súmela." : '';
        }

        return array_any($contrato->vacaciones, static fn (Vacacion $vacacion): bool => $vacacion->desde >= $desde)
            ? ''
            : "No hay vacaciones registradas desde el {$desde->format('d/m/Y')}: si le quedan años sin disfrutar, súmelos.";
    }
}
