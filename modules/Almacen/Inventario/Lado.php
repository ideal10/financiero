<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Hacia dónde mueve la existencia un documento. Cada uno tiene su opción de menú.
 */
enum Lado: string
{
    case Entrada = 'entrada';
    case Salida = 'salida';
    case Traslado = 'traslado';

    /**
     * @return list<TipoMovimiento>
     */
    public function tipos(): array
    {
        return array_values(array_filter(TipoMovimiento::cases(), fn (TipoMovimiento $tipo): bool => $tipo->lado() === $this));
    }

    /**
     * Los que alguien llena; los demás salen de su propio proceso.
     *
     * @return list<TipoMovimiento>
     */
    public function tiposManuales(): array
    {
        return array_values(array_filter($this->tipos(), static fn (TipoMovimiento $tipo): bool => $tipo->isManual()));
    }
}
