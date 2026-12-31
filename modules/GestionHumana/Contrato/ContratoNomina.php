<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lo que la nómina necesita de un contrato en una fecha: el cargo que la persona tenía ese día
 * y su salario. El de hoy no sirve si después cambió de cargo.
 */
final readonly class ContratoNomina
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * El cargo de ese día. Antes del primero registrado, el de ingreso; si la base todavía no
     * tiene el historial, el que está en el contrato.
     *
     * @param  string  $fecha  Y-m-d
     */
    public function cargo(int $contrato, string $fecha): ?int
    {
        $cargo = null;
        foreach ($this->cargos($contrato) as $fila) {
            if ($cargo === null || (string) $fila->desde <= $fecha) {
                $cargo = (int) $fila->cargo_id;
            }
        }
        if ($cargo !== null) {
            return $cargo;
        }
        $actual = $this->db->table('hum_contratos')->where('id', $contrato)->value('cargo_id');

        return $actual === null ? null : (int) $actual;
    }

    /**
     * El del nivel del cargo con el que se paga ese día, en el año de la fecha.
     *
     * @return float 0 si el contrato no existe o su cargo no tiene salario
     */
    public function salario(int $contrato, string $fecha): float
    {
        return (float) $this->db->table('planaccargos as c')->where('c.codcargo', (new CargosContrato($this->cargos($contrato)))->pagado($fecha) ?? $this->cargo($contrato, $fecha))
            ->selectRaw(NivelSalarialRepository::valorSql((int) substr($fecha, 0, 4), 'c.clasificacion').' AS salario')->value('salario');
    }

    /** @return string|null  el primer día con otro cargo, después de una fecha y hasta la otra */
    public function cambioDeCargo(int $contrato, string $desde, string $hasta): ?string
    {
        foreach ($this->cargos($contrato) as $indice => $fila) {
            if ($indice > 0 && $fila->desde > $desde && $fila->desde <= $hasta) {
                return (string) $fila->desde;
            }
        }

        return null;
    }

    /**
     * Los que se pueden escoger en una novedad: los vigentes y los que se retiraron hace menos
     * de un año, que pueden tener un último pago.
     *
     * @return list<array{code: string, name: string, documento: string, retiro: string|null}>
     */
    public function elegibles(DateTimeImmutable $hoy): array
    {
        $retiros = (new RetiroRepository($this->db))->pagables((int) $hoy->format('Y'), (int) $hoy->format('n'));

        return array_values($this->db->table('hum_contratos as c')->join('terceros as t', 't.cedulanit', '=', 'c.tercero')
            ->where(static fn ($query) => $query->where('c.estado', '<>', 'TERMINADO')->orWhereIn('c.id', array_keys($retiros)))
            ->orderByDesc('c.id')->get(['c.id', 'c.tercero', 'c.estado', ...array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS)])
            ->map(static fn (object $fila): array => [
                'code' => (string) $fila->id, 'name' => TerceroRecord::name($fila), 'documento' => (string) $fila->tercero, 'retiro' => $fila->estado === 'TERMINADO' ? $retiros[$fila->id] ?? null : null,
            ])->all());
    }

    /** @return list<object>  del primero al último */
    private function cargos(int $contrato): array
    {
        $cargos = new CargoRepository($this->db);

        return $cargos->actualizada() ? array_values($cargos->delContrato($contrato)->all()) : [];
    }
}
