<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Las listas que usa el kardex.
 */
enum Catalogo: string
{
    case Bodegas = 'bodegas';
    case Articulos = 'articulos';
    case Unidades = 'unidades';
    case Categorias = 'categorias';
    case Tipos = 'tipos';

    public function table(): string
    {
        return "kardex_{$this->value}";
    }

    /**
     * "la bodega", para los mensajes.
     */
    public function uno(): string
    {
        return match ($this) {
            self::Bodegas => 'la bodega',
            self::Articulos => 'el artículo',
            self::Unidades => 'la unidad de medida',
            self::Categorias => 'la categoría',
            self::Tipos => 'el tipo de documento',
        };
    }

    public function auditFunction(): string
    {
        return 'Kardex de prueba - '.match ($this) {
            self::Bodegas => 'Bodegas',
            self::Articulos => 'Artículos',
            self::Unidades => 'Unidades de medida',
            self::Categorias => 'Categorías',
            self::Tipos => 'Tipos de documento',
        };
    }

    public function hasCodigo(): bool
    {
        return in_array($this, [self::Bodegas, self::Articulos, self::Tipos], true);
    }
}
