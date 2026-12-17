<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

/**
 * The levels of the NICSP chart as Nivel de cuentas edits them: the digits
 * each level adds, in order. Levels are numbered from 1 and each one's
 * positions are the digits of the levels up to it, as the legacy screen
 * recalculated them; every saved level is active.
 */
final readonly class AccountLevels
{
    /**
     * @param  list<AccountLevel>  $levels
     */
    private function __construct(public array $levels)
    {
    }

    /**
     * @param  list<int>  $digits  the digits of each level, from level 1
     *
     * @throws InvalidAccountLevels
     */
    public static function fromDigits(array $digits): self
    {
        if ($digits === []) {
            throw new InvalidAccountLevels('Agregue al menos un nivel.');
        }

        $levels = [];
        $positions = 0;
        foreach (array_values($digits) as $index => $levelDigits) {
            if ($levelDigits < 1) {
                throw new InvalidAccountLevels('El nivel '.($index + 1).' debe tener al menos un dígito.');
            }
            $positions += $levelDigits;
            $levels[] = new AccountLevel($index + 1, $levelDigits, $positions);
        }

        return new self($levels);
    }

    /**
     * The levels the screen posts: `niveles`, a JSON list of each level's
     * digits.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidAccountLevels
     */
    public static function fromInput(array $input): self
    {
        $digits = json_decode(is_string($input['niveles'] ?? null) ? $input['niveles'] : '', true);
        if (! is_array($digits) || ! array_is_list($digits)) {
            throw new InvalidAccountLevels('No se recibieron los niveles.');
        }

        $parsed = [];
        foreach ($digits as $index => $value) {
            $text = is_int($value) ? (string) $value : (is_string($value) ? trim($value) : '');
            if (preg_match('/^\d{1,2}$/', $text) !== 1) {
                throw new InvalidAccountLevels('Los dígitos del nivel '.($index + 1).' deben ser un número entero.');
            }
            $parsed[] = (int) $text;
        }

        return self::fromDigits($parsed);
    }

    /**
     * @return list<array{level: int, digits: int, positions: int}>
     */
    public function toArray(): array
    {
        return array_map(
            fn (AccountLevel $level): array => ['level' => $level->level, 'digits' => $level->digits, 'positions' => $level->positions],
            $this->levels,
        );
    }
}
