<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\CargoRepository;
use Modules\GestionHumana\Contrato\CargosContrato;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Deja los renglones de una preliquidación con lo que falta por el aumento. Cada renglón se compara
 * con el salario de hoy del cargo que la persona tenía esos días, y no con el del cargo de ahora: un
 * ascenso no es un aumento.
 */
final readonly class RetroactivoPreliquidacion
{
    private const string SUELDO = '01';

    /**
     * @param  array<string, string>  $variables  de Retroactivo::variables()
     * @param  array<array-key, string>  $nombres  de las variables de pago
     * @param  array<string, float>  $valores  los de VariablesGenerales de ese año
     * @param  array<int, float>  $salarios  el de cada cargo en ese año
     * @param  array<int, CargosContrato>  $cargos  por contrato
     * @param  array<int, int>  $deHoy  el cargo que tiene cada contrato, si la base no tiene su historial
     * @param  array<int, array{salarios: list<float>, pagos: array<string, float>}>  $pagados  de RetroactivoRepository::pagados()
     * @param  array<int, list<float>>|null  $guardados  de RetroactivoRepository::salarios(), si ya está guardado
     */
    private function __construct(
        private Mes $mes,
        private array $variables,
        private array $nombres,
        private array $valores,
        private array $salarios,
        private array $cargos,
        private array $deHoy,
        private array $pagados,
        private ?array $guardados,
    ) {
    }

    /** @throws InvalidLiquidacion si falta alguna variable en Parámetros de nómina */
    public static function leer(Connection $db, int $preliquidacion, Mes $mes, ?int $guardado): self
    {
        $retroactivos = new RetroactivoRepository($db);

        return new self(
            $mes,
            Retroactivo::variables((new ParametrosNominaRepository($db))->actuales()),
            $db->table('ccpethumvariables')->pluck('nombre', 'codigo')->all(),
            (new VariablesGeneralesRepository($db))->deVigencia($mes->anio)->valores,
            $db->table('planaccargos as c')->select('c.codcargo')->selectRaw(NivelSalarialRepository::valorSql($mes->anio, 'c.clasificacion').' AS salario')->pluck('salario', 'codcargo')->map(static fn (mixed $salario): float => (float) $salario)->all(),
            (new CargoRepository($db))->todos(),
            $db->table('hum_contratos')->pluck('cargo_id', 'id')->map(static fn (mixed $cargo): int => (int) $cargo)->all(),
            $retroactivos->pagados($preliquidacion, $guardado),
            $guardado === null ? null : $retroactivos->salarios($guardado),
        );
    }

    /**
     * El sueldo y los auxilios van con su variable de retroactivo. Los días de vacaciones no pagan
     * aquí, pero sí cotizan la diferencia.
     *
     * @param  list<array<string, mixed>>  $renglones  los de una persona
     * @param  callable(int): int  $periodo  los días del periodo de pago de un contrato
     * @return list<array<string, mixed>>  con salario_anterior y cotiza_diferencia
     */
    public function renglones(array $renglones, callable $periodo): array
    {
        $resultado = [];
        foreach ($this->porContrato($renglones) as $contrato => $suyos) {
            if ($this->guardados !== null && ! isset($this->guardados[$contrato])) {
                continue;
            }
            $nuevos = array_map(fn (array $renglon): float => $this->nuevo($contrato, $renglon), $suyos);
            $varios = count(array_unique($nuevos)) > 1;
            $mayor = max([0.0, ...array_map(static fn (array $renglon): float => ! isset($renglon['novedad']) && $renglon['tipo'] === self::SUELDO ? $renglon['salario'] : 0.0, $suyos)]);
            $yaPagado = $this->pagados[$contrato]['pagos'] ?? [];
            foreach ($suyos as $indice => $renglon) {
                $nuevo = $nuevos[$indice];
                $anterior = max($renglon['salario'], $this->alcanzado($contrato, $nuevo, $varios));
                if (! isset($renglon['novedad']) && $renglon['cargo_id'] === null && $mayor >= $nuevo) {
                    // Los guardados antes no dicen el cargo. Ya se pagaron días con el salario actual: el otro es de otro cargo.
                    $anterior = max($anterior, $mayor);
                }
                $resultado[] = $this->diferencia($renglon, new Retroactivo($anterior, $nuevo, $periodo($contrato)), $anterior, $nuevo, $yaPagado);
            }
        }

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $renglon
     * @param  array<string, float>  $yaPagado  por variable; se le quita lo que se use, para que dos renglones no resten lo mismo
     * @return array<string, mixed>
     */
    private function diferencia(array $renglon, Retroactivo $retroactivo, float $anterior, float $nuevo, array &$yaPagado): array
    {
        $novedad = $renglon['novedad'] ?? 0;
        $variable = $this->variables[$renglon['tipo']];
        if ($novedad === PagosPreliquidacion::VACACIONES) {
            $total = 0.0;
        } elseif ($novedad === PagosPreliquidacion::INCAPACIDAD) {
            $total = $retroactivo->incapacidad($renglon['total'], $renglon['salario']);
        } elseif ($renglon['tipo'] === self::SUELDO) {
            $total = $retroactivo->sueldo($renglon['dias']);
        } else {
            $falta = $retroactivo->auxilio($renglon['tipo'], $this->valores, $renglon['dias'], $renglon['total']);
            $usado = min($falta, $yaPagado[$variable] ?? 0.0);
            $yaPagado[$variable] = ($yaPagado[$variable] ?? 0.0) - $usado;
            $total = $falta - $usado > 1 ? $falta - $usado : 0.0;
        }

        return [
            ...$renglon,
            ...($novedad === 0 ? ['tipo' => $variable, 'nombre' => $this->nombres[$variable] ?? $renglon['nombre']] : []),
            'total' => $total,
            'salario' => $nuevo,
            'salario_anterior' => $anterior,
            'cotiza_diferencia' => $novedad === PagosPreliquidacion::VACACIONES && $retroactivo->subio() > 0,
        ];
    }

    /**
     * El salario de hoy del cargo de esos días. Los renglones guardados antes no dicen el cargo: es
     * el del final del mes, o el del día en que empezó la novedad.
     *
     * @param  array<string, mixed>  $renglon
     */
    private function nuevo(int $contrato, array $renglon): float
    {
        $dia = isset($renglon['desde']) ? max($renglon['desde'], sprintf('%04d-%02d-01', $this->mes->anio, $this->mes->mes)) : $this->mes->ultimoDia()->format('Y-m-d');
        $cargo = $renglon['cargo_id'] ?? ($this->cargos[$contrato] ?? null)?->pagado($dia) ?? $this->deHoy[$contrato] ?? 0;
        $salario = $this->salarios[$cargo] ?? 0.0;
        if ($this->guardados === null) {
            return $salario;
        }
        // El que se guardó para ese cargo es el más cercano.
        $guardados = $this->guardados[$contrato];
        usort($guardados, static fn (float $a, float $b): int => abs($a - $salario) <=> abs($b - $salario));

        return $guardados[0];
    }

    /**
     * El salario al que llegaron los retroactivos anteriores. Con dos cargos en el mes cuenta el que
     * no pasa del nuevo: el otro es del cargo de mayor salario.
     */
    private function alcanzado(int $contrato, float $nuevo, bool $varios): float
    {
        $salarios = $this->pagados[$contrato]['salarios'] ?? [];

        return max([0.0, ...($varios ? array_filter($salarios, static fn (float $salario): bool => $salario <= $nuevo) : $salarios)]);
    }

    /**
     * @param  list<array<string, mixed>>  $renglones
     * @return array<int, list<array<string, mixed>>>
     */
    private function porContrato(array $renglones): array
    {
        $contratos = [];
        foreach ($renglones as $renglon) {
            $contratos[$renglon['contrato_id']][] = $renglon;
        }

        return $contratos;
    }
}
