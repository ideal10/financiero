<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Modules\Presupuesto\Cdp\CdpBasico;

/**
 * Los RP de un CDP de nómina como los envía la pantalla: el CDP, la fecha,
 * el contrato, el objeto y la cuenta bancaria de cada funcionario. Los
 * valores y los rubros no se envían: salen del CDP al guardar.
 */
final readonly class RpNomina
{
    /** Lo que cabe en `ccpetrp.contrato` y `ccpetrp.detalle`. */
    public const int CONTRACT_LENGTH = 10;

    public const int PURPOSE_LENGTH = 400;

    /**
     * @param  string  $date  Y-m-d; su año es la vigencia del RP y del CDP
     * @param  array<array-key, string>  $bankAccounts  cuenta bancaria por documento; vacía si no tiene
     */
    public function __construct(
        public int $cdpNumber,
        public string $date,
        public string $contract,
        public string $purpose,
        public array $bankAccounts,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  cdp, date (d/m/Y), contract, purpose, bank_accounts (JSON {documento: cuenta})
     *
     * @throws InvalidRpNomina
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $cdp = $text('cdp');
        if (preg_match('/^[1-9]\d{0,8}$/', $cdp) !== 1) {
            throw new InvalidRpNomina('Falta escoger el CDP de nómina.');
        }
        $date = CdpBasico::parseDate($text('date'));
        if ($date === null) {
            throw new InvalidRpNomina('La fecha del RP no es válida.');
        }
        $contract = $text('contract');
        if ($contract === '' || mb_strlen($contract) > self::CONTRACT_LENGTH) {
            throw new InvalidRpNomina('Escriba el contrato o la liquidación, en máximo '.self::CONTRACT_LENGTH.' caracteres.');
        }
        $purpose = $text('purpose');
        if ($purpose === '' || mb_strlen($purpose) > self::PURPOSE_LENGTH) {
            throw new InvalidRpNomina('Escriba el objeto del RP, en máximo '.self::PURPOSE_LENGTH.' caracteres.');
        }
        $accounts = json_decode($text('bank_accounts'), true);
        if (! is_array($accounts) || $accounts === []) {
            throw new InvalidRpNomina('El CDP no tiene funcionarios por registrar.');
        }

        return new self((int) $cdp, $date, $contract, $purpose, array_map(
            static fn (mixed $account): string => is_scalar($account) ? trim((string) $account) : '',
            $accounts,
        ));
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }
}
