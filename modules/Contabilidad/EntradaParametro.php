<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

/**
 * Lee lo que envían los formularios de Parametrización > Contabilidad.
 */
final readonly class EntradaParametro
{
    /**
     * @param  array<array-key, mixed>  $campos
     */
    public function __construct(private array $campos)
    {
    }

    /** Vacío si no viene. */
    public function texto(string $campo): string
    {
        return is_scalar($this->campos[$campo] ?? null) ? trim((string) $this->campos[$campo]) : '';
    }

    /**
     * El campo `nombre`, sin espacios de más.
     *
     * @throws InvalidParametro si falta o no cabe
     */
    public function nombre(int $largo): string
    {
        $nombre = (string) preg_replace('/\s+/u', ' ', $this->texto('nombre'));
        if ($nombre === '') {
            throw new InvalidParametro('Escriba el nombre.', 'nombre');
        }
        if (mb_strlen($nombre) > $largo) {
            throw new InvalidParametro("El nombre tiene más de {$largo} letras.", 'nombre');
        }

        return $nombre;
    }

    /**
     * Los textos de un campo que trae varios, sin vacíos ni repetidos y en su orden.
     *
     * @return list<string>
     *
     * @throws InvalidParametro si no es una lista: guardarla vacía borraría lo que hay
     */
    public function textos(string $campo): array
    {
        $valores = $this->campos[$campo] ?? null;
        if (! is_array($valores)) {
            throw new InvalidParametro('No llegaron todos los datos. Vuelva a intentarlo.', $campo);
        }
        $textos = array_map(static fn (mixed $valor): string => is_scalar($valor) ? trim((string) $valor) : '', $valores);

        return array_values(array_unique(array_filter($textos, static fn (string $texto): bool => $texto !== '')));
    }

    /**
     * Las filas de un campo que va en JSON.
     *
     * @return list<self>
     *
     * @throws InvalidParametro si no es una lista: guardarla vacía borraría lo que hay
     */
    public function filas(string $campo): array
    {
        $filas = json_decode($this->texto($campo), true);
        if (! is_array($filas)) {
            throw new InvalidParametro('No llegaron las filas. Vuelva a intentarlo.', $campo);
        }

        return array_map(static fn (mixed $fila): self => new self(is_array($fila) ? $fila : []), array_values($filas));
    }
}
