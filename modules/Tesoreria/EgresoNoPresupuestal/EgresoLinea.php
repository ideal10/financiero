<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

/**
 * Lo que se paga (`tesopagotercerosvigant_det`): una retención practicada o un
 * ingreso recaudado para un tercero, con la cuenta que se descarga.
 */
final readonly class EgresoLinea
{
    public const string WITHHOLDING = 'R';

    public const string INCOME = 'I';

    /**
     * @param  string  $kind  WITHHOLDING o INCOME
     * @param  string  $code  el código de la retención o del ingreso
     */
    public function __construct(
        public string $kind,
        public string $code,
        public string $name,
        public string $costCenter,
        public float $value,
    ) {
    }

    /**
     * Como sale en el detalle del comprobante: "R - 01 - RETENCION TURISMO".
     */
    public function label(): string
    {
        return "{$this->kind} - {$this->code} - {$this->name}";
    }
}
