<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Costeo;

use Modules\Almacen\Inventario\Existencia;
use Modules\Almacen\Inventario\InvalidInventario;
use Modules\Almacen\Inventario\MetodoValoracion;
use mysqli;

/**
 * Calcula el costo de lo que sale, dentro de la transacción en que
 * InventarioRecorder bloqueó la existencia. El recorder escribe los movimientos
 * y la existencia; un método solo guarda lo que necesita además de eso.
 */
abstract class MetodoCosteo
{
    final public function __construct(protected readonly mysqli $connection)
    {
    }

    public static function de(MetodoValoracion $metodo, mysqli $connection): self
    {
        return match ($metodo) {
            MetodoValoracion::Promedio => new Promedio($connection),
            MetodoValoracion::Peps => new Peps($connection),
            MetodoValoracion::Especifica => new IdentificacionEspecifica($connection),
        };
    }

    /**
     * Anota lo que entró.
     *
     * @throws InvalidInventario
     */
    abstract public function recibir(Existencia $existencia, int $movimientoId, int $cantidad, int $costo, string $referencia): void;

    /**
     * Qué sale y a qué costo, sin escribirlo. El recorder ya revisó que alcanza.
     *
     * @return non-empty-list<Parte>
     *
     * @throws InvalidInventario
     */
    abstract public function salida(Existencia $existencia, int $cantidad, ?int $capaId): array;

    /**
     * Anota que un movimiento tomó esas partes.
     *
     * @param  non-empty-list<Parte>  $partes
     */
    abstract public function tomar(int $movimientoId, array $partes): void;

    /**
     * Devuelve lo que tomó una salida.
     */
    abstract public function restaurar(int $movimientoId): void;

    /**
     * Retira una entrada completa.
     *
     * @throws InvalidInventario si ya salió parte de ella
     */
    abstract public function retirar(Existencia $existencia, int $movimientoId, int $cantidad): void;

    protected static function yaUsada(Existencia $existencia): InvalidInventario
    {
        return new InvalidInventario("No se puede reversar: de esa entrada ya salió parte de {$existencia->articulo}. Reverse primero las salidas, o registre una devolución o una baja.");
    }
}
