<?php

declare(strict_types=1);

namespace Modules\Contabilidad\DestinoCompra;

/**
 * What the user sets on a budget line when filing or editing a purchase
 * destination: the destination, whether it posts, and its debit and credit
 * account pairs (one to three on the screen).
 */
final readonly class ConfiguracionRubro
{
    /**
     * @param  string  $lineId  Crear: the RP line (`ccpetrp_detalle.id_cdpdetalle`); Ver: the filed line (`ccpetdc_detalle.id`)
     * @param  list<array{debit: string, credit: string}>  $accounts
     */
    public function __construct(
        public string $lineId,
        public string $destination,
        public bool $posts,
        public array $accounts,
    ) {
    }

    /**
     * The `contabiliza` flag: N only when the user unchecked it.
     */
    public function postingFlag(): string
    {
        return $this->posts ? 'S' : 'N';
    }

    public function firstDebit(): string
    {
        return $this->accounts[0]['debit'] ?? '';
    }

    public function firstCredit(): string
    {
        return $this->accounts[0]['credit'] ?? '';
    }

    /**
     * The pairs after the first, which `ccpetdc_cuentasadd` stores.
     *
     * @return list<array{debit: string, credit: string}>
     */
    public function additionalAccounts(): array
    {
        return array_slice($this->accounts, 1);
    }
}
