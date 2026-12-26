<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

/**
 * Una línea del traslado (`tesotraslados`): el dinero que sale de una cuenta
 * bancaria y entra a otra con un número de transacción.
 *
 * @phpstan-type BankAccount array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}
 */
final readonly class TrasladoLine
{
    /**
     * @param  string  $transaction  el número de la transacción en el banco
     * @param  BankAccount  $origin  como la da TrasladoCatalog::bankAccounts()
     * @param  BankAccount  $destination  de la entidad de destino, si es otra
     * @param  int  $returns  el traslado SSF que devuelve; 0 si no devuelve ninguno
     */
    public function __construct(
        public string $transaction,
        public string $originCostCenter,
        public array $origin,
        public string $destinationCostCenter,
        public array $destination,
        public Fondos $funds,
        public int $returns,
        public float $value,
    ) {
    }
}
