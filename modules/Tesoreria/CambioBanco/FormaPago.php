<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * How a disbursement can be paid after a bank change (`tesoegresos.pago`).
 * The reference (`tesoegresos.cheque`) is the cheque number or the transfer
 * number. Disbursements paid in cash ('caja') can be moved to either.
 */
enum FormaPago: string
{
    case Cheque = 'cheque';
    case Transfer = 'transferencia';

    public function label(): string
    {
        return match ($this) {
            self::Cheque => 'Cheque',
            self::Transfer => 'Transferencia',
        };
    }

    /**
     * The label of a stored method, including the ones this screen does not
     * offer (disbursements paid in cash are stored as 'caja').
     */
    public static function labelOf(string $method): string
    {
        return self::tryFrom($method)?->label() ?? ucfirst($method);
    }

    public function referenceLabel(): string
    {
        return match ($this) {
            self::Cheque => 'No. cheque',
            self::Transfer => 'No. transferencia',
        };
    }

    /**
     * Cheques are drawn only on current accounts; transfers leave any
     * active account.
     */
    public function accepts(CuentaBancaria $account): bool
    {
        return $this === self::Transfer || $account->type === CuentaBancaria::CURRENT;
    }
}
