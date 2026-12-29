<?php

declare(strict_types=1);

namespace Modules\Contabilidad\DestinoCompra;

use Modules\Tesoreria\Tercero\TerceroRecord;
use App\Audit\AuditLog;
use App\Pagination;
use App\Query;
use mysqli;
use Throwable;

/**
 * The purchase destinations filed against budget commitments (RP): the
 * header (`ccpetdc`), its budget lines (`ccpetdc_detalle`), their additional
 * debit and credit accounts (`ccpetdc_cuentasadd`) and its withholdings
 * (`ccpetdc_retenciones`), as Radicar destino de compra lists, reads, files,
 * edits and annuls them. A line's `consvigencia` and an additional
 * account's `consvigencia` hold the filing's id, not the RP.
 */
final class DestinoCompraRepository
{
    /** `terceros.cedulanit` is unique, so it does not repeat a filing. */
    private const string THIRD_PARTY = ' LEFT JOIN terceros AS t ON dc.tercero = t.cedulanit';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * One page of the filings the search finds, newest code first. Every
     * value is text, as the legacy screen received it.
     *
     * @return array{rows: list<array{id: string, date: string, budget_commitment: string, fiscal_year: string, contract: string, third_party: string, third_party_name: string, purpose: string, value: string, status: string}>, pagination: Pagination}
     */
    public function search(DestinoCompraSearch $search): array
    {
        ['sql' => $conditions, 'parameters' => $parameters] = $search->conditionsWithStatus();
        $total = (int) (Query::select(
            $this->connection,
            "SELECT COUNT(*) AS total FROM ccpetdc AS dc".self::THIRD_PARTY." WHERE 1 = 1{$conditions}",
            $parameters,
        )[0]['total'] ?? 0);
        $pagination = new Pagination($total, $search->page, $search->perPage);
        $limit = $search->perPage === null ? '' : " LIMIT {$pagination->offset()}, {$search->perPage}";

        $rows = Query::select(
            $this->connection,
            'SELECT CAST(dc.id AS CHAR) AS id, dc.fecha, CAST(dc.consvigencia AS CHAR) AS rp, dc.vigencia, dc.contrato,
                    dc.tercero, '.TerceroRecord::nameSql('t')." AS nombre_tercero, dc.detalle,
                    CAST(dc.valor AS CHAR) AS valor, dc.estado
               FROM ccpetdc AS dc".self::THIRD_PARTY."
              WHERE 1 = 1{$conditions}
              ORDER BY dc.id DESC{$limit}",
            $parameters,
        );

        return ['rows' => array_map(self::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * How many filings there are in each status and what they add up to,
     * with the other filters.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(DestinoCompraSearch $search): array
    {
        ['sql' => $conditions, 'parameters' => $parameters] = $search->conditions();
        $rows = Query::select(
            $this->connection,
            'SELECT dc.estado, COUNT(*) AS total, SUM(dc.valor) AS valor
               FROM ccpetdc AS dc'.self::THIRD_PARTY."
              WHERE 1 = 1{$conditions}
              GROUP BY dc.estado",
            $parameters,
        );

        $totals = array_fill_keys(array_keys(DestinoCompraSearch::STATUS_NAMES), ['count' => 0, 'amount' => 0.0]);
        foreach ($rows as $row) {
            $totals[(string) $row['estado']] = ['count' => (int) $row['total'], 'amount' => round((float) $row['valor'], 2)];
        }

        return $totals;
    }

    /**
     * The filing's header, or null when there is none.
     *
     * @return array{id: string, budget_commitment: string, fiscal_year: string, status: string, date: string, third_party: string, value: string, contract: string, cdp: string, description: string}|null
     */
    public function find(int $id): ?array
    {
        $row = Query::select(
            $this->connection,
            'SELECT CAST(id AS CHAR) AS id, CAST(consvigencia AS CHAR) AS rp, vigencia, estado, fecha, tercero,
                    CAST(valor AS CHAR) AS valor, contrato, idcdp, detalle
               FROM ccpetdc WHERE id = ? LIMIT 1',
            [$id],
        )[0] ?? null;

        return $row === null ? null : [
            'id' => (string) $row['id'],
            'budget_commitment' => (string) $row['rp'],
            'fiscal_year' => (string) $row['vigencia'],
            'status' => (string) $row['estado'],
            'date' => (string) $row['fecha'],
            'third_party' => (string) $row['tercero'],
            'value' => (string) $row['valor'],
            'contract' => (string) $row['contrato'],
            'cdp' => (string) $row['idcdp'],
            'description' => (string) $row['detalle'],
        ];
    }

    /**
     * The filing as Ver shows it: its header with the third party's name,
     * the purpose of its CDP (its own description when the CDP has none) and
     * the contract registered for that CDP; its lines with every debit and
     * credit pair; and its active withholdings.
     *
     * @return array{header: array{id: string, budget_commitment: string, fiscal_year: string, status: string, date: string, contract: string, cdp: string, third_party: string, third_party_name: string|null, purpose: string, value: string, contract_record: string, secop_url: string}, lines: list<RubroRadicado>, withholdings: list<array{id: string, filing: string, withholding_id: string, resolved_withholding_id: string, code: string, percentage: string, value: string, name: string}>}|null
     */
    public function read(int $id, string $budgetChartVersion): ?array
    {
        $header = Query::select(
            $this->connection,
            'SELECT CAST(dc.id AS CHAR) AS id, CAST(dc.consvigencia AS CHAR) AS rp, dc.vigencia, dc.estado, dc.fecha, dc.contrato, dc.idcdp,
                    dc.tercero, '.TerceroRecord::nameSql('t')." AS nombre_tercero,
                    COALESCE(NULLIF(TRIM(cdp.objeto), ''), dc.detalle) AS objeto, CAST(dc.valor AS CHAR) AS valor,
                    CAST(COALESCE(rc.id, '') AS CHAR) AS id_registro_contrato, COALESCE(rc.secop_url, '') AS secop_url
               FROM ccpetdc AS dc
               LEFT JOIN terceros AS t ON dc.tercero = t.cedulanit
               LEFT JOIN ccpetcdp AS cdp
                    ON dc.idcdp = cdp.consvigencia AND dc.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
               LEFT JOIN ccp_registro_contrato AS rc
                    ON dc.idcdp = rc.cdp AND dc.vigencia = rc.vigencia AND rc.estado <> 'N'
              WHERE dc.id = ?
              LIMIT 1",
            [$id],
        )[0] ?? null;
        if ($header === null) {
            return null;
        }

        $sector = "COALESCE(NULLIF(det.sector, ''), SUBSTR(det.indicador_producto, 1, 2))";
        $rows = Query::select(
            $this->connection,
            "SELECT CAST(det.id AS CHAR) AS id, det.vigencia, CAST(det.consvigencia AS CHAR) AS consvigencia, det.cuenta,
                    det.productoservicio, det.fuente, CAST(det.valor AS CHAR) AS valor, det.estado, det.indicador_producto,
                    det.medio_pago, det.cod_vigenciag AS codigo_vigenciag, COALESCE(det.cod_politicap, '') AS codigo_politicap,
                    det.bpim, det.seccion_presupuestal, {$sector} AS codigo_sector, det.destino_compra, det.cuenta_debito,
                    det.cuenta_credito, det.contabiliza, ".Rubro::NAMES.'
               FROM ccpetdc_detalle AS det
               LEFT JOIN ccpet_vigenciadelgasto AS vg ON det.cod_vigenciag = vg.codigo '
                .Rubro::joins("{$sector} = sec.codigo").'
              WHERE det.consvigencia = ?
              GROUP BY det.id
              ORDER BY det.id ASC',
            [$budgetChartVersion, $id],
        );

        $lines = array_map(function (array $row) use ($id): RubroRadicado {
            $additional = Query::select(
                $this->connection,
                "SELECT cuenta_debito, cuenta_credito FROM ccpetdc_cuentasadd
                  WHERE id_detalle = ? AND consvigencia = ? AND estado = 'S'
                  ORDER BY id ASC",
                [$row['id'], $id],
            );

            return new RubroRadicado(
                (string) $row['id'],
                (string) $row['vigencia'],
                (string) $row['consvigencia'],
                Rubro::fromRow($row),
                (string) $row['destino_compra'],
                (string) $row['cuenta_debito'],
                $row['cuenta_credito'] === null ? null : (string) $row['cuenta_credito'],
                (string) $row['contabiliza'],
                [
                    ['debit' => (string) $row['cuenta_debito'], 'credit' => (string) ($row['cuenta_credito'] ?? '')],
                    ...array_map(fn (array $pair): array => ['debit' => (string) $pair['cuenta_debito'], 'credit' => (string) $pair['cuenta_credito']], $additional),
                ],
            );
        }, $rows);

        $withholdings = Query::select(
            $this->connection,
            "SELECT CAST(r.id AS CHAR) AS id, CAST(r.iddestino AS CHAR) AS iddestino, CAST(r.idretencion AS CHAR) AS idretencion,
                    CAST(COALESCE(tr.id, r.idretencion) AS CHAR) AS id_retencion, COALESCE(tr.codigo, '') AS codigo,
                    CAST(r.porcentaje AS CHAR) AS porcentaje, CAST(r.valor AS CHAR) AS valor, COALESCE(tr.nombre, '') AS nombre
               FROM ccpetdc_retenciones AS r
               LEFT JOIN tesoretenciones AS tr ON r.idretencion = tr.id
              WHERE r.iddestino = ? AND r.estado = 'S'
              ORDER BY r.id ASC",
            [$id],
        );

        return [
            'header' => [
                'id' => (string) $header['id'],
                'budget_commitment' => (string) $header['rp'],
                'fiscal_year' => (string) $header['vigencia'],
                'status' => (string) $header['estado'],
                'date' => (string) $header['fecha'],
                'contract' => (string) $header['contrato'],
                'cdp' => (string) $header['idcdp'],
                'third_party' => (string) $header['tercero'],
                'third_party_name' => $header['nombre_tercero'] === null ? null : (string) $header['nombre_tercero'],
                'purpose' => (string) $header['objeto'],
                'value' => (string) $header['valor'],
                'contract_record' => (string) $header['id_registro_contrato'],
                'secop_url' => (string) $header['secop_url'],
            ],
            'lines' => $lines,
            'withholdings' => array_map(fn (array $row): array => [
                'id' => (string) $row['id'],
                'filing' => (string) $row['iddestino'],
                'withholding_id' => (string) $row['idretencion'],
                'resolved_withholding_id' => (string) $row['id_retencion'],
                'code' => (string) $row['codigo'],
                'percentage' => (string) $row['porcentaje'],
                'value' => (string) $row['valor'],
                'name' => (string) $row['nombre'],
            ], $withholdings),
        ];
    }

    /**
     * Every filing id, in ascending order, for the arrows of Ver.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_map(
            fn (array $row): string => (string) $row['id'],
            Query::select($this->connection, 'SELECT CAST(id AS CHAR) AS id FROM ccpetdc ORDER BY ccpetdc.id ASC'),
        );
    }

    /**
     * Whether the RP of the fiscal year has a filing that is not annulled.
     */
    public function isFiled(int $budgetCommitment, string $fiscalYear): bool
    {
        return (bool) Query::select(
            $this->connection,
            "SELECT EXISTS(SELECT 1 FROM ccpetdc WHERE consvigencia = ? AND vigencia = ? AND estado <> 'N') AS radicado",
            [$budgetCommitment, $fiscalYear],
        )[0]['radicado'];
    }

    /**
     * Files the purchase destination of an RP: an active header (movement
     * 201) with the next id, one active line per budget line with the next
     * line id, the additional account pairs and the withholdings.
     *
     * @param  array{fiscal_year: string, budget_commitment: int, date: string, third_party: string, value: float, contract: string, cdp: int, description: string}  $header
     * @param  list<array{budget: Rubro, setting: ConfiguracionRubro}>  $lines
     * @param  list<Withholding>  $withholdings
     * @return int the filing's id
     */
    public function insert(array $header, array $lines, array $withholdings): int
    {
        $id = $this->nextId('ccpetdc');
        Query::execute(
            $this->connection,
            "INSERT INTO ccpetdc (id, vigencia, consvigencia, estado, fecha, tercero, valor, saldo, contrato, idcdp, tipo_mov, detalle, editable)
             VALUES (?, ?, ?, 'S', ?, ?, ?, 0, ?, ?, '201', ?, 0)",
            [$id, $header['fiscal_year'], $header['budget_commitment'], $header['date'], $header['third_party'],
                $header['value'], $header['contract'], $header['cdp'], $header['description']],
        );

        foreach ($lines as ['budget' => $budget, 'setting' => $setting]) {
            $lineId = $this->nextId('ccpetdc_detalle');
            Query::execute(
                $this->connection,
                "INSERT INTO ccpetdc_detalle (
                    id, vigencia, consvigencia, cuenta, productoservicio, fuente, tipo_mov, estado, indicador_producto,
                    cod_politicap, cod_vigenciag, valor, saldo, saldo_liberado, medio_pago, idrp, destino_compra, sector,
                    cuenta_debito, cuenta_credito, contabiliza, seccion_presupuestal, bpim
                 ) VALUES (?, ?, ?, ?, ?, ?, '201', 'S', ?, ?, ?, ?, 0, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$lineId, $header['fiscal_year'], $id, $budget->account, $budget->product, $budget->source,
                    $budget->productIndicator, $budget->publicPolicy, $budget->spendingPeriod, round((float) $budget->value, 2),
                    $budget->paymentMethod, $header['budget_commitment'], $setting->destination, $budget->sector,
                    $setting->firstDebit(), $setting->firstCredit(), $setting->postingFlag(), $budget->storedBudgetSection(), $budget->bpin],
            );
            $this->insertAdditionalAccounts($lineId, $id, $header['fiscal_year'], $setting);
        }

        $this->insertWithholdings($id, $withholdings);

        return $id;
    }

    /**
     * Changes what the user sets on each line (destination, debit and credit
     * accounts, posting) and replaces the additional account pairs and the
     * withholdings of the filing. The budget data of the lines stays.
     *
     * @param  list<ConfiguracionRubro>  $settings  one per filed line, by its id
     * @param  list<Withholding>  $withholdings
     */
    public function update(int $id, string $fiscalYear, array $settings, array $withholdings): void
    {
        Query::execute($this->connection, 'DELETE FROM ccpetdc_cuentasadd WHERE consvigencia = ?', [$id]);
        foreach ($settings as $setting) {
            Query::execute(
                $this->connection,
                'UPDATE ccpetdc_detalle SET destino_compra = ?, cuenta_debito = ?, cuenta_credito = ?, contabiliza = ?
                  WHERE id = ? AND consvigencia = ?',
                [$setting->destination, $setting->firstDebit(), $setting->firstCredit(), $setting->postingFlag(), $setting->lineId, $id],
            );
            $this->insertAdditionalAccounts((int) $setting->lineId, $id, $fiscalYear, $setting);
        }

        Query::execute($this->connection, 'DELETE FROM ccpetdc_retenciones WHERE iddestino = ?', [$id]);
        $this->insertWithholdings($id, $withholdings);
    }

    /**
     * Annuls the filing, its lines, its additional accounts and its
     * withholdings.
     */
    public function annul(int $id): void
    {
        Query::execute($this->connection, "UPDATE ccpetdc SET estado = 'N' WHERE id = ?", [$id]);
        Query::execute($this->connection, "UPDATE ccpetdc_detalle SET estado = 'N' WHERE consvigencia = ?", [$id]);
        Query::execute($this->connection, "UPDATE ccpetdc_cuentasadd SET estado = 'N' WHERE consvigencia = ?", [$id]);
        Query::execute($this->connection, "UPDATE ccpetdc_retenciones SET estado = 'N' WHERE iddestino = ?", [$id]);
    }

    /**
     * Runs $work in a transaction. It returns its result and the audit entry
     * to log with it, or null; neither the change nor the entry is kept
     * without the other.
     *
     * @template T
     *
     * @param  callable(): array{0: T, 1: \App\Audit\AuditEntry|null}  $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        $this->connection->begin_transaction();
        try {
            [$result, $entry] = $work();
            if ($entry !== null) {
                (new AuditLog($this->connection))->record($entry);
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $result;
    }

    private function insertAdditionalAccounts(int $lineId, int $filing, string $fiscalYear, ConfiguracionRubro $setting): void
    {
        foreach ($setting->additionalAccounts() as $pair) {
            Query::execute(
                $this->connection,
                "INSERT INTO ccpetdc_cuentasadd (id_detalle, consvigencia, vigencia, cuenta_debito, cuenta_credito, estado)
                 VALUES (?, ?, ?, ?, ?, 'S')",
                [$lineId, $filing, $fiscalYear, $pair['debit'], $pair['credit']],
            );
        }
    }

    /**
     * @param  list<Withholding>  $withholdings
     */
    private function insertWithholdings(int $filing, array $withholdings): void
    {
        foreach ($withholdings as $withholding) {
            Query::execute(
                $this->connection,
                "INSERT INTO ccpetdc_retenciones (id, iddestino, idretencion, porcentaje, valor, estado) VALUES (?, ?, ?, ?, ?, 'S')",
                [$this->nextId('ccpetdc_retenciones'), $filing, $withholding->id, $withholding->percentage, $withholding->value],
            );
        }
    }

    /**
     * The next id of a table numbered by MAX(id) + 1, as the legacy screen
     * numbered them.
     */
    private function nextId(string $table): int
    {
        return (int) Query::select($this->connection, "SELECT IFNULL(MAX(id), 0) + 1 AS siguiente FROM {$table}")[0]['siguiente'];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{id: string, date: string, budget_commitment: string, fiscal_year: string, contract: string, third_party: string, third_party_name: string, purpose: string, value: string, status: string}
     */
    private static function fromRow(array $row): array
    {
        return [
            'id' => (string) $row['id'],
            'date' => (string) $row['fecha'],
            'budget_commitment' => (string) $row['rp'],
            'fiscal_year' => (string) $row['vigencia'],
            'contract' => (string) $row['contrato'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => (string) ($row['nombre_tercero'] ?? ''),
            'purpose' => (string) $row['detalle'],
            'value' => (string) $row['valor'],
            'status' => (string) $row['estado'],
        ];
    }
}
