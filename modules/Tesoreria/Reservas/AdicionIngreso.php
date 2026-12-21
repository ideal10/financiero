<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

/**
 * An income line of a budget agreement's addition (`ccpet_adiciones` with
 * `tipo_cuenta` I) that a reserve collection collects.
 */
final readonly class AdicionIngreso
{
    public function __construct(
        public int $id,
        public string $account,
        public string $source,
        public string $expenseValidity,
        public string $paymentMethod,
        public float $value,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_adicion, cuenta, fuente, codigo_vigenciag, medio_pago, valor
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_adicion'],
            (string) $row['cuenta'],
            (string) $row['fuente'],
            (string) $row['codigo_vigenciag'],
            (string) $row['medio_pago'],
            (float) $row['valor'],
        );
    }

    /**
     * @return array{id: int, account: string, source: string, expense_validity: string, payment_method: string, value: float}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'account' => $this->account,
            'source' => $this->source,
            'expense_validity' => $this->expenseValidity,
            'payment_method' => $this->paymentMethod,
            'value' => $this->value,
        ];
    }
}
