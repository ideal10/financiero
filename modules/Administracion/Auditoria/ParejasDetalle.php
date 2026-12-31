<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Qué línea de después es la misma que una de antes, con lo único que guarda
 * Auditoría: el nombre de cada columna y sus celdas. Las columnas de valores
 * (VALUES) pueden cambiar; todas las demás identifican la línea, también las
 * que no se conocen. Si lo que identifica se repite entre las que cambiaron,
 * no empareja: quedan como eliminada y agregada.
 */
final readonly class ParejasDetalle
{
    /** Además de las que empiezan por "valor" o "cantidad". Sin mayúsculas ni tildes. */
    private const array VALUES = [
        'subtotal', 'retenciones', 'neto', 'porcentaje', 'debito', 'credito', 'ingreso/credito', 'gasto/contracredito',
        'inicial', 'adicion', 'reduccion', 'contracredito', 'linea base', 'programacion por ano',
        // Firmas pdf: al mismo firmante le cambian las fechas, el cargo o el orden.
        'firma desde', 'firma hasta', 'cargo del firmante', 'orden de firma',
    ];

    /** Puede cambiar en la misma línea, pero solo se acepta si es lo único que cambió. */
    private const array COST_CENTER = ['centro de costo', 'cc'];

    /** La primera celda de las líneas que salen del comprobante contable. */
    private const array VOUCHER_SIDES = ['Débito', 'Crédito'];

    /**
     * @param  list<int>  $identity  columnas que identifican, desde 0
     * @param  list<int>  $values
     * @param  list<int>  $costCenter
     * @param  list<int>  $codes  las de $identity que bastan para saber qué es: ni el tipo ni el centro de costo
     */
    private function __construct(
        private int $columns,
        private array $identity,
        private array $values,
        private array $costCenter,
        private array $codes,
    ) {
    }

    /**
     * @param  list<string>  $columns
     */
    public static function of(array $columns): self
    {
        $identity = $values = $costCenter = $codes = [];
        foreach ($columns as $i => $column) {
            $name = trim(AuditoriaRepository::folded($column));
            if (str_starts_with($name, 'valor') || str_starts_with($name, 'cantidad') || in_array($name, self::VALUES, true)) {
                $values[] = $i;

                continue;
            }
            $identity[] = $i;
            if (in_array($name, self::COST_CENTER, true)) {
                $costCenter[] = $i;
            } elseif ($name !== 'tipo') {
                $codes[] = $i;
            }
        }

        return new self(count($columns), $identity, $values, $costCenter, $codes);
    }

    /**
     * @param  array<int, list<string>>  $before  solo las líneas que cambiaron
     * @param  array<int, list<string>>  $after
     * @return array<int, int> índice de antes => índice de después
     */
    public function find(array $before, array $after): array
    {
        if ($this->values === []) {
            return [];
        }
        $isVoucher = static fn (array $row): bool => in_array($row[0], self::VOUCHER_SIDES, true);
        $isMain = static fn (array $row): bool => ! $isVoucher($row);
        $mainLines = [count(array_filter($before, $isMain)), count(array_filter($after, $isMain))];
        $before = array_filter($before, $this->isIdentified(...));
        $after = array_filter($after, $this->isIdentified(...));
        $lines = [array_filter($before, $isMain), array_filter($after, $isMain)];
        $voucher = [array_filter($before, $isVoucher), array_filter($after, $isVoucher)];

        $pairs = $this->unique(...$lines);
        // El comprobante repite la cuenta en cada línea: su pareja es la que cambió de valor igual que una línea ya emparejada.
        $moves = [];
        foreach ($pairs as $i => $j) {
            $move = $this->move($before[$i], $after[$j]);
            $moves[$move] = ($moves[$move] ?? 0) + 1;
        }
        $voucherPairs = $this->moved(...$voucher, moves: $moves);
        if ($mainLines === [count($pairs), count($pairs)] && count($pairs) < 2) {
            // Si no cambió nada más que esa línea, lo que queda del comprobante no puede ser de otra.
            $voucherPairs += $this->unique(array_diff_key($voucher[0], $voucherPairs), array_diff_key($voucher[1], array_flip($voucherPairs)));
        }

        return $pairs + $voucherPairs;
    }

    /**
     * Las que tienen una clave que no se repite ni antes ni después.
     *
     * @param  array<int, list<string>>  $before
     * @param  array<int, list<string>>  $after
     * @param  callable(list<string>): string  $key
     * @return array<int, int>
     */
    public static function byUniqueKey(array $before, array $after, callable $key): array
    {
        $old = array_map($key, $before);
        $new = array_map($key, $after);
        $pairs = [];
        foreach ($old as $i => $value) {
            $found = array_keys($new, $value, true);
            if (count($found) === 1 && count(array_keys($old, $value, true)) === 1) {
                $pairs[$i] = $found[0];
            }
        }

        return $pairs;
    }

    /**
     * @param  array<int, list<string>>  $before
     * @param  array<int, list<string>>  $after
     * @return array<int, int>
     */
    private function unique(array $before, array $after): array
    {
        $pairs = self::byUniqueKey($before, $after, fn (array $row): string => $this->text($row, $this->identity));
        if ($this->costCenter !== []) {
            $rest = array_diff($this->identity, $this->costCenter);
            $pairs += self::byUniqueKey(
                array_diff_key($before, $pairs),
                array_diff_key($after, array_flip($pairs)),
                fn (array $row): string => $this->text($row, [...$rest, ...$this->values]),
            );
        }

        return $pairs;
    }

    /**
     * @param  array<int, list<string>>  $before
     * @param  array<int, list<string>>  $after
     * @param  array<string, int>  $moves  cuántas líneas emparejadas cambiaron así
     * @return array<int, int>
     */
    private function moved(array $before, array $after, array $moves): array
    {
        $candidates = [];
        foreach ($before as $i => $old) {
            foreach ($after as $j => $new) {
                if ($this->text($old, $this->identity) === $this->text($new, $this->identity) && isset($moves[$this->move($old, $new)])) {
                    $candidates[$i][] = $j;
                }
            }
        }
        $used = array_count_values(array_merge(...array_values($candidates)));

        $pairs = $bySide = [];
        foreach ($candidates as $i => $found) {
            $bySide[$before[$i][0].$this->move($before[$i], $after[$found[0]])][] = $i;
            if (count($found) === 1 && $used[$found[0]] === 1) {
                $pairs[$i] = $found[0];
            }
        }
        foreach ($bySide as $lines) {
            // Más débitos (o créditos) que líneas con ese cambio: alguno es de una línea agregada o eliminada.
            if (count($lines) > $moves[$this->move($before[$lines[0]], $after[$candidates[$lines[0]][0]])]) {
                $pairs = array_diff_key($pairs, array_flip($lines));
            }
        }

        return $pairs;
    }

    /**
     * Si la línea trae una celda por columna y dice de qué es: un "|" escrito
     * por el usuario corre las celdas.
     *
     * @param  list<string>  $row
     */
    private function isIdentified(array $row): bool
    {
        return count($row) === $this->columns
            && array_any($this->codes, static fn (int $i): bool => ! in_array($row[$i], ['', '-'], true));
    }

    /**
     * @param  list<string>  $before
     * @param  list<string>  $after
     */
    private function move(array $before, array $after): string
    {
        $columns = [...$this->costCenter, ...$this->values];

        return $this->text($before, $columns).'→'.$this->text($after, $columns);
    }

    /**
     * @param  list<string>  $row
     * @param  array<int>  $columns
     */
    private function text(array $row, array $columns): string
    {
        return implode('|', array_map(static fn (int $i): string => $row[$i] ?? '', $columns));
    }
}
