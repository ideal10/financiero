<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * La liquidación que cobra un recaudo de bienes y servicios: de ella salen el
 * tercero, el concepto que se propone, los ingresos, sus retenciones y los
 * valores (ver IngresoCatalog::settlement()).
 */
final readonly class LiquidacionPorRecaudar
{
    /**
     * @param  string  $status  S activa, N anulada; "recaudada" se sabe por $collection
     * @param  int|null  $collection  el recaudo activo que ya la cobró
     * @param  float  $value  `valortotal`: lo que suman las líneas sin IVA
     * @param  list<IngresoLine>  $lines
     * @param  list<RetencionIngreso>  $withholdings  las de la liquidación (tipo L)
     * @param  float  $vatWithheld  lo que retuvo sobre el IVA
     * @param  float  $generalWithheld  lo que retuvo sobre el valor
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $status,
        public ?int $collection,
        public float $value,
        public array $lines,
        public array $withholdings,
        public float $vatWithheld,
        public float $generalWithheld,
    ) {
    }

    /**
     * El IVA de todas sus líneas, lo cobre o no el recaudo (ver IngresoCatalog::vat()).
     */
    public function vatTotal(): float
    {
        return round(array_sum(array_map(static fn (IngresoLine $line): float => $line->vat, $this->lines)), 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'lines' => array_map(static fn (IngresoLine $line): array => $line->toArray(), $this->lines),
            'withholdings' => array_map(static fn (RetencionIngreso $withholding): array => $withholding->toArray(), $this->withholdings),
        ];
    }
}
