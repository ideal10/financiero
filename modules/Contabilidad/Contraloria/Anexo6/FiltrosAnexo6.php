<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\Anexo6;

use Modules\Contabilidad\Contraloria\InvalidContraloria;

/**
 * The year, half-year and account range of the annex.
 *
 * Kept: the last day is always the 31, so the first half ends on "June 31"
 * (MariaDB reads it as after June 30); a blank end of the range is its own
 * default.
 */
final readonly class FiltrosAnexo6
{
    public const string FIRST_ACCOUNT = '1';

    public const string LAST_ACCOUNT = '9999999999999';

    public function __construct(
        public string $year,
        public string $periodCode,
        public string $accountFrom = '',
        public string $accountTo = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  vigencia, periodo (chip_periodos.id), cuenta1, cuenta2
     * @param  list<array{id: int, code: string, name: string}>  $periods  see PeriodosAnexo6
     *
     * @throws InvalidContraloria
     */
    public static function fromInput(array $input, array $periods): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        if (preg_match('/^(19|20)\d{2}$/', $text('vigencia')) !== 1) {
            throw new InvalidContraloria('Escoja la vigencia.');
        }
        foreach ($periods as $period) {
            if ((string) $period['id'] === $text('periodo')) {
                return new self($text('vigencia'), $period['code'], $text('cuenta1'), $text('cuenta2'));
            }
        }

        throw new InvalidContraloria('Escoja el periodo.');
    }

    public function dateFrom(): string
    {
        return "{$this->year}-".substr($this->periodCode, 1, 2).'-01';
    }

    public function dateTo(): string
    {
        return "{$this->year}-".substr($this->periodCode, 3, 2).'-31';
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function accountRange(): array
    {
        return [
            $this->accountFrom === '' ? self::FIRST_ACCOUNT : $this->accountFrom,
            $this->accountTo === '' ? self::LAST_ACCOUNT : $this->accountTo,
        ];
    }
}
