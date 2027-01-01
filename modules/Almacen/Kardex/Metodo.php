<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Cómo se calcula el costo de lo que sale de una bodega.
 */
enum Metodo: string
{
    case Promedio = 'promedio';
    case Peps = 'peps';
    case Ueps = 'ueps';

    public function label(): string
    {
        return match ($this) {
            self::Promedio => 'Promedio ponderado',
            self::Peps => 'PEPS (primeras en entrar, primeras en salir)',
            self::Ueps => 'UEPS (últimas en entrar, primeras en salir)',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Promedio => 'Cada unidad sale al costo promedio de lo que hay.',
            self::Peps => 'Sale primero lo que entró primero, a su costo.',
            self::Ueps => 'Sale primero lo último que entró, a su costo. La NIC 2 y la NICSP 12 no la admiten.',
        };
    }

    /**
     * Si cada salida dice de cuál entrada salió. En promedio todo se mezcla.
     */
    public function usaCapas(): bool
    {
        return $this !== self::Promedio;
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(static fn (self $metodo): array => ['value' => $metodo->value, 'label' => $metodo->label(), 'description' => $metodo->descripcion()], self::cases());
    }
}
