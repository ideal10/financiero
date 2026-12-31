<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Vacacion;

use DateTimeImmutable;
use Modules\GestionHumana\Novedad\DiaNomina;
use Modules\GestionHumana\Novedad\LineaNovedad;

/** Unas vacaciones registradas en Gestión Humana > Procesos > Nómina > Vacaciones. */
final readonly class Vacacion
{
    /**
     * Desde cuántos días calendario son de un año de trabajo y de dos. Quince días hábiles
     * ocupan entre 17 y unos 27; treinta, 34 o más. Menos son el resto de unas interrumpidas.
     * Dos es el máximo que se acumula (Decreto 1045 de 1978, art. 13).
     */
    public const array DIAS_POR_ANIOS = [1 => 17, 2 => 34];

    public function __construct(public DateTimeImmutable $desde, public DateTimeImmutable $hasta, public Modalidad $modalidad)
    {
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

    /**
     * Los días de sueldo que se quitan en cada mes. Valen el salario entre 30, redondeado hacia
     * arriba. Las compensadas no quitan ninguno.
     *
     * @return list<LineaNovedad>
     */
    public function lineas(float $salario): array
    {
        $dias = [];
        for ($fecha = $this->desde; $this->modalidad === Modalidad::Disfrutadas && $fecha <= $this->hasta; $fecha = $fecha->modify('+1 day')) {
            $dias[$fecha->format('Y-m')] = ($dias[$fecha->format('Y-m')] ?? 0) + DiaNomina::vale($fecha);
        }

        return array_map(static fn (string $mes, int $cuantos): LineaNovedad => new LineaNovedad((int) substr($mes, 0, 4), (int) substr($mes, 5), 100.0, $cuantos, ceil($salario / 30)), array_keys($dias), $dias);
    }

    /** Lo que se va a pagar en Preliquidación > Otros pagos, en palabras. */
    public function pago(): string
    {
        $anios = $this->anios();
        $pago = "En Preliquidación, Otros pagos, se pagan {$this->diasCalendario()} días de vacaciones, con domingos y festivos".match ($anios) {
            0 => '. Por ser tan pocos, se toman como el resto de unas interrumpidas: la prima y la recreación no se pagan otra vez.',
            1 => ', 15 días de prima de vacaciones y la bonificación de recreación, por un año de trabajo.',
            default => ', '.($anios * 15).' días de prima de vacaciones y dos bonificaciones de recreación, por dos años de trabajo.',
        };

        return $this->modalidad === Modalidad::Compensadas ? "$pago No quitan días de sueldo." : $pago;
    }
}
