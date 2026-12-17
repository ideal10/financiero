<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The Variaciones relativas screen's input as it posts it: vigencias (the
 * fiscal year) and periodos (the id of an active CHIP period), and, for a
 * note, cuenta, nota and saldo.
 */
final class VariacionesRelativasRequest
{
    /** How many fiscal years the screen offers, the user's and those before. */
    private const int FISCAL_YEARS = 3;

    /**
     * @param  array<string, mixed>  $input
     * @param  list<ReportingPeriod>  $periods  the active periods
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input, array $periods): VariacionesRelativasCriteria
    {
        $fiscalYear = self::text($input, 'vigencias');
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            throw new InvalidArgumentException('Seleccione la vigencia.');
        }
        $periodId = self::text($input, 'periodos');
        foreach ($periods as $period) {
            if ((string) $period->id === $periodId) {
                return new VariacionesRelativasCriteria((int) $fiscalYear, $period);
            }
        }

        throw new InvalidArgumentException('Seleccione el periodo.');
    }

    /**
     * The fiscal years of the filter, as the legacy screen listed them: the
     * user's fiscal year and the two before. A user without one gets this
     * year's (the legacy list came out empty).
     *
     * @return list<int>
     */
    public static function fiscalYears(string $userFiscalYear, DateTimeImmutable $today): array
    {
        $latest = preg_match('/^\d{4}$/', trim($userFiscalYear)) === 1 ? (int) trim($userFiscalYear) : (int) $today->format('Y');

        return range($latest, $latest - self::FISCAL_YEARS + 1);
    }

    /**
     * The account, text and balance of a note.
     *
     * @param  array<string, mixed>  $input
     * @return array{account: string, text: string, balance: float}
     *
     * @throws InvalidArgumentException with a message for the user when a value is wrong
     */
    public static function note(array $input): array
    {
        $account = self::text($input, 'cuenta');
        if (preg_match('/^[1-9]\d{0,8}$/', $account) !== 1) {
            throw new InvalidArgumentException('La cuenta no es válida.');
        }
        $text = is_scalar($input['nota'] ?? null) ? (string) $input['nota'] : '';
        if (mb_strlen($text, 'UTF-8') > NotaCuentaRepository::MAX_LENGTH) {
            throw new InvalidArgumentException('La nota no puede tener más de '.NotaCuentaRepository::MAX_LENGTH.' caracteres.');
        }
        $balance = self::text($input, 'saldo');
        if (! is_numeric($balance)) {
            throw new InvalidArgumentException('El saldo no es válido.');
        }

        return ['account' => $account, 'text' => $text, 'balance' => round((float) $balance, 2)];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
    }
}
