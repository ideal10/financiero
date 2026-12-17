<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * The bank account, reference and payment method a user asks to move a
 * disbursement to, and why.
 */
final readonly class CambioBancoRequest
{
    public function __construct(
        public int $disbursement,
        public FormaPago $method,
        public CuentaBancaria $account,
        public string $reference,
        public string $reason,
    ) {
    }

    /**
     * Validates the form of the view against the entity's active bank
     * accounts.
     *
     * @param  array<string, mixed>  $input  egreso, forma_pago, cuenta, referencia, causa
     * @param  list<CuentaBancaria>  $accounts
     *
     * @throws InvalidCambioBanco
     */
    public static function fromInput(array $input, array $accounts): self
    {
        $disbursement = (int) ($input['egreso'] ?? 0);
        if ($disbursement <= 0) {
            throw new InvalidCambioBanco('El egreso no es válido.');
        }

        $method = FormaPago::tryFrom((string) ($input['forma_pago'] ?? ''));
        if ($method === null) {
            throw new InvalidCambioBanco('Seleccione la forma de pago.');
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
            throw new InvalidCambioBanco($method === FormaPago::Cheque
                ? 'Seleccione una cuenta bancaria corriente activa.'
                : 'Seleccione una cuenta bancaria activa.');
        }

        $reason = trim((string) ($input['causa'] ?? ''));
        if ($reason === '') {
            throw new InvalidCambioBanco('Falta la causa del cambio.');
        }

        return new self($disbursement, $method, $account, trim((string) ($input['referencia'] ?? '')), $reason);
    }

    /**
     * Whether the request moves the disbursement to another account,
     * reference or payment method.
     */
    public function changes(BancoEgresoDetails $current): bool
    {
        return $this->account->account !== $current->account
            || $this->reference !== $current->reference
            || $this->method->value !== $current->method;
    }
}
