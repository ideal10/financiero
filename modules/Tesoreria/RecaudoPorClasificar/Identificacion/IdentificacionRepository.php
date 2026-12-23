<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use mysqli;

/**
 * Reads what the identification screens read: the collections waiting to be
 * identified (teso-sinidentificar-ventana.php), the collection picked
 * (teso-identificar.php) and the saved identifications
 * (teso-buscaidentificar.php, teso-editaidentificar.php).
 */
final class IdentificacionRepository
{
    /** Cuántos recaudos trae la ventana de búsqueda como máximo. */
    public const int SEARCH_LIMIT = 200;

    /** El nombre de `terceros` (alias t), con sus partes en el orden de LegacyNames. */
    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    private readonly LegacyNames $names;

    private readonly RecaudoCatalog $catalog;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
        $this->catalog = new RecaudoCatalog($connection);
    }

    /**
     * Los recaudos por identificar (estado S y sin un ingreso identificado
     * activo), del más nuevo al más viejo y hasta SEARCH_LIMIT.
     *
     * @param  string  $term  el número, o parte del concepto o del contribuyente (documento o nombre)
     * @return list<array{number: string, date: string, fiscal_year: string, concept: string, third_party: string, third_party_name: string, value: float}>
     */
    public function pending(string $term = ''): array
    {
        $condition = '';
        $parameters = [];
        if ($term !== '') {
            $like = addcslashes($term, '%_\\').'%';
            $condition = " AND (id_recaudo LIKE ? OR concepto LIKE ? OR tercero LIKE ? OR EXISTS (SELECT 1 FROM terceros t WHERE t.cedulanit = tercero AND ".self::THIRD_PARTY_NAME.' LIKE ?))';
            $parameters = [$like, '%'.$like, '%'.$like, '%'.$like];
        }

        return array_map(fn (array $row): array => [
            'number' => $this->number($row['id_recaudo']),
            'date' => (string) $row['fecha'],
            'fiscal_year' => (string) $row['vigencia'],
            'concept' => (string) $row['concepto'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
            'value' => (float) $row['valortotal'],
        ], Query::select(
            $this->connection,
            "SELECT id_recaudo, fecha, vigencia, concepto, tercero, CAST(valortotal AS CHAR) AS valortotal FROM tesosinidentificar
              WHERE estado = 'S' AND NOT EXISTS (SELECT 1 FROM tesoidentificar i WHERE i.idcomp = id_recaudo AND i.tipo_mov = '201' AND i.estado IN ('S', 'P'))".$condition.' ORDER BY id_recaudo DESC LIMIT '.self::SEARCH_LIMIT,
            $parameters,
        ));
    }

    /**
     * The collection as the Identificar page loaded it once it was picked,
     * or null when there is none with that number. As on that page:
     * - the taxpayer and the cost center are those of the collection's last
     *   row (its reversal when it has one);
     * - the lines are every row of `tesosinidentificar_det` of the number,
     *   whatever their movement and status;
     * - the voucher's bank account is the `cuenta` of the bank account whose
     *   number is the collection's (of any status, the last one when there
     *   are several), or the collection's own number when it has none;
     * - the holder, the number at the bank and the names are those of the
     *   active bank account (with a holder in `terceros`) of that `cuenta`.
     */
    public function collection(string $number): ?RecaudoPorIdentificar
    {
        $headers = Query::select(
            $this->connection,
            'SELECT id_recaudo, fecha, vigencia, ncuentaban, concepto, tercero, cc FROM tesosinidentificar WHERE id_recaudo = ? ORDER BY tipo_mov',
            [$number],
        );
        if ($headers === []) {
            return null;
        }
        $header = $headers[array_key_last($headers)];

        $accounts = Query::select(
            $this->connection,
            'SELECT TB2.cuenta FROM tesosinidentificar TB1, tesobancosctas TB2 WHERE TB2.ncuentaban = TB1.ncuentaban AND TB1.id_recaudo = ? ORDER BY TB1.tipo_mov, TB2.cuenta',
            [$number],
        );
        $bankAccount = $accounts === [] ? (string) $header['ncuentaban'] : (string) $accounts[array_key_last($accounts)]['cuenta'];

        $banks = Query::select(
            $this->connection,
            "SELECT TB2.tercero, TB2.ncuentaban, TB2.tipo, TB1.razonsocial, TB3.nombre
               FROM tesobancosctas TB2
               JOIN terceros TB1 ON TB1.cedulanit = TB2.tercero
               LEFT JOIN cuentasnicsp TB3 ON TB3.cuenta = TB2.cuenta
              WHERE TB2.estado = 'S' AND TB2.cuenta = ?
              ORDER BY TB2.cuenta",
            [$bankAccount],
        );
        $bank = $banks === [] ? [] : $banks[array_key_last($banks)];

        $costCenter = (string) $header['cc'];
        $thirdParty = (string) $header['tercero'];

        return new RecaudoPorIdentificar(
            $this->number($header['id_recaudo']),
            (string) $header['fecha'],
            (string) $header['vigencia'],
            (string) $header['concepto'],
            $thirdParty,
            $this->names->thirdParty($thirdParty),
            $costCenter,
            (string) (Query::select($this->connection, 'SELECT nombre FROM centrocosto WHERE id_cc = ? LIMIT 1', [$costCenter])[0]['nombre'] ?? ''),
            $bankAccount,
            (string) ($bank['ncuentaban'] ?? ''),
            (string) ($bank['tercero'] ?? ''),
            (string) ($bank['razonsocial'] ?? ''),
            (string) ($bank['nombre'] ?? ''),
            (string) ($bank['tipo'] ?? ''),
            array_map(fn (array $row): IdentificacionLine => new IdentificacionLine(
                (string) $row['ingreso'],
                $this->catalog->incomeName((string) $row['ingreso']),
                (string) $row['valor'],
            ), Query::select(
                $this->connection,
                'SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesosinidentificar_det WHERE id_recaudo = ? ORDER BY id_det',
                [$number],
            )),
        );
    }

    /**
     * Una página de los ingresos identificados, del más nuevo al más viejo,
     * con cuántos son y cuánto suman los activos. Un ingreso reversado sale
     * una vez, por su fila de creación (movimiento 201).
     *
     * @return array{rows: list<array{number: string, collection: string, date: string, concept: string, third_party: string, third_party_name: string, bank_account_number: string, value: float, status: string}>, total: int, amount: float}
     */
    public function search(IdentificacionSearch $search): array
    {
        [$from, $parameters] = $this->filtered($search);
        $totals = Query::select($this->connection, "SELECT COUNT(*) AS total, CAST(SUM(CASE WHEN i.estado IN ('S', 'P') THEN i.valortotal ELSE 0 END) AS CHAR) AS amount {$from}", $parameters)[0];
        $limit = $search->perPage === null ? '' : ' LIMIT '.$search->perPage.' OFFSET '.(($search->page - 1) * $search->perPage);

        return [
            'rows' => array_map(fn (array $row): array => [
                'number' => (string) $row['id'],
                'collection' => (string) $row['idcomp'],
                'date' => (string) $row['fecha'],
                'concept' => (string) $row['concepto'],
                'third_party' => (string) $row['tercero'],
                'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
                'bank_account_number' => (string) $row['ncuentaban'],
                'value' => (float) $row['valortotal'],
                'status' => (string) $row['estado'],
            ], Query::select(
                $this->connection,
                "SELECT i.id, i.idcomp, i.fecha, i.concepto, i.tercero, i.ncuentaban, CAST(i.valortotal AS CHAR) AS valortotal, i.estado {$from} ORDER BY i.id DESC{$limit}",
                $parameters,
            )),
            'total' => (int) $totals['total'],
            'amount' => (float) ($totals['amount'] ?? 0),
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda. El afectado en presupuesto (P) cuenta como activo.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(IdentificacionSearch $search): array
    {
        [$from, $parameters] = $this->matching($search);
        $totals = array_fill_keys(array_keys(IdentificacionDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach (Query::select($this->connection, "SELECT IF(i.estado = 'P', 'S', i.estado) AS shown, COUNT(*) AS total, CAST(SUM(i.valortotal) AS CHAR) AS amount {$from} GROUP BY shown", $parameters) as $row) {
            $totals[(string) $row['shown']] = ['count' => (int) $row['total'], 'amount' => (float) $row['amount']];
        }

        return $totals;
    }

    /**
     * Las cuentas bancarias que tienen ingresos identificados, con el nombre de su banco, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return array_map(static fn (array $row): array => ['code' => (string) $row['ncuentaban'], 'name' => (string) ($row['nombre'] ?? '')], Query::select(
            $this->connection,
            "SELECT DISTINCT i.ncuentaban, (SELECT ".self::THIRD_PARTY_NAME." FROM tesobancosctas b JOIN terceros t ON t.cedulanit = b.tercero WHERE b.ncuentaban = i.ncuentaban LIMIT 1) AS nombre
               FROM tesoidentificar i WHERE i.tipo_mov = '201' AND i.ncuentaban <> '' ORDER BY i.ncuentaban",
        ));
    }

    /**
     * @return array{0: string, 1: list<string>} el FROM con su WHERE, y sus valores
     */
    private function filtered(IdentificacionSearch $search): array
    {
        [$from, $parameters] = $this->matching($search);

        return match ($search->number === null ? $search->status : '') {
            '' => [$from, $parameters],
            'S' => [$from." AND i.estado IN ('S', 'P')", $parameters],
            default => [$from.' AND i.estado = ?', [...$parameters, $search->status]],
        };
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     *
     * @return array{0: string, 1: list<string>} el FROM con su WHERE, y sus valores
     */
    private function matching(IdentificacionSearch $search): array
    {
        $from = "FROM tesoidentificar i WHERE i.tipo_mov = '201'";
        if ($search->number !== null) {
            return [$from.' AND i.id = ?', [(string) $search->number]];
        }
        $conditions = [];
        $parameters = [];
        foreach ([
            'i.fecha >= ?' => $search->isDateRangeApplied() ? $search->dateFrom : '',
            'i.fecha <= ?' => $search->isDateRangeApplied() ? $search->dateTo : '',
            'i.idcomp = ?' => (string) $search->collection,
            'ROUND(i.valortotal, 2) = ROUND(?, 2)' => (string) $search->value,
            'i.ncuentaban = ?' => $search->account,
        ] as $condition => $parameter) {
            if ($parameter !== '') {
                $conditions[] = $condition;
                $parameters[] = $parameter;
            }
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $matches = ['i.concepto LIKE ?', 'i.tercero LIKE ?', 'EXISTS (SELECT 1 FROM terceros t WHERE t.cedulanit = i.tercero AND '.self::THIRD_PARTY_NAME.' LIKE ?)'];
            array_push($parameters, $like, $like, $like);
            if (ctype_digit($search->text)) {
                array_push($matches, 'i.id = ?', 'i.idcomp = ?');
                array_push($parameters, $search->text, $search->text);
            }
            $conditions[] = '('.implode(' OR ', $matches).')';
        }

        return [implode(' AND ', [$from, ...$conditions]), $parameters];
    }

    /**
     * The identifications before and after this number, for the arrows of the
     * Ver screen, or null at either end.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT (SELECT MAX(id) FROM tesoidentificar WHERE tipo_mov = '201' AND id < ?) AS previous,
                    (SELECT MIN(id) FROM tesoidentificar WHERE tipo_mov = '201' AND id > ?) AS next",
            [$number, $number],
        )[0];

        return [
            'previous' => $row['previous'] === null ? null : (string) $row['previous'],
            'next' => $row['next'] === null ? null : (string) $row['next'],
        ];
    }

    /**
     * The identification as the Ver screen showed it, or null when it does
     * not exist. The bank is read from the active account with its number,
     * as the screen did.
     */
    public function find(string $number): ?IdentificacionDetail
    {
        $header = Query::select(
            $this->connection,
            "SELECT id, idcomp, fecha, vigencia, ncuentaban, concepto, tercero, cc, estado FROM tesoidentificar WHERE id = ? AND tipo_mov = '201' ORDER BY estado LIMIT 1",
            [$number],
        )[0] ?? null;
        if ($header === null) {
            return null;
        }

        $bank = Query::select(
            $this->connection,
            "SELECT TB3.nombre, TB2.cuenta FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
              WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta AND TB2.ncuentaban = ? LIMIT 1",
            [(string) $header['ncuentaban']],
        )[0] ?? [];

        $costCenter = (string) $header['cc'];
        $thirdParty = (string) $header['tercero'];

        $collection = Query::select($this->connection, 'SELECT fecha, estado FROM tesosinidentificar WHERE id_recaudo = ? ORDER BY tipo_mov LIMIT 1', [(string) $header['idcomp']])[0] ?? [];
        // Si hay varios con el número, cuenta el activo.
        $voucher = Query::select(
            $this->connection,
            "SELECT estado FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ? ORDER BY estado = '1' DESC LIMIT 1",
            [(string) IdentificacionRecorder::VOUCHER_TYPE, $number],
        )[0] ?? [];

        return new IdentificacionDetail(
            (string) $header['id'],
            (string) $header['idcomp'],
            (string) $header['fecha'],
            (string) $header['vigencia'],
            (string) $header['estado'],
            (string) $header['concepto'],
            $thirdParty,
            $this->names->thirdParty($thirdParty),
            $costCenter,
            (string) (Query::select($this->connection, 'SELECT nombre FROM centrocosto WHERE id_cc = ? LIMIT 1', [$costCenter])[0]['nombre'] ?? ''),
            (string) $header['ncuentaban'],
            (string) ($bank['nombre'] ?? ''),
            (string) ($bank['cuenta'] ?? ''),
            array_map(fn (array $row): array => [
                'code' => (string) $row['ingreso'],
                'name' => $this->catalog->incomeName((string) $row['ingreso']),
                'value' => (string) $row['valor'],
            ], Query::select(
                $this->connection,
                "SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesoidentificar_det WHERE id_identificar = ? AND tipo_mov = '201' ORDER BY id",
                [$number],
            )),
            $this->accountingEntries($number),
            (string) ($collection['fecha'] ?? ''),
            (string) ($collection['estado'] ?? ''),
            (string) ($voucher['estado'] ?? ''),
        );
    }

    /**
     * Las líneas del comprobante del ingreso, con el nombre de su cuenta.
     *
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    private function accountingEntries(string $number): array
    {
        return array_map(static fn (array $row): array => [
            'account' => (string) $row['cuenta'],
            'name' => (string) ($row['nombre'] ?? '') !== '' ? (string) $row['nombre'] : 'Cuenta no creada',
            'detail' => (string) $row['detalle'],
            'debit' => (float) $row['valdebito'],
            'credit' => (float) $row['valcredito'],
        ], Query::select(
            $this->connection,
            'SELECT c.cuenta, c.detalle, CAST(c.valdebito AS CHAR) AS valdebito, CAST(c.valcredito AS CHAR) AS valcredito,
                    (SELECT n.nombre FROM cuentasnicsp n WHERE n.cuenta = c.cuenta LIMIT 1) AS nombre
               FROM comprobante_det c WHERE c.tipo_comp = ? AND c.numerotipo = ? ORDER BY c.id_det',
            [(string) IdentificacionRecorder::VOUCHER_TYPE, $number],
        ));
    }

    /**
     * The FLOAT ids as the legacy screens printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
