<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TipoComprobante;

use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Un tipo de comprobante (`tipo_comprobante`). El de código N se reversa con el
 * de código 2000 + N, que se crea con él.
 */
final readonly class TipoComprobante
{
    /** Desde aquí son los que reversan a otro. */
    public const int REVERSIONES = 2000;

    public const int LARGO_NOMBRE = 300;

    /** El de uno nuevo, que deja lugar a PREFIJO en el nombre de su reversión. */
    public const int LARGO_NUEVO = 290;

    public const string PREFIJO = 'Reversion ';

    /** `tipo_movimiento`: 0 en los que nunca se definió. */
    public const array MOVIMIENTOS = [0 => 'Sin definir', 1 => 'Entrada', 2 => 'Salida'];

    /**
     * @param  string  $categoria  `categoria_compro.id`; vacía si no la tiene
     */
    private function __construct(public string $nombre, public string $categoria, public int $movimiento)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, categoria y movimiento
     * @param  int  $largo  el del nombre
     *
     * @throws InvalidParametro
     */
    public static function fromInput(array $entrada, int $largo = self::LARGO_NOMBRE): self
    {
        $campos = new EntradaParametro($entrada);
        $nombre = $campos->nombre($largo);
        if ($campos->texto('categoria') === '') {
            throw new InvalidParametro('Escoja la categoría.', 'categoria');
        }
        if (! ctype_digit($campos->texto('movimiento')) || ! isset(self::MOVIMIENTOS[(int) $campos->texto('movimiento')])) {
            throw new InvalidParametro('Escoja el movimiento.', 'movimiento');
        }

        return new self($nombre, $campos->texto('categoria'), (int) $campos->texto('movimiento'));
    }

    public static function fromRow(object $fila): self
    {
        return new self(trim((string) $fila->nombre), trim((string) $fila->id_cat), (int) $fila->tipo_movimiento);
    }

    /**
     * El código de uno nuevo.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidParametro
     */
    public static function codigo(array $entrada): int
    {
        $codigo = (new EntradaParametro($entrada))->texto('codigo');
        if (preg_match('/^\d{1,4}$/', $codigo) !== 1 || (int) $codigo === 0 || (int) $codigo >= self::REVERSIONES) {
            throw new InvalidParametro('El código va del 1 al '.(self::REVERSIONES - 1).'.', 'codigo');
        }

        return (int) $codigo;
    }

    public function reversion(): self
    {
        return new self(self::PREFIJO.$this->nombre, $this->categoria, $this->movimiento);
    }

    /**
     * Para la auditoría.
     *
     * @param  string  $categoria  su nombre
     * @return array<string, string>
     */
    public function datos(string $categoria): array
    {
        return ['Nombre' => $this->nombre, 'Categoría' => trim($this->categoria.' - '.$categoria, ' -'), 'Movimiento' => self::MOVIMIENTOS[$this->movimiento] ?? (string) $this->movimiento];
    }
}
