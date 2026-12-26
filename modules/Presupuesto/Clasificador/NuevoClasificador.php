<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Clasificador;

/**
 * Lo que se escribe en Crear o al editar en Ver: el nombre y los rubros
 * elegidos, por su código completo.
 */
final readonly class NuevoClasificador
{
    /** Lo que cabe en el nombre en las dos tablas (varchar 100). */
    public const int LARGO_NOMBRE = 100;

    /**
     * @param  list<string>  $rubros
     * @param  string  $vigencia  la de la ejecución que estaba en la pantalla
     */
    public function __construct(public string $nombre, public array $rubros, public string $vigencia = '')
    {
    }

    /**
     * Lee nombre, vigencia y rubros (una lista en JSON).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidClasificador
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (string $campo): string => is_scalar($input[$campo] ?? null) ? trim((string) $input[$campo]) : '';
        $nombre = preg_replace('/\s+/u', ' ', $texto('nombre')) ?? '';
        if ($nombre === '') {
            throw new InvalidClasificador('Escriba el nombre del clasificador.');
        }
        if (mb_strlen($nombre) > self::LARGO_NOMBRE) {
            throw new InvalidClasificador('El nombre no puede tener más de '.self::LARGO_NOMBRE.' caracteres.');
        }
        $rubros = json_decode($texto('rubros'), true);
        $rubros = array_values(array_unique(array_filter(
            array_map(static fn (mixed $rubro): string => is_string($rubro) ? trim($rubro) : '', is_array($rubros) ? $rubros : []),
            static fn (string $rubro): bool => $rubro !== '',
        )));
        if ($rubros === []) {
            throw new InvalidClasificador('Elija al menos un rubro.');
        }

        return new self($nombre, $rubros, $texto('vigencia'));
    }
}
