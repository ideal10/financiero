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
 * Reads and writes the bank changes of one book of disbursements: the
 * payment (`tesoegresos` or `tesoegresosnomina`, movement 201), its
 * accounting voucher (`comprobante_det`) and the change log
 * (`tesoegresos_banco` or `tesoegresosnomina_banco`). Table names come only
 * from DisbursementBook; every value is a bound parameter.
 */
final class BankChangeRepository
{
    /** The `tipo_mov` of a disbursement (401 is its reversal). */
    private const string MOVEMENT = '201';

    /** The third party's full name, as buscatercero() builds it. */
    private const string THIRD_PARTY_NAME = "(SELECT CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))
           FROM terceros AS t WHERE t.cedulanit = e.tercero LIMIT 1)";

    public function __construct(
        private readonly mysqli $connection,
        private readonly DisbursementBook $book = DisbursementBook::Regular,
    ) {
    }

    public function book(): DisbursementBook
    {
        return $this->book;
    }

    /**
     * The active disbursements matching the search, newest first.
     *
     * @return array{rows: list<DisbursementSummary>, pagination: Pagination}
     */
    public function disbursements(DisbursementSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', e.id_egreso, e.concepto)");
        $where = "e.tipo_mov = ? AND e.estado = 'S'".$where;
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count("FROM {$this->book->table()} AS e WHERE {$where}", $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT e.id_egreso, e.id_orden, e.fecha, e.tercero, e.valorpago, e.concepto, e.estado, '.self::THIRD_PARTY_NAME." AS nombre_tercero
               FROM {$this->book->table()} AS e
              WHERE {$where}
              ORDER BY e.id_egreso DESC".$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(DisbursementSummary::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The bank changes matching the search, newest disbursement first.
     *
     * @return array{rows: list<BankChangeRecord>, pagination: Pagination}
     */
    public function changes(DisbursementSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', e.id_egreso, e.id_orden, e.concepto)");
        $from = "FROM {$this->book->changeTable()} AS b INNER JOIN {$this->book->table()} AS e ON e.id_egreso = b.id_egreso AND e.tipo_mov = ?";
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count("{$from} WHERE 1 = 1{$where}", $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT b.*, e.id_orden, e.fecha, '.self::THIRD_PARTY_NAME." AS nombre_tercero
               {$from}
              WHERE 1 = 1{$where}
              ORDER BY e.id_egreso DESC, b.id DESC".$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(BankChangeRecord::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The disbursement as the view shows it, or null when there is none
     * with that number.
     */
    public function disbursement(int $number): ?DisbursementBankDetails
    {
        $row = Query::select(
            $this->connection,
            'SELECT e.*, '.self::THIRD_PARTY_NAME." AS nombre_tercero FROM {$this->book->table()} AS e WHERE e.id_egreso = ? AND e.tipo_mov = ?",
            [$number, self::MOVEMENT],
        )[0] ?? null;
        if ($row === null) {
            return null;
        }

        return match ($this->book) {
            DisbursementBook::Regular => $this->regularDisbursement($row),
            DisbursementBook::Payroll => $this->payrollDisbursement($row),
        };
    }

    /**
     * The disbursements before and after this one, to step through them.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbours(int $number): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT (SELECT MAX(id_egreso) FROM {$this->book->table()} WHERE tipo_mov = ? AND id_egreso < ?) AS previous,
                    (SELECT MIN(id_egreso) FROM {$this->book->table()} WHERE tipo_mov = ? AND id_egreso > ?) AS next",
            [self::MOVEMENT, $number, self::MOVEMENT, $number],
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
        $rows = Query::select(
            $this->connection,
            "SELECT b.cuenta, b.ncuentaban, b.tipo, t.razonsocial
               FROM tesobancosctas AS b
              INNER JOIN terceros AS t ON b.tercero = t.cedulanit
              WHERE b.estado = 'S'
              ORDER BY t.razonsocial, b.ncuentaban",
        );

        return array_map(BankAccount::fromRow(...), $rows);
    }

    /**
     * Moves the disbursement and the bank lines of its voucher to the
     * requested account, reference and method, and logs the change (and its
     * audit entry, when given), all or nothing.
     *
     * @throws InvalidBankChange when the disbursement got a change meanwhile
     */
    public function record(BankChangeRequest $request, DisbursementBankDetails $current, string $user, string $changedOn, ?AuditEntry $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            $logged = Query::select($this->connection, "SELECT id FROM {$this->book->changeTable()} WHERE id_egreso = ? FOR UPDATE", [$current->number]);
            if ($logged !== []) {
                throw new InvalidBankChange('Ya existe un comprobante de cambio para este egreso.');
            }

            Query::execute(
                $this->connection,
                "UPDATE {$this->book->table()} SET banco = ?, cheque = ?, cuentabanco = ?, pago = ? WHERE id_egreso = ? AND tipo_mov = ?",
                [$request->account->account, $request->reference, $request->account->number, $request->method->value, $current->number, self::MOVEMENT],
            );
            Query::execute(
                $this->connection,
                "UPDATE comprobante_det SET cheque = ?, cuenta = ?
                  WHERE tipo_comp = ? AND numerotipo = ? AND (detalle LIKE '%banco%' OR detalle LIKE '%Banco%')",
                [$request->reference, $request->account->account, $this->book->voucherType(), $current->number],
            );
            Query::execute(
                $this->connection,
                "INSERT INTO {$this->book->changeTable()} (id_egreso, banco_ant, banco_nu, fecha_mod, usuario, objeto, cheque_ant, cheque_nu, tipo_ant, tipo_nu, cuentabanco_ant, cuentanbanco_nu)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $current->number, $current->account, $request->account->account, $changedOn, $user, $request->reason,
                    $current->reference, $request->reference, $current->method, $request->method->value,
                    $current->bankAccountNumber, $request->account->number,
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
     * A disbursement of a payment order: the third party, values and items
     * come from the order.
     *
     * @param  array<string, mixed>  $row
     */
    private function regularDisbursement(array $row): DisbursementBankDetails
    {
        $number = (int) $row['id_egreso'];
        $paymentOrder = (int) $row['id_orden'];
        $order = Query::select(
            $this->connection,
            'SELECT tercero, valorpagar, valorretenciones FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = ?',
            [$paymentOrder, self::MOVEMENT],
        )[0] ?? [];
        $thirdParty = (string) ($order['tercero'] ?? $row['tercero']);

        return new DisbursementBankDetails(
            number: $number,
            fiscalYear: (string) $row['vigencia'],
            date: (string) $row['fecha'],
            status: (string) $row['estado'],
            paymentOrder: $paymentOrder,
            method: (string) $row['pago'],
            account: (string) $row['banco'],
            reference: (string) $row['cheque'],
            bankAccountNumber: (string) $row['cuentabanco'],
            thirdParty: $thirdParty,
            thirdPartyName: $thirdParty === (string) $row['tercero'] ? (string) $row['nombre_tercero'] : $this->thirdPartyName($thirdParty),
            thirdPartyBankAccount: $this->thirdPartyBankAccount($thirdParty),
            orderValue: (float) ($order['valorpagar'] ?? 0),
            withholdings: (float) ($order['valorretenciones'] ?? 0),
            items: $this->items($paymentOrder),
            change: $this->change($number),
        );
    }

    /**
     * A payroll disbursement carries its own third party and value; it has
     * no withholdings (the legacy screen showed 0) and its items are the
     * lines of `tesoegresosnomina_det`. Its `id_orden` is the payroll.
     *
     * @param  array<string, mixed>  $row
     */
    private function payrollDisbursement(array $row): DisbursementBankDetails
    {
        $number = (int) $row['id_egreso'];

        return new DisbursementBankDetails(
            number: $number,
            fiscalYear: (string) $row['vigencia'],
            date: (string) $row['fecha'],
            status: (string) $row['estado'],
            paymentOrder: (int) $row['id_orden'],
            method: (string) $row['pago'],
            account: (string) $row['banco'],
            reference: (string) $row['cheque'],
            bankAccountNumber: (string) $row['cuentabanco'],
            thirdParty: (string) $row['tercero'],
            thirdPartyName: (string) $row['nombre_tercero'],
            thirdPartyBankAccount: '',
            orderValue: (float) $row['valorpago'],
            withholdings: 0.0,
            items: $this->payrollItems($number),
            change: $this->change($number),
        );
    }

    /**
     * @return list<array{type: string, third_party: string, third_party_name: string, account: string, name: string, cost_center: string, value: float}>
     */
    private function payrollItems(int $number): array
    {
        $lines = Query::select(
            $this->connection,
            "SELECT d.tipo, d.tercero, d.ntercero_det, d.cuentap, d.cc, d.valor,
                    (SELECT CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))
                       FROM terceros AS t WHERE t.cedulanit = d.tercero LIMIT 1) AS nombre_tercero
               FROM tesoegresosnomina_det AS d
              WHERE d.id_egreso = ? AND d.tipo_mov = ? AND d.estado = 'S'
              ORDER BY d.id_det",
            [$number, self::MOVEMENT],
        );
        $version = $lines === [] ? null : $this->budgetVersion();

        return array_map(fn (array $line): array => [
            'type' => (string) $line['tipo'],
            'third_party' => (string) $line['tercero'],
            'third_party_name' => (string) ($line['nombre_tercero'] ?? '') !== '' ? (string) $line['nombre_tercero'] : (string) $line['ntercero_det'],
            'account' => (string) $line['cuentap'],
            'name' => $this->accountName((string) $line['cuentap'], $version),
            'cost_center' => (string) $line['cc'],
            'value' => (float) $line['valor'],
        ], $lines);
    }

    /**
     * @return list<array{account: string, name: string, source: string, source_name: string, value: float}>
     */
    private function items(int $paymentOrder): array
    {
        $lines = Query::select(
            $this->connection,
            'SELECT cuentap, fuente, valor FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = ? ORDER BY id_det',
            [$paymentOrder, self::MOVEMENT],
        );
        if ($lines === []) {
            return [];
        }

        $version = $this->budgetVersion();

        return array_map(function (array $line) use ($version): array {
            $account = (string) $line['cuentap'];
            $source = (string) $line['fuente'];

            return [
                'account' => $account,
                'name' => $this->accountName($account, $version),
                'source' => $source,
                'source_name' => $this->sourceName($source),
                'value' => (float) $line['valor'],
            ];
        }, $lines);
    }

    /**
     * The latest version of the CCPET budget chart, or null when it is empty.
     */
    private function budgetVersion(): ?string
    {
        $version = Query::select($this->connection, 'SELECT MAX(version) AS version FROM cuentasccpet')[0]['version'] ?? null;

        return $version === null ? null : (string) $version;
    }

    private function accountName(string $account, ?string $version): string
    {
        return $version === null ? '' : $this->firstValue('SELECT nombre FROM cuentasccpet WHERE codigo = ? AND version = ?', [$account, $version]);
    }

    /**
     * As buscafuenteccpet(): the CCPET source, else the CUIPO one.
     */
    private function sourceName(string $source): string
    {
        $name = $this->firstValue('SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = ?', [$source]);

        return $name !== '' ? $name : $this->firstValue('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [$source]);
    }

    private function change(int $number): ?BankChangeRecord
    {
        $row = Query::select($this->connection, "SELECT * FROM {$this->book->changeTable()} WHERE id_egreso = ? ORDER BY id LIMIT 1", [$number])[0] ?? null;

        return $row === null ? null : BankChangeRecord::fromRow($row);
    }

    private function thirdPartyName(string $document): string
    {
        return $this->firstValue(
            "SELECT CONCAT_WS(' ', NULLIF(nombre1, ''), NULLIF(nombre2, ''), NULLIF(apellido1, ''), NULLIF(apellido2, ''), NULLIF(razonsocial, ''))
               FROM terceros WHERE cedulanit = ?",
            [$document],
        );
    }

    /**
     * As buscatercero_cta(): the last account registered for the third party.
     */
    private function thirdPartyBankAccount(string $document): string
    {
        $rows = Query::select($this->connection, 'SELECT cuentaban FROM terceros_cuentasban WHERE cedulanit = ?', [$document]);

        return $rows === [] ? '' : (string) end($rows)['cuentaban'];
    }

    /**
     * The search filters as SQL to append to a WHERE, and their values.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function filters(DisbursementSearch $search, string $termColumns): array
    {
        $where = '';
        $parameters = [];

        if ($search->term !== '') {
            $where .= " AND {$termColumns} LIKE ?";
            $parameters[] = DisbursementSearch::contains($search->term);
        }

        if ($search->thirdParty !== '') {
            $where .= " AND EXISTS (SELECT 1 FROM terceros AS f
                                     WHERE f.cedulanit = e.tercero
                                       AND CONCAT_WS(' ', f.nombre1, f.nombre2, f.apellido1, f.apellido2, f.razonsocial, f.cedulanit) LIKE ?)";
            $parameters[] = DisbursementSearch::contains($search->thirdParty);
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

    /**
     * @param  list<scalar>  $parameters
     */
    private function firstValue(string $sql, array $parameters = []): string
    {
        $row = Query::select($this->connection, $sql, $parameters)[0] ?? [];

        return (string) (reset($row) ?? '');
    }
}
