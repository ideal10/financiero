<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A saved bank change of a disbursement (`tesoegresos_banco`): the bank
 * account, reference and payment method before and after, who made it,
 * when and why. A disbursement has at most one.
 */
final readonly class BankChangeRecord
{
    public function __construct(
        public int $disbursement,
        public int $paymentOrder,
        public string $disbursementDate,
        public string $thirdPartyName,
        public string $changedOn,
        public string $user,
        public string $reason,
        public string $previousAccount,
        public string $newAccount,
        public string $previousBankAccountNumber,
        public string $newBankAccountNumber,
        public string $previousReference,
        public string $newReference,
        public string $previousMethod,
        public string $newMethod,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a tesoegresos_banco row, plus id_orden, fecha and nombre_tercero of its disbursement
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_egreso'],
            (int) ($row['id_orden'] ?? 0),
            (string) ($row['fecha'] ?? ''),
            (string) ($row['nombre_tercero'] ?? ''),
            (string) $row['fecha_mod'],
            (string) $row['usuario'],
            (string) $row['objeto'],
            (string) $row['banco_ant'],
            (string) $row['banco_nu'],
            (string) $row['cuentabanco_ant'],
            (string) $row['cuentanbanco_nu'],
            (string) $row['cheque_ant'],
            (string) $row['cheque_nu'],
            (string) $row['tipo_ant'],
            (string) $row['tipo_nu'],
        );
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'disbursement' => $this->disbursement,
            'payment_order' => $this->paymentOrder,
            'disbursement_date' => $this->disbursementDate,
            'third_party_name' => $this->thirdPartyName,
            'changed_on' => $this->changedOn,
            'user' => $this->user,
            'reason' => $this->reason,
            'previous_account' => $this->previousAccount,
            'new_account' => $this->newAccount,
            'previous_bank_account_number' => $this->previousBankAccountNumber,
            'new_bank_account_number' => $this->newBankAccountNumber,
            'previous_reference' => $this->previousReference,
            'new_reference' => $this->newReference,
            'previous_method' => self::methodLabel($this->previousMethod),
            'new_method' => self::methodLabel($this->newMethod),
        ];
    }

    /**
     * Rows saved before the tipo_nu column held text carry '0' there.
     */
    private static function methodLabel(string $method): string
    {
        return $method === '0' ? '' : PaymentMethod::labelOf($method);
    }
}
