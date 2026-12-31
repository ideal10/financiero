<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

/**
 * Las cesantías anualizadas de un empleado público y sus intereses (Decreto 1045 de 1978,
 * art. 45; Decreto 1160 de 1947, art. 6; Ley 50 de 1990, art. 99): un mes de salario por el año civil, o la parte de los
 * días trabajados, y el 12 % anual sobre ese valor. Reglas:
 * docs/es/gestion-humana/prestaciones.md.
 */
final class CalculadoraCesantias
{
    /** Las prestaciones que son factor de las cesantías. */
    private const array DOCEAVAS = [Prestacion::PrimaServicios, Prestacion::PrimaVacaciones, Prestacion::BonificacionServicios, Prestacion::PrimaNavidad];

    private const float INTERES = 0.12;

    /**
     * Las del corte del 31 de diciembre: se proponen en diciembre, enero y febrero.
     *
     * @param  Prestacion  $prestacion  Cesantias o InteresesCesantias
     * @param  Mes  $mes  el de la preliquidación
     * @param  array<int, VariablesGenerales>  $variables  por año; puede faltar alguno
     */
    public static function calcular(Prestacion $prestacion, ContratoPrestacion $contrato, Mes $mes, array $variables): ResultadoPrestacion
    {
        $manual = $contrato->porqueManual() ?? self::porqueManual($contrato);
        if ($manual !== null) {
            return ResultadoPrestacion::manual($manual);
        }
        if ($mes->mes > 2 && $mes->mes < 12) {
            return ResultadoPrestacion::noSeDebe("Se liquidan el 31/12/{$mes->anio}. Si la persona se retira antes, registre el retiro en su contrato.");
        }

        $anio = $mes->mes === 12 ? $mes->anio : $mes->anio - 1;
        $corte = new DateTimeImmutable("{$anio}-12-31");
        if ($contrato->ingreso > $corte) {
            return ResultadoPrestacion::noSeDebe("Ingresó el {$contrato->ingreso->format('d/m/Y')}, después del 31/12/{$anio}.");
        }
        $pago = $contrato->pagoDesde($prestacion, Mes::de($corte));
        if ($pago !== null) {
            return ResultadoPrestacion::noSeDebe("Lo de {$anio} ya está en la preliquidación {$pago->preliquidacion}, de {$pago->mes->nombre()}.");
        }
        if (! isset($variables[$anio])) {
            return ResultadoPrestacion::manual("No se calcula: faltan las variables generales de {$anio}.");
        }

        return self::liquidar(
            $prestacion,
            $contrato,
            $corte,
            Mes::de($corte),
            $variables[$anio],
            $prestacion === Prestacion::Cesantias ? 'Van al fondo de cesantías, antes del 15 de febrero: no se le pagan a la persona.' : '',
        );
    }

    /**
     * La parte del año que termina en el corte.
     *
     * @param  Mes  $hasta  el último mes cuyos pagos cuentan como factor
     * @param  string  $nota  lo que hay que saber, además de lo que falte
     */
    public static function liquidar(Prestacion $prestacion, ContratoPrestacion $contrato, DateTimeImmutable $corte, Mes $hasta, VariablesGenerales $variables, string $nota = ''): ResultadoPrestacion
    {
        $salario = $contrato->salario($corte);
        $promedio = $contrato->promedio($corte, $variables);
        $doceavas = Doceavas::de($contrato, $corte, $hasta, self::DOCEAVAS);
        $otros = [
            'gastos de representación' => $contrato->gastosRepresentacion($hasta),
            'promedio de horas extras y recargos' => $contrato->promedioHoras($hasta),
        ] + $doceavas->factores();
        $factores = $promedio === null ? Factores::de($salario, $variables, $otros) : Factores::enPromedio($promedio, $otros);
        $dias = DiasTrabajados::entre($contrato->ingreso, new DateTimeImmutable($corte->format('Y').'-01-01'), $corte);
        $valor = round($factores->total() * $dias / DiasTrabajados::ANIO);
        $parte = $dias < DiasTrabajados::ANIO ? ", por {$dias} de ".DiasTrabajados::ANIO.' días' : '';
        $aviso = trim(($promedio === null ? '' : 'El salario cambió en los tres últimos meses: se toma el promedio del último año. ').$doceavas->aviso($salario).' '.$nota);

        return $prestacion === Prestacion::InteresesCesantias
            ? ResultadoPrestacion::calculado($valor * self::INTERES * $dias / DiasTrabajados::ANIO, $dias, 'El 12 % al año de las cesantías, '.Pesos::escribir($valor)."{$parte}.", $aviso)
            : ResultadoPrestacion::calculado($valor, $dias, 'Un mes de '.Pesos::escribir($factores->total())." ({$factores->cuenta()}){$parte}.", $aviso);
    }

    /** Por qué el sistema no calcula las de este contrato, o null si las calcula. */
    public static function porqueManual(ContratoPrestacion $contrato): ?string
    {
        return $contrato->cesantiasMensuales ? 'No se calcula: el contrato dice que las cesantías se pagan cada mes.' : null;
    }
}
