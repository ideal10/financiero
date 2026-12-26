<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * Where a transfer collection was collected: a bank account (CSF) or a
 * payment medium (SSF).
 *
 * - bank: `number` is the account's number at the bank (`ncuentaban`), `holder`
 *   the bank's document (`tercero`), `account` the accounting account and
 *   `name` the bank's name and `type` whether it is a current or savings account;
 * - medium: `number` is the medium's `tercero` column (what the collection keeps
 *   as its account number), `holder` is empty (SSF collections keep no bank),
 *   `account` its accounting account, `name` its name and `mediumId` its id.
 */
final readonly class CuentaRecaudo
{
    public const string BANK = 'banco';

    public const string MEDIUM = 'medio';

    public function __construct(
        public string $kind,
        public string $number,
        public string $holder,
        public string $account,
        public string $name,
        public ?int $mediumId = null,
        public string $type = '',
    ) {
    }

    /**
     * From a row of `tesobancosctas` joined with its holder and its
     * accounting account: `ncuentaban`, `tercero`, `cuenta`, `razonsocial` and, optionally, `tipo`.
     *
     * @param  array<string, mixed>|object  $row
     */
    public static function fromBankRow(array|object $row): self
    {
        $row = (array) $row;

        return new self(self::BANK, (string) $row['ncuentaban'], (string) $row['tercero'], (string) $row['cuenta'], (string) $row['razonsocial'], type: (string) ($row['tipo'] ?? ''));
    }

    /**
     * From a `tesomediodepago` row: `id`, `nombre`, `cuentacontable` and `tercero`.
     *
     * @param  array<string, mixed>|object  $row
     */
    public static function fromMediumRow(array|object $row): self
    {
        $row = (array) $row;

        return new self(self::MEDIUM, (string) $row['tercero'], '', (string) $row['cuentacontable'], (string) $row['nombre'], (int) $row['id']);
    }

    public function isBank(): bool
    {
        return $this->kind === self::BANK;
    }

    /**
     * The identifier the screen posts back: the accounting account of a bank
     * (the primary key of `tesobancosctas`), the id of a medium.
     */
    public function key(): string
    {
        return $this->isBank() ? $this->account : (string) $this->mediumId;
    }

    /**
     * @return array{kind: string, key: string, number: string, holder: string, account: string, name: string, medium_id: int|null}
     */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind,
            'key' => $this->key(),
            'number' => $this->number,
            'holder' => $this->holder,
            'account' => $this->account,
            'name' => $this->name,
            'medium_id' => $this->mediumId,
        ];
    }
}
