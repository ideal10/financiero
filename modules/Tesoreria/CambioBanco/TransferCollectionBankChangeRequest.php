<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * The bank account a user asks to move a transfer collection to, and why.
 */
final readonly class TransferCollectionBankChangeRequest
{
    public function __construct(
        public int $collection,
        public BankAccount $account,
        public string $reason,
    ) {
    }

    /**
     * Validates the form of the view against the entity's active bank
     * accounts.
     *
     * @param  array<string, mixed>  $input  recaudo, cuenta, causa
     * @param  list<BankAccount>  $accounts
     *
     * @throws InvalidBankChange
     */
    public static function fromInput(array $input, array $accounts): self
    {
        $collection = (int) ($input['recaudo'] ?? 0);
        if ($collection <= 0) {
            throw new InvalidBankChange('El recaudo no es válido.');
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
            throw new InvalidBankChange('Seleccione una cuenta bancaria activa.');
        }

        $reason = trim((string) ($input['causa'] ?? ''));
        if ($reason === '') {
            throw new InvalidBankChange('Falta la causa del cambio.');
        }

        return new self($collection, $account, $reason);
    }

    /**
     * Whether the request moves the collection to another account: another
     * number at the bank, or another account in its voucher.
     */
    public function changes(TransferCollectionBankDetails $current): bool
    {
        return trim($this->account->number) !== trim($current->bankAccountNumber)
            || $this->account->account !== $current->voucherAccount();
    }
}
