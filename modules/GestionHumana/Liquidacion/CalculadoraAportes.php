<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/**
 * Los aportes de un empleado en un mes: salud, pensión, fondo de solidaridad,
 * riesgos y parafiscales. Es el único cálculo; lo usan el pago, la retención,
 * los retroactivos y la planilla.
 *
 * Cada aporte se redondea a 100 hacia arriba una sola vez por registro de la
 * planilla (Decreto 1990 de 2016) y la entidad paga lo que falta después de lo
 * del empleado. Redondear cada renglón y cada parte daba 100 o 200 de más, que
 * se corregían a mano.
 */
final readonly class CalculadoraAportes
{
    /** Salarios mínimos hasta los que se cotiza (Ley 797 de 2003, artículo 5). */
    private const int TOPE = 25;

    public function __construct(private float $salarioMinimo, private FondoSolidaridad $fondo)
    {
    }

    /**
     * @param  list<RenglonNomina>  $renglones  los de un solo empleado
     * @return list<array{base_ibc: float, base_para: float, base_arl: float, valor_salud_empleado: float, valor_salud_empresa: float, valor_total_salud: float, valor_pension_empleado: float, valor_pension_empresa: float, valor_total_pension: float, valor_fondo: float, fondo_vacaciones: float, valor_arl: float, valor_aporte_ccf: float, valor_aporte_sena: float, valor_aporte_icbf: float, valor_aporte_inst: float, valor_aporte_esap: float}>
     *                en el mismo orden; `fondo_vacaciones` no se descuenta aquí: se descontó al pagar las vacaciones, y va en la planilla
     */
    public function calcular(array $renglones, AportesDelMes $otras = new AportesDelMes()): array
    {
        $bases = $this->bases($renglones, $otras->base);
        [$fondo, $fondoVacaciones] = $this->fondos($renglones, $bases, $otras);

        $por = static fn (callable $tarifa): array => self::repartirPorRegistro($renglones, array_map(
            static fn (RenglonNomina $renglon, float $base): float => $base * $tarifa($renglon),
            $renglones,
            $bases,
        ));
        $saludEmpleado = $por(static fn (RenglonNomina $r): float => $r->saludEmpleado);
        $salud = $por(static fn (RenglonNomina $r): float => $r->salud);
        $pensionEmpleado = $por(static fn (RenglonNomina $r): float => $r->pensionEmpleado);
        $pension = $por(static fn (RenglonNomina $r): float => $r->pension);
        $arl = $por(static fn (RenglonNomina $r): float => $r->arl);
        $parafiscales = [];
        foreach (['ccf', 'sena', 'icbf', 'inst', 'esap'] as $aporte) {
            $parafiscales[$aporte] = self::repartirPorRegistro($renglones, array_map(
                static fn (RenglonNomina $r): float => $r->baseParafiscal * $r->parafiscales[$aporte],
                $renglones,
            ));
        }

        return array_map(static fn (int $i): array => [
            'base_ibc' => round($bases[$i]),
            'base_para' => round($renglones[$i]->baseParafiscal),
            'base_arl' => $renglones[$i]->tieneArl ? round($bases[$i]) : 0.0,
            'valor_salud_empleado' => $saludEmpleado[$i],
            'valor_salud_empresa' => $salud[$i] - $saludEmpleado[$i],
            'valor_total_salud' => $salud[$i],
            'valor_pension_empleado' => $pensionEmpleado[$i],
            'valor_pension_empresa' => $pension[$i] - $pensionEmpleado[$i],
            'valor_total_pension' => $pension[$i],
            'valor_fondo' => $fondo[$i],
            'fondo_vacaciones' => $fondoVacaciones[$i],
            'valor_arl' => $arl[$i],
            'valor_aporte_ccf' => $parafiscales['ccf'][$i],
            'valor_aporte_sena' => $parafiscales['sena'][$i],
            'valor_aporte_icbf' => $parafiscales['icbf'][$i],
            'valor_aporte_inst' => $parafiscales['inst'][$i],
            'valor_aporte_esap' => $parafiscales['esap'][$i],
        ], array_keys($renglones));
    }

    /**
     * La base de cada renglón, hasta llenar el tope del mes. El pago de las
     * vacaciones tiene el suyo: puede ser de días de otro mes.
     *
     * @param  list<RenglonNomina>  $renglones
     * @return list<float>
     */
    private function bases(array $renglones, float $cotizado): array
    {
        $tope = self::TOPE * $this->salarioMinimo;
        $cupo = max(0.0, $tope - $cotizado);
        $bases = [];
        foreach ($renglones as $renglon) {
            if (! $renglon->cotiza()) {
                $bases[] = $renglon->base;
            } elseif ($renglon->registro === Registro::VacacionesPagadas) {
                $bases[] = min($renglon->base, $tope);
            } else {
                $bases[] = $base = min($renglon->base, $cupo);
                $cupo -= $base;
            }
        }

        return $bases;
    }

    /**
     * La tarifa sale de todo lo que cotizó en el mes; se descuenta lo que
     * falte después de las otras liquidaciones, en el renglón de mayor base.
     * El pago de las vacaciones usa la tarifa de su salario mensual.
     *
     * @param  list<RenglonNomina>  $renglones
     * @param  list<float>  $bases
     * @return array{list<float>, list<float>}  lo que se descuenta y lo de las vacaciones ya pagadas
     */
    private function fondos(array $renglones, array $bases, AportesDelMes $otras): array
    {
        $descuento = $vacaciones = $ceros = array_fill(0, count($renglones), 0.0);
        $porCobrar = [];
        $baseMes = $otras->base;
        foreach ($renglones as $i => $renglon) {
            if (! $renglon->aportaFondo || $renglon->registro === Registro::VacacionesPagadas) {
                continue;
            }
            $baseMes += $bases[$i];
            if ($renglon->registro !== Registro::Vacaciones) {
                $porCobrar[$i] = $bases[$i];
            }
        }

        $tarifa = $this->fondo->tarifa($baseMes);
        if ($porCobrar !== []) {
            $debido = self::alCien($tarifa * (array_sum($porCobrar) + $otras->base - $otras->baseVacaciones));
            $descuento[self::mayor($porCobrar)] = max(0.0, $debido - $otras->fondo);
        }

        $deVacaciones = $pagadas = $ceros;
        foreach ($renglones as $i => $renglon) {
            if ($renglon->aportaFondo && $renglon->registro === Registro::Vacaciones) {
                $deVacaciones[$i] = $tarifa * $bases[$i];
            } elseif ($renglon->aportaFondo && $renglon->registro === Registro::VacacionesPagadas) {
                $pagadas[$i] = $this->fondo->tarifa($renglon->salario) * $bases[$i];
            }
        }
        foreach (self::repartir($pagadas) as $i => $valor) {
            $descuento[$i] += $valor;
        }

        return [$descuento, self::repartir($deVacaciones)];
    }

    /**
     * @param  list<RenglonNomina>  $renglones
     * @param  list<float>  $valores
     * @return array<int, float>
     */
    private static function repartirPorRegistro(array $renglones, array $valores): array
    {
        $grupos = [];
        foreach ($renglones as $i => $renglon) {
            $grupos[$renglon->registro->name][$i] = $valores[$i];
        }

        return array_replace([], ...array_map(self::repartir(...), array_values($grupos)));
    }

    /**
     * Redondea la suma a 100 hacia arriba; los renglones menores, a 100 hacia
     * abajo, y el mayor, que suele ser el sueldo, lleva la diferencia.
     *
     * @param  array<int, float>  $valores
     * @return array<int, float>
     */
    private static function repartir(array $valores): array
    {
        if ($valores === []) {
            return [];
        }
        $mayor = self::mayor($valores);
        $total = self::alCien(array_sum($valores));
        foreach ($valores as $i => $valor) {
            $valores[$i] = $i === $mayor ? 0.0 : floor(round($valor, 2) / 100) * 100;
        }
        $valores[$mayor] = $total - array_sum($valores);

        return $valores;
    }

    /** @param  non-empty-array<int, float>  $valores */
    private static function mayor(array $valores): int
    {
        return (int) array_search(max($valores), $valores, true);
    }

    private static function alCien(float $valor): float
    {
        return ceil(round($valor, 2) / 100) * 100;
    }
}
