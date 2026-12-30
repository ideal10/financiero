<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use App\Query;
use Modules\Contabilidad\LegacyNames;
use Modules\Presupuesto\Rp\LineaRp;
use mysqli;

/**
 * Lee un RP con lo que hace falta para obligarlo. Lo usan la pantalla y el
 * registrador (dentro de su transacción), por eso va en mysqli.
 *
 * El saldo de cada rubro se calcula con los documentos, no con la columna
 * `ccpetrp_detalle.saldo`, que la pantalla anterior dejaba mal cuando el RP
 * repetía una cuenta: lo registrado, menos las reversiones del RP, menos sus
 * obligaciones vigentes (S y P). Varias líneas del RP con el mismo rubro se
 * van gastando en orden.
 */
final readonly class RpObligableQuery
{
    private const string DEFAULT_COST_CENTER = '01';

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @param  int  $excluding  la obligación que se edita: su valor vuelve a estar disponible y sus cuentas se pueden conservar
     */
    public function find(int $number, string $year, int $excluding = 0): ?RpObligable
    {
        $row = $this->select(
            "SELECT consvigencia, vigencia, fecha, detalle, idcdp, vigenciacdp, contrato, tercero, valor
               FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' AND estado <> 'N' LIMIT 1",
            [$number, $year],
        )[0] ?? null;
        if ($row === null) {
            return null;
        }

        $filing = (int) ($this->select("SELECT id FROM ccpetdc WHERE vigencia = ? AND consvigencia = ? AND estado = 'S' ORDER BY id LIMIT 1", [$year, $number])[0]['id'] ?? 0);
        $thirdParty = $this->assignee($row) ?: (string) $row['tercero'];

        return new RpObligable(
            $number,
            $year,
            (string) $row['fecha'],
            (string) $row['detalle'],
            (string) $row['idcdp'],
            (string) $row['contrato'],
            $thirdParty,
            (new LegacyNames($this->connection))->thirdParty($thirdParty),
            (float) $row['valor'],
            $filing > 0,
            $this->select("SELECT 1 FROM hum_nom_cdp_rp WHERE rp = ? AND vigencia = ? AND estado NOT IN ('N', 'R') LIMIT 1", [$number, $year]) !== [],
            $this->lines($number, $year, $filing, $excluding),
            $this->withholdings($filing),
            $this->previous($number, $year, $excluding),
        );
    }

    /**
     * El saldo de cada línea del RP, por su id.
     *
     * @return array<int, array{line: LineaRp, key: string, account_key: string, balance: float}>
     */
    public function balances(int $number, string $year, int $excluding = 0): array
    {
        $spent = [];
        $add = static function (array $rows, string $account) use (&$spent): void {
            foreach ($rows as $row) {
                $key = RubroRp::key(['cuenta' => $row[$account]] + $row);
                $spent[$key] = ($spent[$key] ?? 0.0) + (float) $row['valor'];
            }
        };
        $add($this->select("SELECT * FROM ccpetrp_detalle WHERE consvigencia = ? AND vigencia = ? AND tipo_mov IN ('401', '402') AND valor > 0", [$number, $year]), 'cuenta');
        $add($this->select(
            "SELECT d.* FROM tesoordenpago o JOIN tesoordenpago_det d ON d.id_orden = o.id_orden AND d.tipo_mov = '201'
              WHERE o.id_rp = ? AND o.vigencia = ? AND o.tipo_mov = '201' AND o.estado IN ('S', 'P') AND o.id_orden <> ?",
            [$number, $year, $excluding],
        ), 'cuentap');

        $rows = $this->select("SELECT * FROM ccpetrp_detalle WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' AND valor > 0 ORDER BY id_cdpdetalle", [$number, $year]);
        $keys = array_map(RubroRp::key(...), $rows);
        $balances = [];
        foreach ($rows as $index => $row) {
            $key = $keys[$index];
            $value = (float) $row['valor'];
            $pending = $spent[$key] ?? 0.0;
            // La última del mismo rubro recibe lo que quede, aunque se haya obligado de más.
            $isLast = ! in_array($key, array_slice($keys, $index + 1), true);
            $used = $isLast ? $pending : min($value, $pending);
            $spent[$key] = $pending - $used;
            $line = LineaRp::fromRow($row);
            $balances[$line->id] = ['line' => $line, 'key' => $key, 'account_key' => RubroRp::accountKey($row), 'balance' => round($value - $used, 2)];
        }

        return $balances;
    }

    /**
     * @return list<RubroRp>
     */
    private function lines(int $number, string $year, int $filing, int $excluding): array
    {
        $accounts = $this->accounts($filing);
        $kept = [];
        foreach ($this->select("SELECT * FROM tesoordenpago_cuenta WHERE id_orden = ? AND tipo_mov = '201' ORDER BY id", [$excluding]) as $row) {
            $kept[RubroRp::accountKey(['cuenta' => $row['rubro']] + $row)][] = ['debit' => (string) $row['cuenta_deb'], 'credit' => (string) $row['cuenta_cred']];
        }

        $lines = [];
        $names = [];
        $costCenters = [];
        foreach ($this->balances($number, $year, $excluding) as ['line' => $line, 'key' => $key, 'account_key' => $accountKey, 'balance' => $balance]) {
            // Hay destinos de compra sin el detalle sectorial que sí tiene el RP.
            $filed = $accounts[$key] ?? $accounts[$accountKey] ?? ['pairs' => [], 'posted' => true];
            $pairs = [];
            foreach ([...$filed['pairs'], ...($kept[$accountKey] ?? [])] as $pair) {
                if ($pair['debit'] !== '' && $pair['credit'] !== '' && ! in_array($pair, $pairs, true)) {
                    $pairs[] = $pair;
                }
            }
            $lines[] = new RubroRp(
                $line,
                $balance,
                $names[$line->account] ??= $this->accountName($line->account),
                $costCenters[$line->budgetSection] ??= $this->costCenter($line->budgetSection),
                $pairs,
                $filed['posted'],
            );
        }

        return $lines;
    }

    /**
     * Las cuentas del destino de compra: la de cada rubro y las que se le
     * agregaron.
     *
     * @return array<string, array{pairs: list<array{debit: string, credit: string}>, posted: bool}> por RubroRp::key()
     */
    private function accounts(int $filing): array
    {
        $accounts = [];
        foreach ($this->select("SELECT * FROM ccpetdc_detalle WHERE consvigencia = ? AND (estado IS NULL OR estado <> 'N') ORDER BY id", [$filing]) as $row) {
            $key = RubroRp::key(['codigo_vigenciag' => $row['cod_vigenciag']] + $row);
            $accounts[$key] ??= ['pairs' => [], 'posted' => (string) $row['contabiliza'] !== 'N'];
            $added = $this->select("SELECT cuenta_debito, cuenta_credito FROM ccpetdc_cuentasadd WHERE id_detalle = ? AND (estado IS NULL OR estado <> 'N') ORDER BY id", [$row['id']]);
            foreach ([$row, ...$added] as $pair) {
                $accounts[$key]['pairs'][] = ['debit' => (string) $pair['cuenta_debito'], 'credit' => (string) $pair['cuenta_credito']];
            }
        }

        return $accounts;
    }

    /**
     * @return array<array-key, float>
     */
    private function withholdings(int $filing): array
    {
        $withholdings = [];
        foreach ($this->select("SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = ? AND (estado IS NULL OR estado <> 'N') ORDER BY id", [$filing]) as $row) {
            $withholdings[(string) (int) $row['idretencion']] = (float) $row['porcentaje'];
        }

        return $withholdings;
    }

    /**
     * Las obligaciones vigentes del RP y lo que falta por amortizar de cada una.
     *
     * @return list<array{order: int, date: string, third_party: string, third_party_name: string, value: float, available: float, is_advance: bool}>
     */
    private function previous(int $number, string $year, int $excluding): array
    {
        $names = new LegacyNames($this->connection);

        return array_map(static fn (array $row): array => [
            'order' => (int) $row['id_orden'],
            'date' => (string) $row['fecha'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $names->thirdParty((string) $row['tercero']),
            'value' => (float) $row['valor'],
            'available' => max(0.0, round((float) $row['valor'] - (float) $row['amortizado'], 2)),
            'is_advance' => $row['anticipo'] === 'S',
        ], $this->select(
            "SELECT o.id_orden, o.fecha, o.tercero, o.anticipo,
                    (SELECT COALESCE(SUM(d.valor), 0) FROM tesoordenpago_det d WHERE d.id_orden = o.id_orden AND d.tipo_mov = '201') AS valor,
                    (SELECT COALESCE(SUM(b.valor), 0) FROM tesoordenpago_bases b WHERE b.id_ordenbase = o.id_orden AND b.id_orden <> ?) AS amortizado
               FROM tesoordenpago o
              WHERE o.id_rp = ? AND o.vigencia = ? AND o.tipo_mov = '201' AND o.estado IN ('S', 'P') AND o.id_orden <> ?
              ORDER BY o.id_orden",
            [$excluding, $number, $year, $excluding],
        ));
    }

    /**
     * A quién se cedió el contrato del RP, si se cedió. Va por el CDP: el
     * número del contrato se repite entre vigencias.
     *
     * @param  array<string, mixed>  $rp
     */
    private function assignee(array $rp): string
    {
        return trim((string) ($this->select(
            "SELECT cesion_contrato FROM ccp_registro_contrato WHERE contrato = ? AND cdp = ? AND vigencia = ? AND estado <> 'N' AND cesion_contrato <> '' ORDER BY id DESC LIMIT 1",
            [$rp['contrato'], $rp['idcdp'], $rp['vigenciacdp']],
        )[0]['cesion_contrato'] ?? ''));
    }

    private function accountName(string $account): string
    {
        return (string) ($this->select("SELECT nombre FROM cuentasccpet WHERE codigo = ? OR CONCAT(codigo, '-', codigo_auxiliar) = ? ORDER BY version DESC LIMIT 1", [$account, $account])[0]['nombre'] ?? '');
    }

    /** Si la entidad maneja un solo centro de costo, es ese. */
    private function costCenter(string $section): string
    {
        $found = $this->select('SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp = ? ORDER BY id LIMIT 1', [$section])[0]['id_cc'] ?? null;
        if ($found !== null) {
            return (string) $found;
        }
        $all = $this->select('SELECT DISTINCT id_cc FROM centrocostos_seccionpresupuestal', []);

        return count($all) === 1 ? (string) $all[0]['id_cc'] : self::DEFAULT_COST_CENTER;
    }

    /**
     * @param  list<mixed>  $parameters
     * @return list<array<string, mixed>>
     */
    private function select(string $sql, array $parameters): array
    {
        return Query::select($this->connection, $sql, $parameters);
    }
}
