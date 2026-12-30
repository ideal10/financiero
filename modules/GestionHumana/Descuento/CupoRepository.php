<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\CalculadoraAportes;
use Modules\GestionHumana\Liquidacion\FondoSolidaridad;
use Modules\GestionHumana\Liquidacion\Registro;
use Modules\GestionHumana\Liquidacion\RenglonNomina;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\GestionHumana\Parafiscal\ParafiscalRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Modules\GestionHumana\Retencion\CalculadoraRetencion;
use Modules\GestionHumana\Retencion\Deducciones;
use Modules\GestionHumana\Retencion\PagosMes;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Lee el salario de un contrato y lo que ya se le descuenta en un mes.
 *
 * Una libranza llega a años que todavía no tienen parámetros: se usan los del
 * último año anterior, como hace el salario del nivel.
 */
final readonly class CupoRepository
{
    /** Lo que se le descuenta al sueldo; la Ley 1527 no cuenta las prestaciones. */
    public const string SUELDO = '01';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $mes  AAAA-MM
     * @param  int  $excepto  el descuento que se está editando
     * @return CupoDescuento|null  null si el contrato no existe o su cargo no tiene salario
     */
    public function de(int $contrato, string $mes, int $excepto = 0): ?CupoDescuento
    {
        $vigencia = (int) substr($mes, 0, 4);
        $salario = $this->salario($contrato, $vigencia);
        if ($salario <= 0) {
            return null;
        }
        $variables = $this->variables($vigencia);
        $minimo = $variables?->valores['salario'] ?? 0.0;

        return new CupoDescuento($salario, $this->deLey($contrato, $salario, $minimo, $variables?->valores['uvt'] ?? 0.0), $this->otros($contrato, $mes, $excepto), $minimo);
    }

    /** El del nivel del cargo; en un contrato renovado, el cargo de la última renovación. */
    private function salario(int $contrato, int $vigencia): float
    {
        $fila = $this->db->table('hum_contratos')->where('id', $contrato)->first(['cargo_id', 'estado']);
        if ($fila === null) {
            return 0.0;
        }
        $cargo = $fila->cargo_id;
        if ($fila->estado === 'RENOVADO') {
            $cargo = $this->db->table('hum_contratos_renovacion as r')->join('hum_contratos_novedades as n', 'n.id', '=', 'r.novedad_id')
                ->where('n.contrato_id', $contrato)->orderByDesc('r.fecha_inicial')->orderByDesc('r.id')->value('r.cargo_id') ?? $cargo;
        }

        return (float) $this->db->table('planaccargos as c')->where('c.codcargo', $cargo)
            ->selectRaw(NivelSalarialRepository::valorSql($vigencia, 'c.clasificacion').' AS salario')->value('salario');
    }

    private function variables(int $vigencia): ?VariablesGenerales
    {
        $fila = $this->db->table(VariablesGeneralesRepository::TABLA)->where('vigencia', '<=', (string) $vigencia)->orderByDesc('vigencia')->first();

        return $fila === null ? null : VariablesGenerales::fromRow($fila);
    }

    /** De un mes completo con solo el sueldo. La retención va sin las deducciones que el empleado pueda tener. */
    private function deLey(int $contrato, float $salario, float $minimo, float $uvt): float
    {
        // Un pensionado no aporta a pensión: se sabe por cómo se le liquidó el último sueldo.
        $ultimo = $this->db->table('hum_novedadespagos')->where('idfun', $contrato)->where('tipo', self::SUELDO)->orderByDesc('id')->first(['pse', 'ppe']);
        $parametros = (new ParametrosNominaRepository($this->db))->actuales()->valores;
        $salud = ($ultimo->pse ?? 'S') === 'S' ? $this->tarifa((string) $parametros['salud_empleado']) : 0.0;
        $pension = ($ultimo->ppe ?? 'S') === 'S' ? $this->tarifa((string) $parametros['pension_empleado']) : 0.0;

        $rangos = $this->db->table('humfondosoli')->where('estado', 'S')->get()
            ->map(static fn (object $fila): array => ['rangoinicial' => (float) $fila->rangoinicial * $minimo, 'porcentaje' => (float) $fila->porcentaje / 100]);
        $sueldo = new RenglonNomina(Registro::Ordinario, $salario, $salario, saludEmpleado: $salud, salud: $salud, pensionEmpleado: $pension, pension: $pension, aportaFondo: $pension > 0 && $minimo > 0);
        [$aporte] = (new CalculadoraAportes($minimo > 0 ? $minimo : INF, FondoSolidaridad::fromRows($rangos)))->calcular([$sueldo]);
        $aportes = $aporte['valor_salud_empleado'] + $aporte['valor_pension_empleado'] + $aporte['valor_fondo'];

        $retencion = $uvt > 0 ? (new CalculadoraRetencion($uvt))->procedimiento1(new PagosMes(laboral: $salario, aportes: $aportes), new Deducciones())['retencion'] : 0.0;

        return $aportes + round($retencion);
    }

    private function tarifa(string $codigo): float
    {
        return (float) ((new ParafiscalRepository($this->db))->encontrar($codigo)->porcentaje ?? 0) / 100;
    }

    private function otros(int $contrato, string $mes, int $excepto): float
    {
        return (float) $this->db->table('humretenempleados_det as d')->join('humretenempleados as r', 'r.id', '=', 'd.cab_id')
            ->where('r.idfuncionario', $contrato)->whereIn('r.estado', ['S', 'P'])->where('r.id', '<>', $excepto)
            ->where('d.mes', $mes)->where('d.tipo_pago', self::SUELDO)->sum('d.valor');
    }
}
