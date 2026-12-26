<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

/**
 * Una retención de la obligación con su base y su valor. Se calcula sobre la
 * base (o sobre el IVA, si la retención es del IVA) y se redondea al peso, o al
 * mil si la entidad lo tiene así; el valor o la base también se pueden escribir.
 */
final readonly class RetencionAplicada
{
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public float $percentage,
        public float $base,
        public float $value,
        public bool $isBaseWritten,
        public bool $isValueWritten,
    ) {
    }

    /**
     * @param  array{id: string, code: string, name: string, percentage: float, on_vat: bool, ...}  $withholding
     * @param  float|null  $writtenBase  la que se escribió; null usa la de la obligación
     * @param  float|null  $writtenValue  el que se escribió; null lo calcula
     */
    public static function of(array $withholding, float $base, float $vat, bool $roundsToThousands, ?float $writtenBase = null, ?float $writtenValue = null): self
    {
        $ownBase = round($withholding['on_vat'] ? $vat : $base, 2);
        $usedBase = $writtenBase ?? $ownBase;
        $value = round($usedBase * $withholding['percentage'] / 100);

        return new self(
            $withholding['id'],
            $withholding['code'],
            $withholding['name'],
            $withholding['percentage'],
            $usedBase,
            $writtenValue ?? ($roundsToThousands ? round($value, -3) : $value),
            abs($usedBase - $ownBase) > 0.004,
            $writtenValue !== null,
        );
    }

    /** Como sale en el comprobante. */
    public function label(): string
    {
        return $this->code.' - '.$this->name;
    }

    /**
     * @return array{id: string, code: string, name: string, percentage: float, base: float, value: float, written_base: bool, written_value: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'percentage' => $this->percentage,
            'base' => $this->base,
            'value' => $this->value,
            'written_base' => $this->isBaseWritten,
            'written_value' => $this->isValueWritten,
        ];
    }
}
