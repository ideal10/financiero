<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroDestino;

use DateTimeImmutable;

/**
 * Las cuentas contables de la primera a la última, en el orden del plan de
 * cuentas: como texto, 1525 va antes de 152590.
 */
final readonly class RangoCuentas
{
    /**
     * @param  string  $fecha  desde cuándo rige (Y-m-d); vacía en la lista que no la usa
     */
    private function __construct(public string $desde, public string $hasta, public string $fecha)
    {
    }

    /**
     * @param  mixed  $linea  {desde, hasta, fecha} del formulario
     *
     * @throws InvalidDestino
     */
    public static function fromInput(mixed $linea, bool $conFecha): self
    {
        $texto = static fn (string $campo): string => is_array($linea) && is_scalar($linea[$campo] ?? null) ? trim((string) $linea[$campo]) : '';
        [$desde, $hasta, $fecha] = [$texto('desde'), $texto('hasta'), $conFecha ? $texto('fecha') : ''];

        if ($desde === '' || $hasta === '') {
            throw new InvalidDestino('Escoja la primera y la última cuenta de cada fila.', 'rangos');
        }
        if (strcmp($hasta, $desde) < 0) {
            throw new InvalidDestino("La cuenta {$hasta} va antes de la {$desde}: escoja la última después de la primera.", 'rangos');
        }
        if ($conFecha && ! self::isFecha($fecha)) {
            throw new InvalidDestino("Cuentas {$desde} a {$hasta}: escriba desde qué fecha rigen.", 'rangos');
        }

        return new self($desde, $hasta, $fecha);
    }

    public static function fromRow(object $fila, bool $conFecha): self
    {
        return new self(trim((string) $fila->cuenta_inicial), trim((string) $fila->cuenta_final), $conFecha ? (string) $fila->fecha : '');
    }

    private static function isFecha(string $texto): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

        return $fecha !== false && $fecha->format('Y-m-d') === $texto;
    }

    /** Dos filas con la misma clave son el mismo rango. */
    public function clave(): string
    {
        return "{$this->desde}|{$this->hasta}|{$this->fecha}";
    }
}
