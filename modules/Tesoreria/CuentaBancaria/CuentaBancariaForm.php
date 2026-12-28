<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

/**
 * Lo que guardan Crear y Editar. El número puede venir con los espacios y
 * guiones con que lo escribe el banco: se guardan solo las cifras, con los
 * ceros de la izquierda.
 */
final readonly class CuentaBancariaForm
{
    /** Lo que cabe en los documentos que lo guardan (`tesorecaudotransferencia.ncuentaban`…). */
    public const int NUMBER_LENGTH = 30;

    public function __construct(
        public string $account,
        public string $bank,
        public string $number,
        public TipoCuenta $type,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  cuenta, banco, numero, tipo
     *
     * @throws InvalidCuentaBancaria con el primer campo que falla
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        if ($text('banco') === '') {
            throw new InvalidCuentaBancaria('Escoja el banco.');
        }
        $number = (string) preg_replace('/[\s-]+/u', '', $text('numero'));
        if (preg_match('/^\d{1,'.self::NUMBER_LENGTH.'}$/D', $number) !== 1) {
            throw new InvalidCuentaBancaria('Escriba el número de la cuenta bancaria: solo cifras, hasta '.self::NUMBER_LENGTH.'.');
        }
        $type = TipoCuenta::tryFrom($text('tipo')) ?? throw new InvalidCuentaBancaria('Escoja si es de ahorros o corriente.');
        if ($text('cuenta') === '') {
            throw new InvalidCuentaBancaria('Escoja la cuenta contable.');
        }

        return new self($text('cuenta'), $text('banco'), $number, $type);
    }
}
