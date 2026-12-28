<?php

declare(strict_types=1);

namespace Modules\Tesoreria\FuenteBanco;

use App\Search\SearchInput;

/**
 * Lo que se pide guardar: las cuentas de una fuente, o las fuentes de una
 * cuenta, y las que tenía cuando se abrió.
 */
final readonly class CambioRelacion
{
    /** El largo de las columnas de `teso_banco_fuente`. */
    private const array MAX_LENGTH = ['fuente' => 50, 'banco' => 20];

    /**
     * @param  list<string>  $chosen
     * @param  list<string>  $seen
     */
    public function __construct(public LadoRelacion $side, public string $code, public array $chosen, public array $seen)
    {
    }

    /**
     * POST lado (fuente o banco), codigo, elegidos[] y vistos[].
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidFuenteBanco
     */
    public static function fromInput(array $input): self
    {
        $text = new SearchInput($input);
        $side = LadoRelacion::tryFrom($text->text('lado'));
        $code = $text->text('codigo');
        if ($side === null || $code === '') {
            throw new InvalidFuenteBanco('Elija la fuente o la cuenta bancaria.');
        }

        return new self($side, $code, self::codes($input['elegidos'] ?? [], $side->other()), self::codes($input['vistos'] ?? [], $side->other()));
    }

    /**
     * @return list<string>
     */
    private static function codes(mixed $input, LadoRelacion $side): array
    {
        $codes = [];
        foreach (is_array($input) ? $input : [] as $code) {
            if (! is_string($code) || strlen($code) > self::MAX_LENGTH[$side->value]) {
                throw new InvalidFuenteBanco('La lista de '.($side === LadoRelacion::Fuente ? 'fuentes' : 'cuentas').' no es válida.');
            }
            $codes[] = trim($code);
        }
        $codes = array_values(array_unique(array_filter($codes, static fn (string $code): bool => $code !== '')));
        sort($codes, SORT_STRING);

        return $codes;
    }
}
