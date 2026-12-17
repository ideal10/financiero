<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A bank account of the entity (`tesobancosctas`): the accounting account
 * it posts to, its number at the bank, its type, and the bank's name and
 * ID document.
 */
final readonly class CuentaBancaria
{
    /** The `tesobancosctas.tipo` of current accounts. */
    public const string CURRENT = 'Corriente';

    public function __construct(
        public string $account,
        public string $number,
        public string $type,
        public string $bank,
        public string $bankDocument = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  cuenta, ncuentaban, tipo, razonsocial and, optionally, tercero
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['cuenta'],
            (string) $row['ncuentaban'],
            (string) $row['tipo'],
            (string) ($row['razonsocial'] ?? ''),
            (string) ($row['tercero'] ?? ''),
        );
    }

    /**
     * @return array{account: string, number: string, type: string, bank: string}
     */
    public function toArray(): array
    {
        return ['account' => $this->account, 'number' => $this->number, 'type' => $this->type, 'bank' => $this->bank];
    }
}
