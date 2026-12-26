<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

/**
 * Una línea de la consignación (`tesoconsignaciones`): el dinero de la caja que
 * entró a una cuenta del banco con un número de transacción.
 */
final readonly class ConsignacionLine
{
    /**
     * @param  string  $transaction  el número de la consignación en el banco
     * @param  string  $account  la cuenta contable del banco
     * @param  string  $accountNumber  su número en el banco
     * @param  string  $holder  el NIT del banco titular, que es el tercero del comprobante
     */
    public function __construct(
        public string $transaction,
        public string $costCenter,
        public string $account,
        public string $accountNumber,
        public string $holder,
        public float $value,
    ) {
    }
}
