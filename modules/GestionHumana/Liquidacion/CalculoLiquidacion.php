<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Los aportes, los descuentos y el neto de cada renglón. El tope de cotización, el fondo de
 * solidaridad y el redondeo son por persona, aunque tenga dos contratos en el mes.
 */
final readonly class CalculoLiquidacion
{
    /** Lo que calcula CalculadoraAportes con otro nombre en el renglón. */
    private const array BASES = ['base_ibc' => 'valor_ibc', 'base_para' => 'valor_ibc_para', 'base_arl' => 'valor_ibc_arl'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<array<string, mixed>>  $personas  de PagosPreliquidacion::personas() o Planilla::unir()
     * @return list<array<string, mixed>>  las mismas, con los valores en cada uno de sus `novedades`
     *
     * @throws SinVariablesGenerales
     */
    public function de(array $personas): array
    {
        $repositorio = new AportesDelMesRepository($this->db);
        // Una planilla no cuenta las liquidaciones que une. Un pago, la suya si ya existe; un retroactivo sí cuenta la original.
        $liquidaciones = array_values(array_unique(array_merge(...array_map(static fn (array $persona): array => $persona['liquidaciones_id'] ?? [], $personas))));
        $novedades = $liquidaciones === [] ? array_values(array_unique(array_column(array_filter($personas, static fn (array $persona): bool => ! $persona['retroactivo']), 'novedad_id'))) : [];
        $rangos = $this->db->table('humfondosoli')->where('estado', 'S')->get(['rangoinicial', 'porcentaje']);
        $calculadoras = $otras = $minimos = [];
        foreach ($personas as &$persona) {
            [$vigencia, $mes] = [(int) $persona['vigencia'], (int) $persona['mes']];
            $minimo = $minimos[$vigencia] ??= (float) (new VariablesGeneralesRepository($this->db))->deVigencia($vigencia)->valores['salario'];
            $calculadoras[$vigencia] ??= new CalculadoraAportes($minimo, FondoSolidaridad::fromRows($rangos->map(static fn (object $rango): array => ['rangoinicial' => (float) $rango->rangoinicial * $minimo, 'porcentaje' => (float) $rango->porcentaje / 100])));
            $otras["$vigencia-$mes"] ??= $repositorio->otras($vigencia, $mes, $novedades, $liquidaciones);
            $aportes = $calculadoras[$vigencia]->calcular(
                array_map(static fn (array $renglon): RenglonNomina => RenglonNomina::fromRow($renglon, $minimo), $persona['novedades']),
                $otras["$vigencia-$mes"]['d'.$persona['documento']] ?? new AportesDelMes(),
            );
            $persona['novedades'] = array_map(self::renglon(...), $persona['novedades'], $aportes);
        }

        return $personas;
    }

    /**
     * Los renglones de todas las personas, uno tras otro, como se muestran y se guardan.
     *
     * @param  list<array<string, mixed>>  $personas  de de()
     * @return list<array<string, mixed>>
     */
    public static function filas(array $personas): array
    {
        $filas = [];
        foreach ($personas as $persona) {
            foreach ($persona['novedades'] as $renglon) {
                // Sin salario no se guardan.
                if ($renglon['salario'] > 0) {
                    $filas[] = ['type' => 'det', 'tipo_pago' => $renglon['tipo'], 'id' => $renglon['contrato_id'], 'liquidacion_id' => $renglon['liquidacion_id'] ?? 0] + $renglon;
                }
            }
        }

        return $filas;
    }

    /**
     * @param  array<string, mixed>  $renglon
     * @param  array<string, float>  $aportes
     * @return array<string, mixed>
     */
    private static function renglon(array $renglon, array $aportes): array
    {
        foreach (self::BASES as $calculada => $campo) {
            $renglon[$campo] = $aportes[$calculada];
        }
        $descuentos = $renglon['descuento'] + $aportes['valor_fondo'] + $aportes['valor_salud_empleado'] + $aportes['valor_pension_empleado'] + $renglon['retencion'];

        return [
            ...$renglon,
            ...array_diff_key($aportes, self::BASES),
            'valor_descuento' => $renglon['descuento'],
            'valor_retencion' => $renglon['retencion'],
            'valor_total_descuentos' => $descuentos,
            // Los días de vacaciones ya se pagaron: no suman ni restan.
            'valor_neto' => ($renglon['novedad'] ?? 0) === PagosPreliquidacion::VACACIONES ? 0.0 : $renglon['total'] - $descuentos,
        ];
    }
}
