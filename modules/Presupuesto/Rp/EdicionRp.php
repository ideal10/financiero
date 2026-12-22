<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Modules\Presupuesto\Cdp\CdpBasico;

/**
 * What the RP screen saves of a movement: its date, contract, purpose
 * and third party, and the RP's bank account. The supervisor is the contract
 * registration's (see RpRepository) and is not edited here.
 */
final readonly class EdicionRp
{
    public const string MISSING_DATA = 'Faltan datos para guardar el rp. Verifique la fecha, el tercero y la cuenta bancaria.';

    /**
     * @param  string  $date  Y-m-d
     */
    public function __construct(
        public string $fiscalYear,
        public int $number,
        public string $movementType,
        public string $date,
        public string $contract,
        public string $purpose,
        public string $thirdParty,
        public string $bankAccount,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fiscal_year, rp, movement_type, date (d/m/Y), contract,
     *                                       purpose, third_party and bank_account
     *
     * @throws InvalidRpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $fiscalYear = $text('fiscal_year');
        $number = $text('rp');
        $movementType = $text('movement_type');
        $date = CdpBasico::parseDate($text('date'));
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1 || preg_match('/^\d+$/', $number) !== 1
            || ! in_array($movementType, ['201', ReversionRp::TOTAL, ReversionRp::PARTIAL], true)
            || $date === null || $text('third_party') === '' || $text('bank_account') === '') {
            throw new InvalidRpBasico(self::MISSING_DATA);
        }

        return new self(
            $fiscalYear,
            (int) $number,
            $movementType,
            $date,
            $text('contract'),
            is_scalar($input['purpose'] ?? null) ? (string) $input['purpose'] : '',
            $text('third_party'),
            $text('bank_account'),
        );
    }
}
