<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A saved bank change of a transfer collection
 * (`tesorecaudotransferencia_banco`): the bank account numbers before and
 * after, who made it, when and why. A collection may have several.
 */
final readonly class CambioBancoRecaudoTransferenciaRecord
{
    public function __construct(
        public int $collection,
        public string $collectionDate,
        public string $thirdPartyName,
        public string $changedAt,
        public string $user,
        public string $previousBankAccountNumber,
        public string $newBankAccountNumber,
        public string $reason,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a tesorecaudotransferencia_banco row, plus nom_usu of its user and fecha_recaudo and nombre_tercero of its collection
     */
    public static function fromRow(array $row): self
    {
        $userName = trim((string) ($row['nom_usu'] ?? ''));

        return new self(
            (int) $row['id_recaudo'],
            (string) ($row['fecha_recaudo'] ?? ''),
            (string) ($row['nombre_tercero'] ?? ''),
            (string) $row['fecha'],
            $userName !== '' ? $userName : (string) $row['usuario'],
            trim((string) $row['cuentabanco_ant']),
            trim((string) $row['cuentabanco_nu']),
            (string) $row['concepto'],
        );
    }

    /**
     * @return array{collection: int, collection_date: string, third_party_name: string, changed_at: string, user: string, previous_bank_account_number: string, new_bank_account_number: string, reason: string}
     */
    public function toArray(): array
    {
        return [
            'collection' => $this->collection,
            'collection_date' => $this->collectionDate,
            'third_party_name' => $this->thirdPartyName,
            'changed_at' => $this->changedAt,
            'user' => $this->user,
            'previous_bank_account_number' => $this->previousBankAccountNumber,
            'new_bank_account_number' => $this->newBankAccountNumber,
            'reason' => $this->reason,
        ];
    }
}
