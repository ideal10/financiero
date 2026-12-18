<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * An income line of a budget agreement's addition (`ccpet_adiciones`, an
 * account starting with 1) that a surplus collects.
 */
final readonly class AdicionIngreso
{
    public function __construct(
        public int $id,
        public string $account,
        public string $source,
        public string $expenseValidity,
        public string $paymentMethod,
        public string $budgetSection,
        public string $classifier,
        public float $value,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_adicion, cuenta, fuente, codigo_vigenciag, medio_pago, seccion_presupuestal, clasificador, valor
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_adicion'],
            (string) $row['cuenta'],
            (string) $row['fuente'],
            (string) $row['codigo_vigenciag'],
            (string) $row['medio_pago'],
            (string) $row['seccion_presupuestal'],
            (string) $row['clasificador'],
            (float) $row['valor'],
        );
    }

    /**
     * @return array{id: int, account: string, source: string, expense_validity: string, payment_method: string, budget_section: string, classifier: string, value: float}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'account' => $this->account,
            'source' => $this->source,
            'expense_validity' => $this->expenseValidity,
            'payment_method' => $this->paymentMethod,
            'budget_section' => $this->budgetSection,
            'classifier' => $this->classifier,
            'value' => $this->value,
        ];
    }
}
