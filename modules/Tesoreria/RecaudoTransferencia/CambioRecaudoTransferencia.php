<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use DateTimeImmutable;

/**
 * What Ver can change of an active transfer collection and save: its date and
 * the account it was collected in (as in NuevoRecaudoTransferencia). The
 * settlement, concept, contributor and lines cannot be changed.
 */
final readonly class CambioRecaudoTransferencia
{
    public function __construct(
        public int $number,
        public string $date,
        public string $account,
    ) {
    }

    /**
     * Reads recaudo, fecha (Y-m-d) and cuenta.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidRecaudoTransferencia when one of them is missing
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $number = $text('recaudo');
        if (preg_match('/^\d+$/', $number) !== 1 || (int) $number < 1) {
            throw new InvalidRecaudoTransferencia('El recaudo es obligatorio.');
        }
        $date = $text('fecha');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidRecaudoTransferencia(NuevoRecaudoTransferencia::MISSING_DATE);
        }
        if ($text('cuenta') === '') {
            throw new InvalidRecaudoTransferencia(NuevoRecaudoTransferencia::MISSING_ACCOUNT);
        }

        return new self((int) $number, $date, $text('cuenta'));
    }
}
