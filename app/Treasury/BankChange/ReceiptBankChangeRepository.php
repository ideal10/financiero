<?php

declare(strict_types=1);

namespace App\Treasury\BankChange;

use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Pagination;
use App\Query;
use mysqli;
use Throwable;

/**
 * Reads and writes the bank changes of cash receipts: the receipt
 * (`tesoreciboscaja`), the bank lines of its accounting voucher
 * (`comprobante_det`, type 5) and the change log (`tesoreciboscaja_banco`).
 * Every value is a bound parameter.
 */
final class ReceiptBankChangeRepository
{
    /** The `comprobante_det.tipo_comp` of a cash receipt's voucher. */
    private const string VOUCHER_TYPE = '5';

    /**
     * The receipt's third party, kept on its settlement: a property tax
     * settlement, an industry and commerce one or another collection.
     */
    private const string THIRD_PARTY = "(CASE r.tipo
            WHEN '1' THEN (SELECT l.tercero FROM tesoliquidapredial AS l WHERE l.idpredial = r.id_recaudo LIMIT 1)
            WHEN '2' THEN (SELECT i.tercero FROM tesoindustria AS i WHERE i.id_industria = r.id_recaudo LIMIT 1)
            WHEN '3' THEN (SELECT c.tercero FROM tesorecaudos AS c WHERE c.id_recaudo = r.id_recaudo LIMIT 1)
        END)";

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The receipts matching the search, newest first, whatever their state
     * (as the legacy screen listed them).
     *
     * @return array{rows: list<ReceiptSummary>, pagination: Pagination}
     */
    public function receipts(BankChangeSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', r.id_recibos, r.descripcion)");
        $from = "FROM tesoreciboscaja AS r WHERE r.estado <> ''{$where}";

        $pagination = new Pagination($this->count($from, $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT p.*, '.$this->thirdPartyName('p.tercero')." AS nombre_tercero
               FROM (SELECT r.id_recibos, r.id_recaudo, r.tipo, r.fecha, r.valor, r.descripcion, r.estado, ".self::THIRD_PARTY." AS tercero
                       {$from}
                      ORDER BY r.id_recibos DESC".$this->limit($pagination).') AS p
              ORDER BY p.id_recibos DESC',
            $parameters,
        );

        return ['rows' => array_map(ReceiptSummary::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The bank changes matching the search, newest first.
     *
     * @return array{rows: list<ReceiptBankChangeRecord>, pagination: Pagination}
     */
    public function changes(BankChangeSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', r.id_recibos, r.id_recaudo, r.descripcion)");
        $from = "FROM tesoreciboscaja_banco AS b INNER JOIN tesoreciboscaja AS r ON r.id_recibos = b.id_recibos WHERE 1 = 1{$where}";

        $pagination = new Pagination($this->count($from, $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT p.*, '.$this->thirdPartyName('p.tercero')." AS nombre_tercero
               FROM (SELECT b.*, r.fecha, ".self::THIRD_PARTY." AS tercero,
                            (SELECT u.nom_usu FROM usuarios AS u WHERE u.cc_usu = b.usuario LIMIT 1) AS nom_usu
                       {$from}
                      ORDER BY b.id DESC".$this->limit($pagination).') AS p
              ORDER BY p.id DESC',
            $parameters,
        );

        return ['rows' => array_map(ReceiptBankChangeRecord::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The receipt as the view shows it, or null when there is none with
     * that number.
     */
    public function receipt(int $number): ?ReceiptBankDetails
    {
        $row = Query::select(
            $this->connection,
            'SELECT p.*, '.$this->thirdPartyName('p.tercero_recibo').' AS nombre_tercero
               FROM (SELECT r.*, '.self::THIRD_PARTY.' AS tercero_recibo FROM tesoreciboscaja AS r WHERE r.id_recibos = ?) AS p',
            [$number],
        )[0] ?? null;
        if ($row === null) {
            return null;
        }

        $account = (string) $row['cuentabanco'];
        $collectedBy = (string) $row['recaudado'];
        $type = (string) $row['tipo'];
        $settlement = (int) $row['id_recaudo'];

        return new ReceiptBankDetails(
            number: $number,
            fiscalYear: (string) $row['vigencia'],
            date: (string) $row['fecha'],
            status: (string) $row['estado'],
            collectedBy: $collectedBy,
            settlement: $settlement,
            type: $type,
            concept: trim((string) $row['descripcion']),
            value: (float) $row['valor'],
            account: $account,
            cashAccount: (string) $row['cuentacaja'],
            bankAccountNumber: $account === '' || $collectedBy === ReceiptBankDetails::COLLECTED_IN_CASH
                ? ''
                : ((new BankAccountDirectory($this->connection))->find($account)->number ?? ''),
            thirdParty: (string) ($row['tercero_recibo'] ?? ''),
            thirdPartyName: (string) ($row['nombre_tercero'] ?? ''),
            items: $this->items(ReceiptType::tryFrom($type), $number, $settlement),
            changes: $this->receiptChanges($number),
        );
    }

    /**
     * The receipts before and after this one, to step through them.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbours(int $number): array
    {
        $row = Query::select(
            $this->connection,
            'SELECT (SELECT MAX(id_recibos) FROM tesoreciboscaja WHERE id_recibos < ?) AS previous,
                    (SELECT MIN(id_recibos) FROM tesoreciboscaja WHERE id_recibos > ?) AS next',
            [$number, $number],
        )[0];

        return [
            'previous' => $row['previous'] === null ? null : (int) $row['previous'],
            'next' => $row['next'] === null ? null : (int) $row['next'],
        ];
    }

    /**
     * The entity's active bank accounts.
     *
     * @return list<BankAccount>
     */
    public function bankAccounts(): array
    {
        return (new BankAccountDirectory($this->connection))->active();
    }

    /**
     * Moves the receipt and the collection lines of its voucher to the
     * requested bank account, and logs the change (and its audit entry, when
     * given), all or nothing. A receipt collected in cash becomes one
     * collected by bank: its cash lines move to the bank and it keeps no
     * cash account, as a receipt deposited in a bank is stored.
     *
     * @param  string  $user  the user's ID document, as the change log keeps it
     * @param  string  $changedAt  Y-m-d H:i:s
     *
     * @throws InvalidBankChange when the receipt got another bank or cash account meanwhile
     */
    public function record(ReceiptBankChangeRequest $request, ReceiptBankDetails $current, string $user, string $changedAt, ?AuditEntry $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            $stored = Query::select($this->connection, 'SELECT cuentabanco, cuentacaja, recaudado FROM tesoreciboscaja WHERE id_recibos = ? FOR UPDATE', [$current->number])[0] ?? null;
            if ($stored === null
                || [(string) $stored['cuentabanco'], (string) $stored['cuentacaja'], (string) $stored['recaudado']] !== [$current->account, $current->cashAccount, $current->collectedBy]) {
                throw new InvalidBankChange('El banco del recibo cambió mientras lo editaba. Vuelva a cargarlo.');
            }

            Query::execute(
                $this->connection,
                "UPDATE tesoreciboscaja SET cuentabanco = ?, cuentacaja = '', recaudado = ? WHERE id_recibos = ?",
                [$request->account->account, ReceiptBankDetails::COLLECTED_BY_BANK, $current->number],
            );
            Query::execute(
                $this->connection,
                'UPDATE comprobante_det SET cuenta = ? WHERE tipo_comp = ? AND numerotipo = ? AND cuenta = ?',
                [$request->account->account, self::VOUCHER_TYPE, $current->number, $current->voucherAccount()],
            );
            Query::execute(
                $this->connection,
                'INSERT INTO tesoreciboscaja_banco (id_recibos, fecha_mod, usuario, cuentabanco_ant, cuentabanco_nu, concepto, recaudo_ant, recaudo_nu)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0)',
                [
                    $current->number, $changedAt, $user,
                    $current->bankAccountNumber !== '' ? $current->bankAccountNumber : $current->voucherAccount(),
                    $request->account->number, $request->reason, $current->collectedBy,
                ],
            );
            if ($audit !== null) {
                (new AuditLog($this->connection))->record($audit);
            }

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * The income lines, read as the legacy screen read them for each type.
     *
     * @return list<array{code: string, name: string, value: float}>
     */
    private function items(?ReceiptType $type, int $number, int $settlement): array
    {
        $lines = match ($type) {
            ReceiptType::PropertyTax => Query::select(
                $this->connection,
                'SELECT DISTINCT d.ingreso AS codigo, p.nombre, d.valor, 1 AS cuotas
                   FROM tesoreciboscaja_det AS d
                  INNER JOIN tesoingresos_predial AS p ON p.codigo = d.ingreso
                  WHERE d.id_recibos = ?',
                [$number],
            ),
            // Each receipt collects one installment of the settlement.
            ReceiptType::IndustryAndCommerce => Query::select(
                $this->connection,
                "SELECT t.codigo, t.nombre, i.valortotal AS valor, i.ncuotas AS cuotas
                   FROM tesoindustria AS i
                  INNER JOIN tesoingresos AS t ON t.codigo = '02'
                  WHERE i.id_industria = ?",
                [$settlement],
            ),
            ReceiptType::Other => Query::select(
                $this->connection,
                'SELECT d.ingreso AS codigo, t.nombre, d.valor, 1 AS cuotas
                   FROM tesorecaudos_det AS d
                  INNER JOIN tesoingresos AS t ON t.codigo = d.ingreso
                  WHERE d.id_recaudo = ?
                  ORDER BY d.id_det',
                [$settlement],
            ),
            null => [],
        };

        return array_map(fn (array $line): array => [
            'code' => (string) $line['codigo'],
            'name' => (string) $line['nombre'],
            'value' => (float) $line['valor'] / max(1, (int) $line['cuotas']),
        ], $lines);
    }

    /**
     * @return list<ReceiptBankChangeRecord>
     */
    private function receiptChanges(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT b.*, (SELECT u.nom_usu FROM usuarios AS u WHERE u.cc_usu = b.usuario LIMIT 1) AS nom_usu
               FROM tesoreciboscaja_banco AS b
              WHERE b.id_recibos = ?
              ORDER BY b.id',
            [$number],
        );

        return array_map(ReceiptBankChangeRecord::fromRow(...), $rows);
    }

    /**
     * The full name of the third party in $column, as buscatercero() builds it.
     */
    private function thirdPartyName(string $column): string
    {
        return "(SELECT CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))
                   FROM terceros AS t WHERE t.cedulanit = {$column} LIMIT 1)";
    }

    /**
     * The search filters as SQL to append to a WHERE, and their values.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function filters(BankChangeSearch $search, string $termColumns): array
    {
        $where = '';
        $parameters = [];

        if ($search->term !== '') {
            $where .= " AND {$termColumns} LIKE ?";
            $parameters[] = BankChangeSearch::contains($search->term);
        }

        if ($search->thirdParty !== '') {
            $where .= ' AND EXISTS (SELECT 1 FROM terceros AS f
                                     WHERE f.cedulanit = '.self::THIRD_PARTY."
                                       AND CONCAT_WS(' ', f.nombre1, f.nombre2, f.apellido1, f.apellido2, f.razonsocial, f.cedulanit) LIKE ?)";
            $parameters[] = BankChangeSearch::contains($search->thirdParty);
        }

        return [$where, $parameters];
    }

    /**
     * @param  list<scalar>  $parameters
     */
    private function count(string $from, array $parameters): int
    {
        return (int) (Query::select($this->connection, "SELECT COUNT(*) AS total {$from}", $parameters)[0]['total'] ?? 0);
    }

    /**
     * LIMIT takes the page's integers directly: a bound string is not a
     * valid LIMIT argument.
     */
    private function limit(Pagination $pagination): string
    {
        return $pagination->perPage === null ? '' : " LIMIT {$pagination->offset()}, {$pagination->perPage}";
    }
}
