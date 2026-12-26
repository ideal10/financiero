<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * Un ingreso que adicionó un acto (`ccpet_adiciones`, cuenta que empieza por
 * 1), con lo que de él ya recaudaron los superávit y las reservas activos.
 */
final readonly class AdicionIngreso
{
    /** La cuenta de los recursos del balance en el catálogo CCPET de ingresos. */
    public const string BALANCE_RESOURCES = '1.2.10';

    public function __construct(
        public int $id,
        public string $account,
        public string $source,
        public string $expenseValidity,
        public string $paymentMethod,
        public string $budgetSection,
        public string $classifier,
        public float $value,
        public float $collected = 0.0,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_adicion, cuenta, fuente, codigo_vigenciag, medio_pago, seccion_presupuestal, clasificador, valor
     */
    public static function fromRow(array $row, float $collected = 0.0): self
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
            $collected,
        );
    }

    public static function isBalanceResource(string $account): bool
    {
        return $account === self::BALANCE_RESOURCES || str_starts_with($account, self::BALANCE_RESOURCES.'.');
    }

    /**
     * Lo que falta por recaudar.
     */
    public function pending(): float
    {
        return max(0.0, round($this->value - $this->collected, 2));
    }

    /**
     * @return array{id: int, account: string, source: string, expense_validity: string, payment_method: string, budget_section: string, classifier: string, value: float, collected: float, pending: float, is_balance: bool}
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
            'collected' => $this->collected,
            'pending' => $this->pending(),
            'is_balance' => self::isBalanceResource($this->account),
        ];
    }
}
