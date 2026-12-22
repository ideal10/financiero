<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Modules\Presupuesto\Cdp\CdpBasico;

/**
 * A budget registration (RP, 201) as the RP básico screen posts it: its date
 * (day/month/year; its year is the fiscal year of the RP and of its CDP),
 * the CDP it registers, the contract, third party, bank account and purpose,
 * the contract registration it comes from (null when it comes straight from
 * a CDP) and the value to register on each CDP line. The CDP lines
 * themselves are read again when saving.
 */
final readonly class RpBasico
{
    public const string MISSING_DATA = 'Falta información para guardar el rp. Verifique que todos los campos esten diligenciados.';

    /**
     * @param  string  $date  Y-m-d
     * @param  list<RpBasicoLine>  $lines
     * @param  float|null  $contractValue  el valor del registro de contrato que vio el usuario
     * @param  bool  $differenceAccepted  si leyó la alerta de que ese valor no es el del RP y decidió continuar
     */
    public function __construct(
        public string $date,
        public int $cdpNumber,
        public string $contract,
        public string $thirdParty,
        public string $bankAccount,
        public string $purpose,
        public ?int $contractRegistration,
        public array $lines,
        public ?float $contractValue = null,
        public bool $differenceAccepted = false,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  date (d/m/Y), cdp, contract, third_party, bank_account,
     *                                       purpose, contract_registration (optional), contract_value
     *                                       and difference_accepted (1; see $contractValue) and lines (an
     *                                       object, or its JSON: CDP line id => {value, cpcs: {code: value}})
     *
     * @throws InvalidRpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $date = CdpBasico::parseDate($text('date'));
        $cdp = $text('cdp');
        $registration = $text('contract_registration');
        $lines = $input['lines'] ?? [];
        $lines = is_string($lines) ? json_decode($lines, true) : $lines;
        if ($date === null || preg_match('/^\d+$/', $cdp) !== 1 || $text('contract') === '' || $text('third_party') === ''
            || $text('bank_account') === '' || $text('purpose') === '' || ($registration !== '' && preg_match('/^\d+$/', $registration) !== 1)
            || ! is_array($lines) || $lines === []) {
            throw new InvalidRpBasico(self::MISSING_DATA);
        }

        $parsed = [];
        foreach ($lines as $lineId => $line) {
            $value = self::amount(is_array($line) ? ($line['value'] ?? null) : $line);
            $cpcs = [];
            foreach ((is_array($line) && is_array($line['cpcs'] ?? null)) ? $line['cpcs'] : [] as $code => $cpcValue) {
                $cpcs[trim((string) $code)] = self::amount($cpcValue);
            }
            $parsed[] = new RpBasicoLine((int) $lineId, $value, $cpcs);
        }

        return new self(
            $date,
            (int) $cdp,
            $text('contract'),
            $text('third_party'),
            $text('bank_account'),
            (string) $input['purpose'],
            $registration === '' ? null : (int) $registration,
            $parsed,
            $text('contract_value') === '' ? null : self::amount($text('contract_value')),
            $text('difference_accepted') === '1',
        );
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * @throws InvalidRpBasico
     */
    private static function amount(mixed $value): float
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        if ($value === '') {
            return 0.0;
        }
        if (! is_numeric($value)) {
            throw new InvalidRpBasico(self::MISSING_DATA);
        }

        return (float) $value;
    }
}
