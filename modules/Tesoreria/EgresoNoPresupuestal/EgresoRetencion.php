<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

/**
 * Una retención que se practica al pagar (`tesopagotercerosvigant_retenciones`).
 */
final readonly class EgresoRetencion
{
    /**
     * @param  string  $id  `tesoretenciones.id`, que es lo que se guarda
     */
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public float $value,
    ) {
    }

    public function label(): string
    {
        return "{$this->code} - {$this->name}";
    }
}
