<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;

/**
 * Los cargos que ha tenido un contrato, con sus fechas. El último es el que tiene ahora, y es
 * el mismo que está en hum_contratos y en su última renovación, de donde lo lee la nómina.
 */
final readonly class CargoRepository
{
    public const string TABLA = 'hum_contratos_cargos';

    public function __construct(private Connection $db)
    {
    }

    /** Si la base ya tiene la tabla. La crea una migración que corre al abrir la página de ingreso. */
    public function actualizada(): bool
    {
        return $this->db->getSchemaBuilder()->hasTable(self::TABLA);
    }

    /** El cargo con el que empieza un contrato nuevo. */
    public function iniciar(int $contrato, int $cargo, string $ingreso): void
    {
        $this->db->table(self::TABLA)->insert(['contrato_id' => $contrato, 'cargo_id' => $cargo, 'motivo' => MotivoCargo::Ingreso->value, 'desde' => $ingreso]);
    }

    /**
     * Sigue la fecha de ingreso, cuando se corrige.
     *
     * @throws InvalidContrato si ya no es anterior al cambio de cargo que vino después
     */
    public function moverIngreso(int $contrato, string $ingreso): void
    {
        $cargos = $this->delContrato($contrato);
        if (isset($cargos[1]) && (string) $cargos[1]->desde <= $ingreso) {
            throw new InvalidContrato('La fecha de ingreso debe ser anterior al cambio de cargo del '.self::corta((string) $cargos[1]->desde).'.', 'fecha_ingreso');
        }
        $this->db->table(self::TABLA)->where('contrato_id', $contrato)->where('motivo', MotivoCargo::Ingreso->value)->update(['desde' => $ingreso]);
    }

    /** @return Collection<int, object>  del primero al último, con `cargo` (su nombre) */
    public function delContrato(int $contrato): Collection
    {
        return $this->db->table(self::TABLA.' AS h')->leftJoin('planaccargos AS c', 'c.codcargo', '=', 'h.cargo_id')->where('h.contrato_id', $contrato)->orderBy('h.id')->get(['h.*', 'c.nombrecargo AS cargo']);
    }

    /** @return array<int, CargosContrato>  los de cada contrato; vacío si la base todavía no tiene el historial */
    public function todos(): array
    {
        return ! $this->actualizada() ? [] : $this->db->table(self::TABLA)->orderBy('id')->get()->groupBy(static fn (object $fila): int => (int) $fila->contrato_id)
            ->map(static fn (Collection $filas): CargosContrato => new CargosContrato(array_values($filas->all())))->all();
    }

    /** El que tiene ahora. */
    public function actual(int $contrato): ?object
    {
        return $this->delContrato($contrato)->last();
    }

    /** El suyo, al que vuelve cuando termina un encargo; null si ahora no está encargado. */
    public function titular(int $contrato): ?object
    {
        $cargos = $this->delContrato($contrato);

        return $cargos->last()?->motivo === MotivoCargo::Encargo->value ? $cargos->last(static fn (object $cargo): bool => $cargo->motivo !== MotivoCargo::Encargo->value) : null;
    }

    /**
     * Cierra el que tiene un día antes y agrega el nuevo.
     *
     * @param  array{acto_numero: string, acto_fecha: string|null, novedad_id: int, linea_nomina: int, creado: string, paga_diferencia?: string}  $registro
     */
    public function cambiar(int $contrato, int $cargo, MotivoCargo $motivo, string $desde, array $registro): void
    {
        $this->db->table(self::TABLA)->where('contrato_id', $contrato)->whereNull('hasta')->update(['hasta' => (new DateTimeImmutable($desde))->modify('-1 day')->format('Y-m-d')]);
        $this->db->table(self::TABLA)->insert(['contrato_id' => $contrato, 'cargo_id' => $cargo, 'motivo' => $motivo->value, 'desde' => $desde, ...$registro]);
    }

    /** Quita el último y reabre el anterior, que se devuelve. El de ingreso no se quita. */
    public function quitarUltimo(int $contrato): object
    {
        $cargos = $this->delContrato($contrato);
        if (count($cargos) < 2) {
            throw new InvalidContrato('El contrato no tiene cambios de cargo.');
        }
        $anterior = $cargos[count($cargos) - 2];
        $this->db->table(self::TABLA)->where('id', $cargos->last()->id)->delete();
        $this->db->table(self::TABLA)->where('id', $anterior->id)->update(['hasta' => null]);

        return $anterior;
    }

    private static function corta(string $fecha): string
    {
        return (new DateTimeImmutable($fecha))->format('d/m/Y');
    }
}
