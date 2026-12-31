<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * El antes y el después de una operación, de lo que quedó guardado en
 * `auditoria.detalle`: del propio registro, si ya trae "antes → después"
 * (App\Audit\AuditDetail::changes()), o de dos fotos seguidas del documento.
 */
final readonly class ComparacionCambios
{
    private const string ARROW = ' → ';

    /** Un dato que esa vez no se guardó; no es lo mismo que guardado vacío. */
    private const string NOT_RECORDED = '(no se guardó)';

    private const string EMPTY = '(vacío)';

    /** La primera columna del comprobante contable: todas las líneas de antes y todas las de después. */
    private const string VERSION = 'Versión';

    /**
     * @param  list<array{campo: string, antes: string, despues: string, cambio: bool}>  $fields
     * @param  list<string>  $columns
     * @param  list<array{tipo: 'antes'|'despues'|'eliminada'|'agregada'|'igual', celdas: list<string>, cambian: list<int>}>  $lines  primero las que cambiaron; un "antes" va seguido de su "despues"
     */
    private function __construct(
        public array $fields,
        public array $columns,
        public array $lines,
    ) {
    }

    /** Si el detalle trae él mismo los cambios, y no una foto del documento. */
    public static function isRecordedIn(DetalleAuditoria $detail): bool
    {
        return in_array($detail->columns[0] ?? '', ['Cambio', self::VERSION], true)
            || array_any($detail->header, static fn (array $pair): bool => in_array($pair[0], ['Cambios', 'Nuevo estado'], true) || str_contains(self::value($pair), self::ARROW));
    }

    /**
     * @return self|null null si un dato trae más de una flecha: no se sabe dónde termina el antes
     */
    public static function recorded(DetalleAuditoria $detail): ?self
    {
        $fields = [];
        $previousStatus = null;
        foreach ($detail->header as $pair) {
            [$label, $value] = [$pair[0], self::value($pair)];
            $parts = explode(self::ARROW, $value);
            if (count($parts) > 2) {
                return null;
            }
            if ($label === 'Estado anterior') {
                $previousStatus = $value;
            } elseif ($label === 'Nuevo estado') {
                $fields[] = self::field('Estado', $previousStatus ?? self::NOT_RECORDED, $value, $previousStatus !== null);
            } elseif ($label !== 'Cambios') {
                $fields[] = self::field($label, $parts[0], $parts[1] ?? $value, isset($parts[1]));
            }
        }
        $oldMark = match ($detail->columns[0] ?? '') {
            'Cambio' => 'Eliminada',
            self::VERSION => 'Anterior',
            default => null,
        };
        if ($oldMark === null) {
            return new self($fields, $detail->columns, array_map(static fn (array $row): array => self::line('igual', $row), $detail->rows));
        }
        $columns = array_slice($detail->columns, 1);
        $lines = static fn (bool $old): array => array_map(
            static fn (array $row): array => array_slice($row, 1),
            array_values(array_filter($detail->rows, static fn (array $row): bool => ($row[0] === $oldMark) === $old)),
        );

        return new self($fields, $columns, self::compareLines($lines(true), $lines(false), $columns));
    }

    /**
     * @return self|null null si no son del mismo documento
     */
    public static function between(DetalleAuditoria $before, DetalleAuditoria $after, FuncionConFoto $function): ?self
    {
        $old = self::byLabel($before);
        $new = self::byLabel($after);
        foreach ($function->identity as $label) {
            if (trim($old[$label] ?? '') !== trim($new[$label] ?? '')) {
                return null;
            }
        }

        $fields = [];
        foreach ([...$new, ...array_diff_key($old, $new)] as $label => $_) {
            [$was, $is] = [trim($old[$label] ?? ''), trim($new[$label] ?? '')];
            if (in_array($label, $function->notRecorded, true) && ($was === '' || $is === '')) {
                if ($was !== $is) {
                    $fields[] = self::field($label, $was === '' ? self::NOT_RECORDED : $was, $is === '' ? self::NOT_RECORDED : $is, false);
                }
            } else {
                $fields[] = self::field($label, $was, $is, ! self::isSame($was, $is));
            }
        }

        return new self($fields, $after->columns, self::compareLines($before->rows, $after->rows, $after->columns, $function->lineKey));
    }

    /**
     * @return array{campos: list<array{campo: string, antes: string, despues: string, cambio: bool}>, columnas: list<string>, lineas: list<array{tipo: string, celdas: list<string>, cambian: list<int>}>, hay_cambios: bool}
     */
    public function toArray(): array
    {
        return [
            'campos' => $this->fields,
            'columnas' => $this->columns,
            'lineas' => $this->lines,
            'hay_cambios' => array_any($this->fields, static fn (array $field): bool => $field['cambio'])
                || array_any($this->lines, static fn (array $line): bool => $line['tipo'] !== 'igual'),
        ];
    }

    /**
     * Quita las líneas iguales, empareja las que quedan (ParejasDetalle y, en
     * una foto, además la clave de su función) y deja como eliminadas o
     * agregadas las que no tienen pareja segura.
     *
     * @param  list<list<string>>  $before
     * @param  list<list<string>>  $after
     * @param  list<string>  $columns
     * @param  int  $keyColumns  0 si la función no tiene una clave revisada
     * @return list<array{tipo: 'antes'|'despues'|'eliminada'|'agregada'|'igual', celdas: list<string>, cambian: list<int>}>
     */
    private static function compareLines(array $before, array $after, array $columns, int $keyColumns = 0): array
    {
        $before = array_map(self::trimmed(...), $before);
        $after = array_map(self::trimmed(...), $after);
        $same = [];
        foreach ($after as $i => $row) {
            $found = array_search($row, $before, true);
            if ($found !== false) {
                $same[] = self::line('igual', $row);
                unset($before[$found], $after[$i]);
            }
        }

        $pairs = ParejasDetalle::of($columns)->find($before, $after);
        if ($keyColumns > 0) {
            $pairs += ParejasDetalle::byUniqueKey(
                array_diff_key($before, $pairs),
                array_diff_key($after, array_flip($pairs)),
                static fn (array $row): string => implode('|', array_slice($row, 0, $keyColumns)),
            );
        }
        $changed = [];
        foreach ($before as $i => $row) {
            $pair = $pairs[$i] ?? null;
            if ($pair === null) {
                $changed[] = self::line('eliminada', $row);

                continue;
            }
            $cells = array_keys(array_diff_assoc($after[$pair], $row) + array_diff_assoc($row, $after[$pair]));
            $changed[] = self::line('antes', $row, $cells);
            $changed[] = self::line('despues', $after[$pair], $cells);
            unset($after[$pair]);
        }

        return [...$changed, ...array_map(static fn (array $row): array => self::line('agregada', $row), array_values($after)), ...$same];
    }

    /**
     * Las retenciones van por su id y no por su número de orden: quitar la
     * primera no cambia las demás.
     *
     * @return array<string, string> nombre => valor
     */
    private static function byLabel(DetalleAuditoria $detail): array
    {
        $fields = [];
        foreach ($detail->header as $pair) {
            $value = self::value($pair);
            $isWithholding = preg_match('/^Retención \d+$/u', $pair[0]) === 1 && preg_match('/\[ID: (\d+)\]/', $value, $id) === 1;
            $fields[$isWithholding ? "Retención (ID {$id[1]})" : $pair[0]] = $value;
        }

        return $fields;
    }

    /**
     * Un "|" escrito por el usuario partió el valor al leerlo: se vuelve a unir.
     *
     * @param  list<string>  $pair
     */
    private static function value(array $pair): string
    {
        return implode('|', array_slice($pair, 1));
    }

    /** "899999090-" es el mismo tercero que "899999090-MINISTERIO…": al crear, algunas pantallas no guardaron el nombre. */
    private static function isSame(string $before, string $after): bool
    {
        return $before === $after
            || (preg_match('/^\d+-$/', $before) === 1 && str_starts_with($after, $before))
            || (preg_match('/^\d+-$/', $after) === 1 && str_starts_with($before, $after));
    }

    /**
     * @return array{campo: string, antes: string, despues: string, cambio: bool}
     */
    private static function field(string $label, string $before, string $after, bool $changed): array
    {
        $shown = static fn (string $value): string => $changed && trim($value) === '' ? self::EMPTY : trim($value);

        return ['campo' => $label, 'antes' => $shown($before), 'despues' => $shown($after), 'cambio' => $changed];
    }

    /**
     * @param  list<string>  $cells
     * @param  list<int>  $changed  las celdas que cambiaron, contando desde 0
     * @return array{tipo: 'antes'|'despues'|'eliminada'|'agregada'|'igual', celdas: list<string>, cambian: list<int>}
     */
    private static function line(string $type, array $cells, array $changed = []): array
    {
        return ['tipo' => $type, 'celdas' => $cells, 'cambian' => $changed];
    }

    /**
     * @param  list<string>  $row
     * @return list<string>
     */
    private static function trimmed(array $row): array
    {
        return array_map(trim(...), $row);
    }
}
