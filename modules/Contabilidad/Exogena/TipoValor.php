<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena;

/**
 * Which amount of an account's movement the report takes. Its value is what
 * `contexogenaconce_det.tipo` and `contexogenaparametros_det.tipo` store.
 */
enum TipoValor: int
{
    case Debito = 1;
    case Credito = 2;
    case Saldo = 3;
    case DebitoCredito = 4;
    case CreditoDebito = 5;

    public function label(): string
    {
        return match ($this) {
            self::Debito => 'Débito',
            self::Credito => 'Crédito',
            self::Saldo => 'Saldo',
            self::DebitoCredito => 'Débito - Crédito',
            self::CreditoDebito => 'Crédito - Débito',
        };
    }

    /**
     * The two differences are absolute, as the legacy report left them, so
     * they give the same amount.
     */
    public function of(float $debit, float $credit): float
    {
        return match ($this) {
            self::Debito => $debit,
            self::Credito => $credit,
            self::Saldo => $debit - $credit,
            self::DebitoCredito, self::CreditoDebito => abs($debit - $credit),
        };
    }

    /**
     * @return list<array{code: int, name: string}>
     */
    public static function options(): array
    {
        return array_map(static fn (self $type): array => ['code' => $type->value, 'name' => $type->label()], self::cases());
    }
}
