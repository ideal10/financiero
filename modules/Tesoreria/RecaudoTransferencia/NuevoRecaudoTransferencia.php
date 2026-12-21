<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use DateTimeImmutable;

/**
 * What the user typed to save a transfer collection: its date, the
 * settlement it collects and the account it was collected in (the accounting
 * account of a bank for a settlement with financing, the id of a payment
 * medium for one without). Everything else (concept, contributor, lines,
 * accounts) the server reads from the settlement.
 */
final readonly class NuevoRecaudoTransferencia
{
    public const string MISSING_DATE = 'La fecha es obligatoria.';

    public const string MISSING_SETTLEMENT = 'La liquidación es obligatoria.';

    public const string MISSING_ACCOUNT = 'La cuenta es obligatoria.';

    public function __construct(
        public string $date,
        public int $settlement,
        public string $account,
    ) {
    }

    /**
     * Reads fecha (Y-m-d), liquidacion and cuenta.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidRecaudoTransferencia when one of them is missing
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = $text('fecha');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidRecaudoTransferencia(self::MISSING_DATE);
        }
        $settlement = $text('liquidacion');
        if (preg_match('/^\d+$/', $settlement) !== 1 || (int) $settlement < 1) {
            throw new InvalidRecaudoTransferencia(self::MISSING_SETTLEMENT);
        }
        $account = $text('cuenta');
        if ($account === '') {
            throw new InvalidRecaudoTransferencia(self::MISSING_ACCOUNT);
        }

        return new self($date, (int) $settlement, $account);
    }
}
