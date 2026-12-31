<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * Una de las cuentas bancarias en que entró el dinero de un recibo y cuánto
 * entró en ella (`tesoreciboscaja_cuentas`).
 */
final readonly class CuentaRecaudo
{
    public const string TABLE = 'tesoreciboscaja_cuentas';

    /**
     * @param  string  $number  el número de la cuenta en el banco
     * @param  string  $account  su cuenta contable; vacía mientras no se ha buscado
     */
    public function __construct(
        public string $number,
        public float $value,
        public string $account = '',
    ) {
    }
}
