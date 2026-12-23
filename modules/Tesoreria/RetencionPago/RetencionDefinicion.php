<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * La parametrización de una retención con la que se contabiliza: el
 * encabezado (`tesoretenciones`) y sus líneas. La lee RetencionDefiniciones.
 */
final readonly class RetencionDefinicion
{
    /**
     * @param  string  $thirdParties  '1' de terceros, '0' propia, '' sin definir (retenciones viejas)
     * @param  list<RetencionDefinicionLinea>  $lines
     */
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public string $type,
        public string $status,
        public string $thirdParties,
        public float $value,
        public array $lines,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function isForThirdParties(): bool
    {
        return $this->thirdParties === '1';
    }

    public function isOwn(): bool
    {
        return $this->thirdParties === '0';
    }

    public function label(): string
    {
        return $this->code.' - '.$this->name;
    }

    /**
     * Si la línea reconoce además el ingreso (concepto de causación): una de
     * terceros solo cuando es compuesta, como en la orden de pago.
     */
    public function recognizesIncome(RetencionDefinicionLinea $line): bool
    {
        return $line->causationConcept !== '' && (! $this->isForThirdParties() || $this->type === 'C');
    }

    /**
     * @return list<float>
     */
    public function percentages(): array
    {
        return array_map(static fn (RetencionDefinicionLinea $line): float => $line->percentage, $this->lines);
    }
}
