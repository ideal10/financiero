<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

/**
 * A liquidation's header as the reversal screens show it: in Crear's list of
 * pending ones and at the top of Ver.
 */
final readonly class Liquidacion
{
    public function __construct(
        public int $number,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public string $concept,
    ) {
    }

    /**
     * @param  object{id_recaudo: mixed, fecha: mixed, tercero: mixed, nombre_tercero: mixed, valortotal: mixed, concepto: mixed}  $row
     */
    public static function fromRow(object $row): self
    {
        return new self(
            (int) $row->id_recaudo,
            (string) $row->fecha,
            (string) $row->tercero,
            (string) ($row->nombre_tercero ?? ''),
            (float) $row->valortotal,
            (string) $row->concepto,
        );
    }

    /**
     * @return array{number: int, date: string, third_party: string, third_party_name: string, value: float, concept: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'concept' => $this->concept,
        ];
    }
}
