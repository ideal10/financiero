<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ClasificadorCpc;

/**
 * Los dos catálogos del CPC. El valor es el de la dirección de su pantalla.
 */
enum CatalogoCpc: string
{
    case BienesTransportables = 'bienes-transportables';
    case Servicios = 'servicios';

    public function label(): string
    {
        return match ($this) {
            self::BienesTransportables => 'Bienes transportables',
            self::Servicios => 'Servicios',
        };
    }

    public function table(): string
    {
        return match ($this) {
            self::BienesTransportables => 'ccpetbienestransportables',
            self::Servicios => 'ccpetservicios',
        };
    }

    /**
     * Si trae la unidad y el Sistema Armonizado, que los servicios no tienen.
     */
    public function hasGoodsData(): bool
    {
        return $this === self::BienesTransportables;
    }
}
