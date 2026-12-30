<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;

/** La doceava parte de lo último que se pagó por las prestaciones anuales, como factor de otra. */
final readonly class Doceavas
{
    private const array NOMBRES = [
        Prestacion::PrimaServicios->value => 'la prima de servicios',
        Prestacion::PrimaVacaciones->value => 'la prima de vacaciones',
        Prestacion::BonificacionServicios->value => 'la bonificación por servicios',
        Prestacion::PrimaNavidad->value => 'la prima de Navidad',
    ];

    /**
     * @param  array<string, float>  $pagadas  lo pagado, por su nombre
     * @param  list<string>  $faltan  las que debió recibir y no están guardadas
     */
    private function __construct(private array $pagadas, private array $faltan)
    {
    }

    /**
     * @param  DateTimeImmutable  $fecha  la de la liquidación
     * @param  Mes  $hasta  el último mes que cuenta
     * @param  list<Prestacion>  $prestaciones  de las que están en NOMBRES
     */
    public static function de(ContratoPrestacion $contrato, DateTimeImmutable $fecha, Mes $hasta, array $prestaciones): self
    {
        $pagadas = [];
        $faltan = [];
        foreach ($prestaciones as $prestacion) {
            $nombre = self::NOMBRES[$prestacion->value];
            $pagadas[$nombre] = match ($prestacion) {
                Prestacion::PrimaServicios => $contrato->ultimaPrimaServicios($hasta),
                Prestacion::PrimaVacaciones => $contrato->ultimaPrimaVacaciones($hasta),
                Prestacion::PrimaNavidad => $contrato->ultimaPrimaNavidad($hasta),
                default => $contrato->ultimaBonificacion($hasta),
            };
            if ($pagadas[$nombre] <= 0 && self::corresponde($prestacion, $contrato->ingreso, $fecha, $hasta)) {
                $faltan[] = $nombre;
            }
        }

        return new self($pagadas, $faltan);
    }

    /** @return array<string, float>  por su nombre en la cuenta */
    public function factores(): array
    {
        $factores = [];
        foreach ($this->pagadas as $nombre => $valor) {
            $factores['la doceava de '.str_replace(' por servicios', '', $nombre)] = $valor / 12;
        }

        return $factores;
    }

    /** Lo que conviene revisar: una que no está guardada, o una prima de vacaciones de más de un año. */
    public function aviso(float $salario): string
    {
        return implode(' ', array_filter([
            $this->faltan === [] ? '' : 'No está guardada '.implode(' ni ', $this->faltan).'. Si la recibió, falta su doceava parte.',
            // La de un año es media remuneración: algo más que medio sueldo.
            $salario > 0 && ($this->pagadas[self::NOMBRES[Prestacion::PrimaVacaciones->value]] ?? 0.0) > $salario ? 'La prima de vacaciones guardada pasa de la de un año: revise si cuenta completa.' : '',
        ]));
    }

    /** Si por el tiempo que llevaba en esa fecha ya la debió recibir. */
    private static function corresponde(Prestacion $prestacion, DateTimeImmutable $ingreso, DateTimeImmutable $fecha, Mes $hasta): bool
    {
        $anio = (int) $fecha->format('Y');

        return match ($prestacion) {
            Prestacion::PrimaServicios => $ingreso <= new DateTimeImmutable(($fecha->format('n') >= 6 ? $anio : $anio - 1).'-06-30'),
            Prestacion::PrimaNavidad => $ingreso < new DateTimeImmutable("{$anio}-01-01") || $hasta->desde(new Mes($anio, 12)) === 0,
            default => $ingreso->modify('+1 year') <= $fecha,
        };
    }
}
