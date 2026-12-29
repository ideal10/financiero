<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\Reciprocas;

use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\CentrosAjenos;
use Modules\Contabilidad\Chip\PlanCuentas;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;

/**
 * CGN2005_002 Operaciones recíprocas, in the two variants the legacy screens
 * had (cont-reciproca.php and cont-reciprocaAcumuladas.php), whose code and
 * quirks are kept as they ran on PHP 8:
 *
 * - "Automáticas" adds up each reciprocal account (`cuentasreciprocas`) for
 *   its third party, the NIT of `ccpet_chip`; "Acumuladas" ignores the third
 *   party, so the same account balance counts once per reciprocal entry;
 * - each query keeps only its first row;
 * - an entry with a value typed in the catalog shows that value;
 * - the roll-up reads levels before the first one, which PHP 7 read as empty
 *   text and PHP 8 reads as the whole account: the detail accounts are added
 *   three times ("Automáticas") or repeated ("Acumuladas").
 */
final readonly class ReciprocasCalculator
{
    /** Classes whose balance turns its sign, unless it was typed. */
    private const array CHIP_CLASSES = ['2', '3', '4', '9'];

    private const array NOT_CURRENT_CLASSES = ['3', '4', '5', '6', '7', '8', '9'];

    private const array NOT_CURRENT_GROUPS = ['16', '17', '18', '27'];

    private const string HISTORY_EXCLUDED = '100,101,103,104,102,7,19';

    public function __construct(private Connection $db, private RedContable $network, private bool $isAccumulated)
    {
    }

    /**
     * @return array{data: list<array{comprobante: string, nombre: string, tercero: string, saldo: int|float, saldo_chip: int|float, tipo: int}>, total: int}
     */
    public function calculate(RangoChip $range): array
    {
        /* The positions of the levels as the database returns them; the report's rows are the level before the last. */
        $levels = $this->db->table('nivelesctas')->where('estado', 'S')->orderBy('id_nivel')->pluck('posiciones')->map(strval(...))->all();
        if (count($levels) < 2) {
            return ['data' => [], 'total' => 0];
        }
        $digits = (int) $levels[count($levels) - 2];
        ['movements' => $withoutValue, 'typed' => $typed] = $this->reciprocals();

        $rows = $this->movements($digits, $range, $withoutValue);
        foreach ($typed as $entry) {
            $rows[] = $entry + ['comprobante' => (string) $entry['cuenta'], 'saldo' => $entry['valor']];
        }
        $rows = $this->isAccumulated ? self::repeatedLevels($rows, $levels, $digits) : self::addedLevels($rows, $levels, $digits);

        return $this->ordered($rows, $digits);
    }

    /**
     * The reciprocal accounts, one per account and third party: those with a
     * typed value, and those whose value comes from the vouchers.
     *
     * @return array{movements: list<array<string, mixed>>, typed: list<array<string, mixed>>}
     */
    private function reciprocals(): array
    {
        $sql = $this->isAccumulated
            ? "SELECT DISTINCT cuenta, tercero, sum(valor) as valor FROM cuentasreciprocas WHERE estado = 'S' GROUP BY cuenta, tercero ORDER BY cuenta"
            : "SELECT DISTINCT cuenta, tercero, sum(valor) as valor, SUBSTRING_INDEX(cc.nit, ':', 1) as nit FROM cuentasreciprocas INNER JOIN ccpet_chip cc ON tercero = cc.codigo WHERE estado = 'S' GROUP BY cuenta, tercero ORDER BY cuenta";

        $movements = [];
        $typed = [];
        foreach ($this->db->select($sql) as $row) {
            $row = (array) $row;
            $hasValue = $row['valor'] != 0;
            $row['reciproca'] = $hasValue ? 1 : 0;
            if ($hasValue) {
                $typed[] = $row;
            } else {
                $movements[] = $row;
            }
        }

        return ['movements' => $movements, 'typed' => $typed];
    }

    /**
     * The opening balance and the movements since 2018 of each reciprocal
     * account, added up across the databases by account (and third party).
     *
     * @param  list<array<string, mixed>>  $reciprocals
     * @return list<array<string, mixed>>
     */
    private function movements(int $digits, RangoChip $range, array $reciprocals): array
    {
        $centres = CentrosAjenos::of($this->db);
        /* The legacy wrote the codes unquoted, so the database compared them as numbers. */
        $foreign = $centres === [] ? '' : 'AND comprobante_det.centrocosto NOT IN ('.implode(',', array_fill(0, count($centres), 'CAST(? AS DECIMAL(20,0))')).')';

        $found = [];
        foreach ($reciprocals as $reciprocal) {
            $filters = ['comprobante_det.cuenta LIKE ?'];
            $params = [$reciprocal['cuenta'].'%'];
            if (! $this->isAccumulated) {
                $filters[] = 'comprobante_det.tercero LIKE ?';
                $params[] = $reciprocal['nit'].'%';
            }
            $account = "SUBSTR(comprobante_det.cuenta,1,{$digits})";
            $group = $this->isAccumulated ? $account : $account.', comprobante_det.tercero';
            $sql = fn (string $types): string => "SELECT {$account} as comprobante, COALESCE((sum(comprobante_det.valdebito) - sum(comprobante_det.valcredito)),0) as saldo"
                .' FROM comprobante_det RIGHT JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo'
                .' WHERE comprobante_cab.estado = 1 AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0) '
                .$types.' AND '.implode(' AND ', $filters)." {$foreign} GROUP BY {$group} ORDER BY comprobante_det.cuenta";
            /* [query, its parameters]: the opening, then the movements. */
            $queries = [[$sql('AND comprobante_det.tipo_comp = 102'), [...$params, ...$centres]]];
            if ($range->to() >= RangoChip::HISTORY_FROM) {
                $queries[] = [
                    $sql('AND comprobante_det.tipo_comp NOT IN('.self::HISTORY_EXCLUDED.') AND comprobante_cab.fecha BETWEEN ? AND ?'),
                    [RangoChip::HISTORY_FROM, $range->to(), ...$params, ...$centres],
                ];
            } else {
                $queries[] = [
                    "SELECT {$account} as comprobante, COALESCE((sum(comprobante_det.valdebito) - sum(comprobante_det.valcredito)),0) as saldo"
                    .' FROM comprobante_det RIGHT JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo'
                    .' WHERE comprobante_cab.estado = 1 AND (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0) AND comprobante_cab.fecha BETWEEN ? AND ?'
                    .' AND comprobante_det.tipo_comp NOT IN(7,100,102,101,103,19,104) AND '.implode(' AND ', $filters)." GROUP BY {$account} ORDER BY comprobante_det.cuenta",
                    [$range->from(), $range->to(), ...$params],
                ];
            }

            foreach ($this->network->connections() as $connection) {
                foreach ($queries as [$query, $bound]) {
                    $row = RedContable::result($connection, $query, $bound)->fetch_assoc();
                    if ($row !== null) {
                        $found[] = ['comprobante' => $row['comprobante'], 'saldo' => $row['saldo'], 'tercero' => $reciprocal['tercero']];
                    }
                }
            }
        }

        $rows = [];
        foreach ($found as $data) {
            foreach ($rows as $index => $existing) {
                if ($data['comprobante'] == $existing['comprobante'] && ($this->isAccumulated || $data['tercero'] == $existing['tercero'])) {
                    $rows[$index]['saldo'] += $data['saldo'];

                    continue 2;
                }
            }
            $rows[] = $data;
        }

        return $rows;
    }

    /**
     * The length PHP 8 cuts an account to for the pass $i: the level two
     * before it, and the whole account when there is none.
     *
     * @param  list<string>  $levels
     */
    private static function prefix(string $account, array $levels, int $i): string
    {
        return substr($account, 0, $i >= 2 ? (int) $levels[$i - 2] : null);
    }

    /**
     * "Automáticas": each pass adds every row into its prefix.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $levels
     * @return list<array<string, mixed>>
     */
    private static function addedLevels(array $rows, array $levels, int $digits): array
    {
        $result = [];
        for ($i = 0; $i < $digits; $i++) {
            foreach ($rows as $data) {
                $data['comprobante'] = (string) $data['comprobante'];
                if (strlen($data['comprobante']) < $digits) {
                    $data['tercero'] = '';
                }
                if (! ($data['comprobante'] >= ($i >= 1 ? $levels[$i - 1] ?? null : null))) {
                    continue;
                }
                $prefix = self::prefix($data['comprobante'], $levels, $i);
                if ($prefix === '') {
                    continue;
                }
                foreach ($result as $k => $existing) {
                    if ($prefix == $existing['comprobante']
                        && (strlen($prefix) < 6 || (strlen($prefix) === 6 && $data['tercero'] == $existing['tercero']))) {
                        $result[$k]['saldo'] += $data['saldo'];

                        continue 2;
                    }
                }
                $data['comprobante'] = $prefix;
                $result[] = $data;
            }
        }

        return $result;
    }

    /**
     * "Acumuladas": each pass appends the parent of every row and the rows of
     * its prefix and third party, without adding them.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $levels
     * @return list<array<string, mixed>>
     */
    private static function repeatedLevels(array $rows, array $levels, int $digits): array
    {
        $result = [];
        for ($i = 0; $i < $digits; $i++) {
            foreach ($rows as $data) {
                $data['comprobante'] = (string) $data['comprobante'];
                if (strlen($data['comprobante']) < $digits) {
                    $data['tercero'] = '';
                }
                if (! ($data['comprobante'] >= ($i >= 1 ? $levels[$i - 1] ?? null : null))) {
                    continue;
                }
                $prefix = self::prefix($data['comprobante'], $levels, $i);
                if ($prefix === '') {
                    continue;
                }
                if (strlen($prefix) < $digits) {
                    $data['comprobante'] = $prefix;
                    $result[] = $data;
                }
                foreach ($rows as $other) {
                    if ($other['comprobante'] == $prefix && $data['tercero'] == $other['tercero']) {
                        $result[] = $other;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * The rows by account, with their name, sign and current / not current
     * split, without the zero ones, and the total of the detail ones.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{data: list<array{comprobante: string, nombre: string, tercero: string, saldo: int|float, saldo_chip: int|float, tipo: int}>, total: int}
     */
    private function ordered(array $rows, int $digits): array
    {
        $plan = new PlanCuentas($this->db);
        $accounts = array_map(static fn (array $row): string => (string) $row['comprobante'], $rows);
        usort($accounts, strcmp(...));

        $data = [];
        $added = [];
        $total = 0;
        foreach (array_unique($accounts) as $account) {
            $length = strlen($account);
            /* "Acumuladas" lists the detail accounts only, taking every row under them. */
            if ($this->isAccumulated && $length !== $digits) {
                continue;
            }
            foreach ($rows as $row) {
                if ($this->isAccumulated ? substr((string) $row['comprobante'], 0, $length) != $account : $row['comprobante'] != $account) {
                    continue;
                }
                $balance = round($row['saldo'], 2);
                $chip = $balance;
                if (in_array($account[0], self::CHIP_CLASSES, true) && ($row['reciproca'] ?? 0) == 0) {
                    $chip = $balance * -1;
                }
                $isNotCurrent = in_array($account[0], self::NOT_CURRENT_CLASSES, true) || in_array(substr($account, 0, 2), self::NOT_CURRENT_GROUPS, true);
                if ($length >= $digits) {
                    $total += $balance;
                }
                $name = $plan->name($account);
                $line = [
                    'comprobante' => $account,
                    'nombre' => $name !== '' ? strtoupper($name) : (string) ($row['nombre'] ?? ''),
                    'tercero' => (string) $row['tercero'],
                    'saldo' => abs($balance),
                    'saldo_chip' => $chip,
                    'tipo' => $isNotCurrent ? 1 : 0,
                ];
                /* A parent shows once; the legacy lists nothing longer than the detail. */
                if (! $this->isAccumulated && $length < $digits) {
                    if (! isset($added[$account])) {
                        $data[] = $line;
                        $added[$account] = true;
                    }
                } elseif ($length === $digits) {
                    $data[] = $line;
                }
            }
        }

        return [
            'data' => array_values(array_filter($data, static fn (array $line): bool => $line['saldo'] > 0)),
            'total' => (int) abs($total),
        ];
    }
}
