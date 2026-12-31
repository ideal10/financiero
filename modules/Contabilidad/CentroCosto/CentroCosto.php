<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CentroCosto;

use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\EstadoParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Un centro de costo (`centrocosto`).
 */
final readonly class CentroCosto
{
    public const int LARGO_NOMBRE = 100;

    /**
     * @param  bool  $propio  de la entidad (`entidad = 'S'`); si no, de otra que se consolida
     * @param  string  $cuentaPatrimonio  la contrapartida de los traslados entre centros; puede faltar
     */
    private function __construct(public string $nombre, public bool $propio, public string $cuentaPatrimonio, public bool $activo)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, tipo (S o N) y cuenta
     *
     * @throws InvalidParametro
     */
    public static function fromInput(array $entrada): self
    {
        $campos = new EntradaParametro($entrada);
        $nombre = $campos->nombre(self::LARGO_NOMBRE);
        if (! in_array($campos->texto('tipo'), ['S', 'N'], true)) {
            throw new InvalidParametro('Escoja de quién es.', 'tipo');
        }

        return new self($nombre, $campos->texto('tipo') === 'S', $campos->texto('cuenta'), true);
    }

    public static function fromRow(object $fila): self
    {
        return new self(trim((string) $fila->nombre), EstadoParametro::isActivo($fila->entidad), trim((string) $fila->cuenta_patrimonio), EstadoParametro::isActivo($fila->estado));
    }

    /**
     * El código de uno nuevo, siempre con dos cifras: así está en los comprobantes.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidParametro
     */
    public static function codigo(array $entrada): string
    {
        $codigo = (new EntradaParametro($entrada))->texto('codigo');
        if (preg_match('/^\d{1,2}$/', $codigo) !== 1 || (int) $codigo === 0) {
            throw new InvalidParametro('El código va del 01 al 99.', 'codigo');
        }

        return str_pad($codigo, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Para la auditoría.
     *
     * @return array<string, string>
     */
    public function datos(): array
    {
        return ['Nombre' => $this->nombre, 'Tipo' => $this->propio ? 'Entidad' : 'Externo', 'Cuenta de patrimonio' => $this->cuentaPatrimonio];
    }
}
