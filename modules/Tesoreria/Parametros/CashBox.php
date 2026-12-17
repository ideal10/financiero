<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametros;

/**
 * A treasury cash box (`teso_cajas`): where a payment collected in cash is
 * kept, and the accounting account it is debited to. Exactly one active box
 * is the primary one, whose account the legacy screens read from
 * `tesoparametros.cuentacaja`.
 */
final readonly class CashBox
{
    /**
     * @param  int|null  $id  null for a box not saved yet
     * @param  string  $accountName  the account's name in the NICSP chart, for display only
     */
    public function __construct(
        public ?int $id,
        public string $name,
        public string $account,
        public bool $isPrimary,
        public bool $isActive,
        public string $accountName = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `teso_cajas` row, with the account's name as `nombre_cuenta` when joined
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['nombre'],
            (string) $row['cuenta'],
            (int) $row['principal'] === 1,
            (string) $row['estado'] === 'S',
            trim((string) ($row['nombre_cuenta'] ?? '')),
        );
    }

    /**
     * @return array{id: int|null, name: string, account: string, account_name: string, is_primary: bool, is_active: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'account' => $this->account,
            'account_name' => $this->accountName,
            'is_primary' => $this->isPrimary,
            'is_active' => $this->isActive,
        ];
    }
}
