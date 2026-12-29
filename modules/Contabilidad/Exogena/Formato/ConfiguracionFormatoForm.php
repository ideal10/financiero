<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Formato;

use Modules\Contabilidad\Exogena\InvalidExogena;

/**
 * What Crear and Ver save of a format: which columns it shows, their limit
 * (Valor límite) and the column of each account.
 */
final readonly class ConfiguracionFormatoForm
{
    private const int MAX_LIMIT = 2_147_483_647;

    /**
     * @param  array<int, int>  $visible  the columns shown: id => limit
     * @param  array<string, int>  $assigned  lineKey() => column; an account without a column is not here
     */
    private function __construct(public string $format, public array $visible, public array $assigned)
    {
    }

    /**
     * @param  array<string, mixed>  $input  formato, columnas (JSON: [{id, valor}], only the shown ones) and cuentas (JSON: [{concepto, cuenta, columna}])
     *
     * @throws InvalidExogena with the first thing that fails
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $list = static function (string $key) use ($input, $text): array {
            $list = json_decode($text($input[$key] ?? null), true);

            return is_array($list) ? array_filter($list, is_array(...)) : [];
        };

        $format = $text($input['formato'] ?? null);
        if ($format === '') {
            throw new InvalidExogena('Escoja el formato.');
        }

        $visible = [];
        foreach ($list('columnas') as $column) {
            $limit = $text($column['valor'] ?? null);
            if (! ctype_digit($limit === '' ? '0' : $limit) || (float) $limit > self::MAX_LIMIT) {
                throw new InvalidExogena('El valor límite debe ser un número entero, sin decimales ni signo.');
            }
            $visible[(int) $text($column['id'] ?? null)] = (int) $limit;
        }

        $assigned = [];
        foreach ($list('cuentas') as $line) {
            $column = (int) $text($line['columna'] ?? null);
            if ($column === 0) {
                continue;
            }
            if (! isset($visible[$column])) {
                throw new InvalidExogena('La cuenta '.$text($line['cuenta'] ?? null).' está en una columna que no es visible.');
            }
            $assigned[self::lineKey($text($line['concepto'] ?? null), $text($line['cuenta'] ?? null))] = $column;
        }

        return new self($format, $visible, $assigned);
    }

    public static function lineKey(string $concept, string $account): string
    {
        return "{$concept}|{$account}";
    }
}
