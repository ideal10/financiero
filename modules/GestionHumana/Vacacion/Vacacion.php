<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Vacacion;

use DateTimeImmutable;

/** Unas vacaciones registradas en Gestión Humana > Procesos > Nómina > Vacaciones. */
final readonly class Vacacion
{
    /**
     * Desde cuántos días calendario son de un año de trabajo y de dos. Quince días hábiles
     * ocupan entre 17 y unos 27; treinta, 34 o más. Menos son el resto de unas interrumpidas.
     * Dos es el máximo que se acumula (Decreto 1045 de 1978, art. 13).
     */
    public const array DIAS_POR_ANIOS = [1 => 17, 2 => 34];

    private function __construct(public DateTimeImmutable $desde, public DateTimeImmutable $hasta, public Modalidad $modalidad)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  fecha_inicial, fecha_final y modalidad
     *
     * @throws InvalidVacacion
     */
    public static function fromInput(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';
        $desde = DateTimeImmutable::createFromFormat('!Y-m-d', $texto('fecha_inicial'));
        $hasta = DateTimeImmutable::createFromFormat('!Y-m-d', $texto('fecha_final'));
        if ($desde === false || $hasta === false || $desde->format('Y-m-d') !== $texto('fecha_inicial') || $hasta->format('Y-m-d') !== $texto('fecha_final')) {
            throw new InvalidVacacion('Escriba la fecha inicial y la final.');
        }
        if ($hasta < $desde) {
            throw new InvalidVacacion('La fecha final no puede ser anterior a la inicial.');
        }
        $modalidad = Modalidad::tryFrom($texto('modalidad')) ?? throw new InvalidVacacion('Escoja si las vacaciones son disfrutadas o compensadas en dinero.');

        return new self($desde, $hasta, $modalidad);
    }

    /** @param  object  $fila  de `hum_vacaciones` */
    public static function fromRow(object $fila): self
    {
        return new self(new DateTimeImmutable((string) $fila->fecha_ini), new DateTimeImmutable((string) $fila->fecha_fin), Modalidad::from((string) $fila->modalidad));
    }

    /** Los que se pagan: del primero al último, con los domingos y festivos. */
    public function diasCalendario(): int
    {
        return (int) $this->desde->diff($this->hasta)->days + 1;
    }

    /** Los años de trabajo por los que se pagan prima y recreación; 0 si son el resto de unas interrumpidas. */
    public function anios(): int
    {
        return count(array_filter(self::DIAS_POR_ANIOS, fn (int $dias): bool => $this->diasCalendario() >= $dias));
    }
}
