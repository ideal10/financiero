<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * A withholding the payment order applied (`tesoordenpago_retenciones`,
 * any state, as generaRetenciones() read them) with what the disbursement
 * needs of its definition (`tesoretenciones`): whether it is for third
 * parties and its budget lines.
 */
final readonly class RetencionOrden
{
    /**
     * @param  list<array{account: string, percentage: float, source: string, section: string, classifier_account: string}>  $budgetLines  each line joined to its own budget line, with a budget account
     */
    public function __construct(
        public string $code,
        public string $name,
        public float $percentage,
        public float $value,
        public string $status,
        public bool $isForThirdParties,
        public array $budgetLines,
        /** `tesoretenciones.id`. */
        public string $id = '',
    ) {
    }

    /**
     * @return array{id: string, code: string, name: string, percentage: float, value: float}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'code' => $this->code, 'name' => $this->name, 'percentage' => $this->percentage, 'value' => $this->value];
    }
}
