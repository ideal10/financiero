<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

/**
 * La prima de servicios de los empleados públicos territoriales (Decreto 2351 de 2014
 * y Decreto 1042 de 1978, art. 58): quince días de remuneración por el año que va del
 * 1 de julio al 30 de junio, o la parte del tiempo trabajado. Reglas:
 * docs/es/gestion-humana/prestaciones.md.
 */
final class CalculadoraPrimaServicios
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

        $corte = new DateTimeImmutable("{$mes->anio}-06-30");
        if ($mes->mes < 6) {
            return ResultadoPrestacion::noSeDebe('Se causa el 30/06/'.$mes->anio.'.');
        }
        if ($contrato->ingreso > $corte) {
            return ResultadoPrestacion::noSeDebe("Ingresó el {$contrato->ingreso->format('d/m/Y')}, después del 30/06/{$mes->anio}.");
        }
        $pago = $contrato->pagoDesde(Prestacion::PrimaServicios, Mes::de($corte));
        if ($pago !== null) {
            return ResultadoPrestacion::noSeDebe("La de {$mes->anio} ya está en la preliquidación {$pago->preliquidacion}, de {$pago->mes->nombre()}.");
        }

        $salario = $contrato->salarios[$mes->anio] ?? 0.0;
        $desde = new Mes($mes->anio - 1, 7);
        $hasta = Mes::de($corte);
        $bonificacion = $contrato->pagado(Prestacion::BonificacionServicios, $desde, $hasta);
        $factores = Factores::de($salario, $variables, [
            // Solo son factor para gobernadores y alcaldes.
            'gastos de representación' => $contrato->vinculacion === TipoVinculacion::EleccionPopular ? $contrato->gastosRepresentacion($hasta) : 0.0,
            'la doceava de la bonificación' => $bonificacion / 12,
        ]);
        $dias = DiasTrabajados::entre($contrato->ingreso, new DateTimeImmutable(($mes->anio - 1).'-07-01'), $corte);

        return ResultadoPrestacion::calculado(
            $factores->total() / 2 * $dias / DiasTrabajados::ANIO,
            $dias,
            'La mitad de '.Pesos::escribir($factores->total())." ({$factores->cuenta()})"
                .($dias < DiasTrabajados::ANIO ? ", por {$dias} de ".DiasTrabajados::ANIO.' días' : '').'.',
            $bonificacion <= 0 && $contrato->ingreso->modify('+1 year') <= $corte
                ? "No hay una bonificación por servicios guardada entre {$desde->nombre()} y {$hasta->nombre()}. Si la recibió, falta su doceava parte."
                : '',
        );
    }
}
