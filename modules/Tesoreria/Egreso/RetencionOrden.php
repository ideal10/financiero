<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * A withholding the payment order applied (`tesoordenpago_retenciones`,
 * any state, as generaRetenciones() read them) with what the disbursement
 * needs of its definition (`tesoretenciones`): whether it is VAT, the
 * percentage of each of its lines (`tesoretenciones_det`, highest first)
 * and its budget lines.
 */
final readonly class RetencionOrden
{
    /**
     * @param  list<float>  $splits  the percentage of each withholding line, highest first
     * @param  list<array{account: string, percentage: float, source: string, section: string, classifier_account: string}>  $budgetLines  each line joined to its own budget line, with a budget account
     */
    public function __construct(
        public string $code,
        public string $name,
        public float $percentage,
        public float $value,
        public string $status,
        public bool $isVat,
        public bool $isForThirdParties,
        public array $splits,
        public array $budgetLines,
    ) {
    }

    /**
     * @return array{code: string, name: string, percentage: float, value: float}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'percentage' => $this->percentage, 'value' => $this->value];
    }
}
