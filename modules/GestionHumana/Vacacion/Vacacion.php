<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Vacacion;

use DateTimeImmutable;

/** Unas vacaciones registradas en Gestión Humana > Procesos > Nómina > Vacaciones. */
final readonly class Vacacion
{
    /** Solo se pueden acumular dos años (Decreto 1045 de 1978, art. 13). */
    public const int MAXIMO_PERIODOS = 2;

    /**
     * @param  int  $periodos  los años de servicio que se pagan; 0 si son los días que faltaban de unas interrumpidas
     */
    private function __construct(public DateTimeImmutable $desde, public DateTimeImmutable $hasta, public Modalidad $modalidad, public int $periodos)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  fecha_inicial, fecha_final, modalidad y periodos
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
        if (preg_match('/^[0-'.self::MAXIMO_PERIODOS.']$/D', $texto('periodos')) !== 1) {
            throw new InvalidVacacion('Escoja cuántos periodos se pagan.');
        }
        if ($modalidad === Modalidad::Compensadas && $texto('periodos') === '0') {
            throw new InvalidVacacion('Las compensadas en dinero son de un periodo completo. Los días que faltaban son solo de unas disfrutadas.');
        }

        return new self($desde, $hasta, $modalidad, (int) $texto('periodos'));
    }

    /** @param  object  $fila  de `hum_vacaciones` */
    public static function fromRow(object $fila): self
    {
        return new self(new DateTimeImmutable((string) $fila->fecha_ini), new DateTimeImmutable((string) $fila->fecha_fin), Modalidad::from((string) $fila->modalidad), (int) $fila->periodos);
    }

    /** Los que se pagan: del primero al último, con los domingos y festivos. */
    public function diasCalendario(): int
    {
        return (int) $this->desde->diff($this->hasta)->days + 1;
    }
}
