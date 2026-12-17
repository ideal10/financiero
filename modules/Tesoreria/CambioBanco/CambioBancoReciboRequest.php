<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * The bank account a user asks to move a cash receipt or an internal income
 * receipt to, and why.
 */
final readonly class CambioBancoReciboRequest
{
    public function __construct(
        public int $receipt,
        public CuentaBancaria $account,
        public string $reason,
    ) {
    }

    /**
     * Validates the form of the view against the entity's active bank
     * accounts.
     *
     * @param  array<string, mixed>  $input  recibo, cuenta, causa
     * @param  list<CuentaBancaria>  $accounts
     *
     * @throws InvalidCambioBanco
     */
    public static function fromInput(array $input, array $accounts): self
    {
        $receipt = (int) ($input['recibo'] ?? 0);
        if ($receipt <= 0) {
            throw new InvalidCambioBanco('El recibo no es válido.');
        }

        $code = (string) ($input['cuenta'] ?? '');
        $account = null;
        foreach ($accounts as $candidate) {
            if ($candidate->account === $code) {
                $account = $candidate;
                break;
            }
        }
        if ($account === null) {
            throw new InvalidCambioBanco('Seleccione una cuenta bancaria activa.');
        }

        $reason = trim((string) ($input['causa'] ?? ''));
        if ($reason === '') {
            throw new InvalidCambioBanco('Falta la causa del cambio.');
        }

        return new self($receipt, $account, $reason);
    }

    /**
     * Whether the request moves the receipt to another account: always, for
     * a receipt collected in cash, which moves to a bank.
     */
    public function changes(BancoReciboDetails $current): bool
    {
        return $current->isCollectedInCash() || $this->account->account !== $current->account;
    }
}
