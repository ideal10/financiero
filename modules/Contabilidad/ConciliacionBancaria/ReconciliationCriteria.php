<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The bank account and the period the Conciliación bancaria screen works on.
 */
final readonly class ReconciliationCriteria
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     */
    public function __construct(
        public string $account,
        public string $dateFrom,
        public string $dateTo,
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Error de datos');
            }
        }
        if ($account === '') {
            throw new InvalidArgumentException('Error de datos');
        }
    }

    /**
     * The screen's filters as it posts them: cuenta, fecha_inicial and
     * fecha_final (Y-m-d). As on the legacy screen, any of them missing is
     * "Error de datos".
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        return new self($text('cuenta'), $text('fecha_inicial'), $text('fecha_final'));
    }

    /**
     * The period the legacy save wrote the reconciliation for: from the first
     * day of the start date's month to the last day of the end date's month,
     * whatever dates the screen showed.
     *
     * @return array{0: string, 1: string}
     */
    public function savedPeriod(): array
    {
        return [substr($this->dateFrom, 0, 8).'01', (new DateTimeImmutable($this->dateTo))->format('Y-m-t')];
    }
}
