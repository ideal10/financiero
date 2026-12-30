<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;

/** `hum_contratos_seguridad`: las entidades de una persona y lo que se le descuenta. La nómina lee el último renglón. */
final readonly class SeguridadSocial
{
    /** campo => nombre; el tercero va en tercero_<campo> y la fecha en fecha_<campo> */
    public const array ENTIDADES = ['eps' => 'EPS', 'arl' => 'ARL', 'afp' => 'Fondo de pensiones', 'fondo' => 'Fondo de cesantías'];

    public const array CESANTIAS = ['A' => 'Anual', 'M' => 'Mensual'];

    /** @param  array<string, string|int|float>  $columnas  las de la tabla, sin id, contrato ni fecha */
    private function __construct(public array $columnas)
    {
    }

    /**
     * Las entidades no son obligatorias, como antes: un pensionado o un aprendiz no las tiene todas.
     * La fecha de afiliación que falte es la de ingreso.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidContrato
     */
    public static function fromInput(array $entrada, string $ingreso): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';
        $columnas = [];
        foreach (self::ENTIDADES as $campo => $nombre) {
            $columnas['tercero_'.$campo] = $texto($campo);
        }
        foreach (self::ENTIDADES as $campo => $nombre) {
            $fecha = $texto('fecha_'.$campo) ?: ($columnas['tercero_'.$campo] === '' ? '' : $ingreso);
            $leida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
            if ($fecha !== '' && ($leida === false || $leida->format('Y-m-d') !== $fecha)) {
                throw new InvalidContrato("La fecha de afiliación a $nombre no es válida.", 'fecha_'.$campo);
            }
            $columnas['fecha_'.$campo] = $fecha === '' ? ContratoRepository::SIN_FECHA : $fecha.' 00:00:00';
        }
        if (! isset(self::CESANTIAS[$texto('cesantias')])) {
            throw new InvalidContrato('Escoja cómo se pagan las cesantías.', 'cesantias');
        }
        if (! ctype_digit($texto('riesgo'))) {
            throw new InvalidContrato('Escoja el nivel de riesgo.', 'riesgo');
        }
        foreach (['salud' => 'salud', 'pension' => 'pensión'] as $campo => $nombre) {
            if (! is_numeric($texto($campo)) || (float) $texto($campo) < 0 || (float) $texto($campo) > 100) {
                throw new InvalidContrato("El porcentaje de $nombre va de 0 a 100.", $campo);
            }
        }

        return new self($columnas + ['cesantias' => $texto('cesantias'), 'riesgo_id' => (int) $texto('riesgo'), 'salud' => (float) $texto('salud'), 'pension' => (float) $texto('pension')]);
    }
}
