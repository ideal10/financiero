<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Los catálogos del inventario, con lo que se audita de cada uno.
 */
enum Catalogo: string
{
    case Bodegas = 'inventario_bodegas';
    case Grupos = 'inventario_grupos';
    case Articulos = 'inventario_articulos';

    public function label(): string
    {
        return match ($this) {
            self::Bodegas => 'Bodegas del inventario',
            self::Grupos => 'Grupos del inventario',
            self::Articulos => 'Artículos del inventario',
        };
    }

    /**
     * @return array<string, string> columna => nombre
     */
    public function campos(): array
    {
        return match ($this) {
            self::Bodegas => ['codigo' => 'Código', 'nombre' => 'Nombre', 'activo' => 'Activo'],
            self::Grupos => ['codigo' => 'Código', 'nombre' => 'Nombre', 'metodo' => 'Método de valoración', 'concepto' => 'Concepto contable', 'activo' => 'Activo'],
            self::Articulos => ['codigo' => 'Código', 'nombre' => 'Nombre', 'unspsc' => 'UNSPSC', 'unidad' => 'Unidad', 'clase' => 'Clase', 'activo' => 'Activo'],
        };
    }
}
