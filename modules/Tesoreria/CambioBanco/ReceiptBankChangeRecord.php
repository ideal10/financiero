<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A saved bank change of a cash receipt (`tesoreciboscaja_banco`) or of an
 * internal income receipt (`tesosinreciboscaja_banco`, same columns): the
 * bank account numbers before and after, who made it, when and why. A
 * receipt may have several.
 */
final readonly class ReceiptBankChangeRecord
{
    public function __construct(
        public int $receipt,
        public string $receiptDate,
        public string $thirdPartyName,
        public string $changedAt,
        public string $user,
        public string $previousBankAccountNumber,
        public string $newBankAccountNumber,
        public string $reason,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a tesoreciboscaja_banco row, plus nom_usu of its user and fecha and nombre_tercero of its receipt
     */
    public static function fromRow(array $row): self
    {
        $userName = trim((string) ($row['nom_usu'] ?? ''));

        return new self(
            (int) $row['id_recibos'],
            (string) ($row['fecha'] ?? ''),
            (string) ($row['nombre_tercero'] ?? ''),
            (string) $row['fecha_mod'],
            $userName !== '' ? $userName : (string) $row['usuario'],
            (string) $row['cuentabanco_ant'],
            (string) $row['cuentabanco_nu'],
            (string) $row['concepto'],
        );
    }

    /**
     * @return array{receipt: int, receipt_date: string, third_party_name: string, changed_at: string, user: string, previous_bank_account_number: string, new_bank_account_number: string, reason: string}
     */
    public function toArray(): array
    {
        return [
            'receipt' => $this->receipt,
            'receipt_date' => $this->receiptDate,
            'third_party_name' => $this->thirdPartyName,
            'changed_at' => $this->changedAt,
            'user' => $this->user,
            'previous_bank_account_number' => $this->previousBankAccountNumber,
            'new_bank_account_number' => $this->newBankAccountNumber,
            'reason' => $this->reason,
        ];
    }
}
