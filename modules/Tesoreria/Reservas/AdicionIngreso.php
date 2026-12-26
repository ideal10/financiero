<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

/**
 * Un ingreso que adicionó un acto (`ccpet_adiciones` con `tipo_cuenta`
 * I), con lo que de él ya recaudaron las reservas y los superávit activos.
 */
final readonly class AdicionIngreso
{
    /** La cuenta «Cancelación reservas» del catálogo CCPET de ingresos. */
    public const string RESERVES = '1.2.10.01';

    /** Las vigencias del gasto que son de reservas: reservas, vigencias futuras - reservas y pasivos exigibles. */
    public const array VALIDITIES = ['2', '5', '7'];

    public function __construct(
        public int $id,
        public string $account,
        public string $source,
        public string $expenseValidity,
        public string $paymentMethod,
        public string $budgetSection,
        public float $value,
        public float $collected = 0.0,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_adicion, cuenta, fuente, codigo_vigenciag, medio_pago, seccion_presupuestal, valor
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
            (float) $row['valor'],
            $collected,
        );
    }

    public static function isReserve(string $account, string $expenseValidity): bool
    {
        return $account === self::RESERVES || str_starts_with($account, self::RESERVES.'.') || in_array($expenseValidity, self::VALIDITIES, true);
    }

    /**
     * Lo que falta por recaudar.
     */
    public function pending(): float
    {
        return max(0.0, round($this->value - $this->collected, 2));
    }

    /**
     * @return array{id: int, account: string, source: string, expense_validity: string, payment_method: string, budget_section: string, value: float, collected: float, pending: float, is_reserve: bool}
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
            'value' => $this->value,
            'collected' => $this->collected,
            'pending' => $this->pending(),
            'is_reserve' => self::isReserve($this->account, $this->expenseValidity),
        ];
    }
}
