<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * The bank account a user asks to move a transfer collection to, and why.
 */
final readonly class CambioBancoRecaudoTransferenciaRequest
{
    public function __construct(
        public int $collection,
        public CuentaBancaria $account,
        public string $reason,
    ) {
    }

    /**
     * Validates the form of the view against the entity's active bank
     * accounts.
     *
     * @param  array<string, mixed>  $input  recaudo, cuenta, causa
     * @param  list<CuentaBancaria>  $accounts
     *
     * @throws InvalidCambioBanco
     */
    public static function fromInput(array $input, array $accounts): self
    {
        $collection = (int) ($input['recaudo'] ?? 0);
        if ($collection <= 0) {
            throw new InvalidCambioBanco('El recaudo no es válido.');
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

        return new self($collection, $account, $reason);
    }

    /**
     * Whether the request moves the collection to another account: another
     * number at the bank, or another account in its voucher.
     */
    public function changes(BancoRecaudoTransferenciaDetails $current): bool
    {
        return trim($this->account->number) !== trim($current->bankAccountNumber)
            || $this->account->account !== $current->voucherAccount();
    }
}
