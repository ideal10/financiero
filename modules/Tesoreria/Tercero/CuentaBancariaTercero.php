<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

/**
 * A bank account of a third party (`teso_cuentas_terceros`).
 */
final readonly class CuentaBancariaTercero
{
    public const array TYPES = ['Ahorros', 'Corriente'];

    public function __construct(
        public string $type,
        public string $bankCode,
        public string $number,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  type, bank_code, number (digits, as the legacy field took them)
     *
     * @throws InvalidTercero
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $account = new self($text('type'), $text('bank_code'), $text('number'));
        if (! in_array($account->type, self::TYPES, true) || $account->bankCode === '' || preg_match('/^\d{1,20}$/', $account->number) !== 1) {
            throw new InvalidTercero('Cada cuenta bancaria necesita tipo de cuenta, banco y un número de cuenta de hasta 20 dígitos.');
        }

        return $account;
    }
}
