<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Catalogo;

/**
 * Lee del formulario lo que comparten las variables de pago y los parafiscales.
 */
final class EntradaNomina
{
    private const int LARGO_NOMBRE = 200;

    /**
     * @param  array<string, mixed>  $entrada
     */
    public static function texto(array $entrada, string $campo): string
    {
        return is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';
    }

    /**
     * El nombre, con un solo espacio entre palabras.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidParametroNomina
     */
    public static function nombre(array $entrada): string
    {
        $nombre = (string) preg_replace('/\s+/u', ' ', self::texto($entrada, 'nombre'));
        if ($nombre === '') {
            throw new InvalidParametroNomina('Escriba el nombre.', 'nombre');
        }
        if (mb_strlen($nombre) > self::LARGO_NOMBRE) {
            throw new InvalidParametroNomina('El nombre tiene más de '.self::LARGO_NOMBRE.' letras.', 'nombre');
        }

        return $nombre;
    }

    /**
     * Una lista que el formulario envía en JSON.
     *
     * @param  array<string, mixed>  $entrada
     * @return list<mixed>
     */
    public static function lista(array $entrada, string $campo): array
    {
        $lista = json_decode(self::texto($entrada, $campo), true);

        return is_array($lista) ? array_values($lista) : [];
    }
}
