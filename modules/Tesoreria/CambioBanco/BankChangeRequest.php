<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * The bank account, reference and payment method a user asks to move a
 * disbursement to, and why.
 */
final readonly class BankChangeRequest
{
    public function __construct(
        public int $disbursement,
        public PaymentMethod $method,
        public BankAccount $account,
        public string $reference,
        public string $reason,
    ) {
    }

    /**
     * Validates the form of the view against the entity's active bank
     * accounts.
     *
     * @param  array<string, mixed>  $input  egreso, forma_pago, cuenta, referencia, causa
     * @param  list<BankAccount>  $accounts
     *
     * @throws InvalidBankChange
     */
    public static function fromInput(array $input, array $accounts): self
    {
        $disbursement = (int) ($input['egreso'] ?? 0);
        if ($disbursement <= 0) {
            throw new InvalidBankChange('El egreso no es válido.');
        }

        $method = PaymentMethod::tryFrom((string) ($input['forma_pago'] ?? ''));
        if ($method === null) {
            throw new InvalidBankChange('Seleccione la forma de pago.');
        }

        $code = (string) ($input['cuenta'] ?? '');
        $account = null;
        foreach ($accounts as $candidate) {
            if ($candidate->account === $code && $method->accepts($candidate)) {
                $account = $candidate;
                break;
            }
        }
        if ($account === null) {
            throw new InvalidBankChange($method === PaymentMethod::Cheque
                ? 'Seleccione una cuenta bancaria corriente activa.'
                : 'Seleccione una cuenta bancaria activa.');
        }

        $reason = trim((string) ($input['causa'] ?? ''));
        if ($reason === '') {
            throw new InvalidBankChange('Falta la causa del cambio.');
        }

        return new self($disbursement, $method, $account, trim((string) ($input['referencia'] ?? '')), $reason);
    }

    /**
     * Whether the request moves the disbursement to another account,
     * reference or payment method.
     */
    public function changes(DisbursementBankDetails $current): bool
    {
        return $this->account->account !== $current->account
            || $this->reference !== $current->reference
            || $this->method->value !== $current->method;
    }
}
