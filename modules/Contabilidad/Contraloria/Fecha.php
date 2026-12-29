<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria;

use DateTimeImmutable;

/** The dates the report filters send (Y-m-d). */
final class Fecha
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidContraloria when the field is not a real date
     */
    public static function read(array $input, string $field, string $label): string
    {
        $value = is_scalar($input[$field] ?? null) ? trim((string) $input[$field]) : '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidContraloria("Escoja la {$label}.");
        }

        return $value;
    }

    /** d/m/Y, as the legacy screens wrote their dates. */
    public static function dmy(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
