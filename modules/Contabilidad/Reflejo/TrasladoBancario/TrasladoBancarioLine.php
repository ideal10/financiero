<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\TrasladoBancario;

/**
 * One line of a bank transfer (`tesotraslados`), with the names and
 * accounts cont-trasladosreflejar.php looked up for it: the origin side in
 * the origin member's database, the destination side in the destination's
 * (the current one for an internal transfer), and the accounts the voucher
 * needs from the current database.
 */
final readonly class TrasladoBancarioLine
{
    /**
     * @param  string  $type  INT (internal) or EXT (external)
     * @param  string  $originAccount  the ledger account of the origin bank account
     * @param  string  $destinationAccount  the ledger account of the destination bank account, in the origin member's database
     * @param  string  $localDestinationAccount  the ledger account of the destination bank account in the current database
     * @param  string  $originEquityAccount  the equity account of the origin cost center (`centrocosto.cuenta_patrimonio`)
     * @param  string  $destinationEquityAccount  the equity account of the destination cost center
     */
    public function __construct(
        public string $type,
        public string $destinationCode,
        public string $destinationName,
        public string $transaction,
        public string $originCostCenter,
        public string $originCostCenterName,
        public string $originBankNumber,
        public string $originAccount,
        public string $originThirdParty,
        public string $originThirdPartyName,
        public string $destinationCostCenter,
        public string $destinationCostCenterName,
        public string $destinationBankNumber,
        public string $destinationAccount,
        public string $destinationThirdParty,
        public string $destinationThirdPartyName,
        public float $value,
        public string $localDestinationAccount,
        public string $originEquityAccount,
        public string $destinationEquityAccount,
    ) {
    }

    /**
     * The label of the type, as the screen named it; null for a type it did
     * not know.
     */
    public function typeLabel(): ?string
    {
        return match ($this->type) {
            'INT' => 'Interno',
            'EXT' => 'Externo',
            'sdf' => 'No Definido',
            default => null,
        };
    }

    /**
     * @return array<string, string|float|null>
     */
    public function toArray(string $originCode, string $originName): array
    {
        return [
            'type' => $this->type,
            'type_label' => $this->typeLabel() ?? '',
            'transaction' => $this->transaction,
            'origin' => $this->type === 'sdf' ? '--' : $originCode.' - '.$originName,
            'destination' => match ($this->type) {
                'INT' => $originCode.' - '.$originName,
                'EXT' => $this->destinationCode.' - '.$this->destinationName,
                'sdf' => '--',
                default => '',
            },
            'origin_cost_center' => $this->originCostCenter.' - '.$this->originCostCenterName,
            'origin_bank' => $this->originBankNumber.' - '.$this->originThirdPartyName,
            'destination_cost_center' => $this->destinationCostCenter.' - '.$this->destinationCostCenterName,
            'destination_bank' => $this->destinationBankNumber.' - '.$this->destinationThirdPartyName,
            'value' => $this->value,
        ];
    }
}
