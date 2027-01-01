<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * De qué se lleva un kardex: un artículo en una bodega y un flujo.
 */
final readonly class Clave
{
    /**
     * @param  string  $nombre  "CUADERNO en 01 - GENERAL", para los mensajes
     */
    public function __construct(public int $articulo, public int $bodega, public string $flujo, public Metodo $metodo, public string $nombre)
    {
    }

    public function id(): string
    {
        return "{$this->articulo}|{$this->bodega}|{$this->flujo}";
    }
}
