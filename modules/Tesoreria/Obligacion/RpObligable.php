<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

/**
 * Un RP con lo que hace falta para obligarlo: sus rubros con saldo y cuentas,
 * las retenciones de su destino de compra y las obligaciones anteriores.
 */
final readonly class RpObligable
{
    /**
     * @param  string  $thirdParty  a quien se cedió el contrato o, si no, el del RP
     * @param  bool  $isFiled  si tiene radicado su destino de compra, de donde salen las cuentas
     * @param  bool  $isPayroll  si es de nómina, que se obliga con su propio egreso
     * @param  list<RubroRp>  $lines
     * @param  array<array-key, float>  $withholdings  id de la retención => porcentaje
     * @param  list<array{order: int, date: string, third_party: string, third_party_name: string, value: float, available: float, is_advance: bool}>  $previous  available: lo que falta por amortizar
     */
    public function __construct(
        public int $number,
        public string $fiscalYear,
        public string $date,
        public string $description,
        public string $cdp,
        public string $contract,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public bool $isFiled,
        public bool $isPayroll,
        public array $lines,
        public array $withholdings,
        public array $previous,
    ) {
    }

    public function balance(): float
    {
        return round(array_sum(array_map(static fn (RubroRp $line): float => $line->balance, $this->lines)), 2);
    }

    public function line(int $id): ?RubroRp
    {
        foreach ($this->lines as $line) {
            if ($line->line->id === $id) {
                return $line;
            }
        }

        return null;
    }

    /**
     * Por qué no se puede obligar, o vacío si se puede.
     */
    public function refusal(): string
    {
        return match (true) {
            $this->isPayroll => "El RP {$this->number} es de nómina: se paga desde el egreso de nómina.",
            ! $this->isFiled => "El RP {$this->number} no tiene destino de compra. Radíquelo en Contabilidad › Procesos › Radicar destino de compra.",
            default => '',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'description' => $this->description,
            'cdp' => $this->cdp,
            'contract' => $this->contract,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'balance' => $this->balance(),
            'lines' => array_map(static fn (RubroRp $line): array => $line->toArray(), $this->lines),
            'withholdings' => array_map(strval(...), array_keys($this->withholdings)),
            'previous' => $this->previous,
        ];
    }
}
