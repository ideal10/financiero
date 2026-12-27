<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Tercero\TerceroRecord;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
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
 * from TipoEgreso; every value is a bound parameter.
 */
final class CambioBancoRepository
{
    /** The voucher lines a change moves: those that take the money from the bank. */
    private const string BANK_LINES = '%banco%';

    /** The `tipo_mov` of a disbursement (401 is its reversal). */
    private const string MOVEMENT = '201';

    public function __construct(
        private readonly mysqli $connection,
        private readonly TipoEgreso $book = TipoEgreso::Regular,
    ) {
    }

    public function book(): TipoEgreso
    {
        return $this->book;
    }

    /**
     * The active disbursements matching the search, newest first.
     *
     * @return array{rows: list<EgresoSummary>, pagination: Pagination}
     */
    public function disbursements(CambioBancoSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', e.id_egreso, e.concepto)");
        $where = "e.tipo_mov = ? AND e.estado = 'S'".$where;
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count("FROM {$this->book->table()} AS e WHERE {$where}", $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT e.id_egreso, e.id_orden, e.fecha, e.tercero, e.valorpago, e.concepto, e.estado, '.self::thirdPartyNameSql()." AS nombre_tercero
               FROM {$this->book->table()} AS e
              WHERE {$where}
              ORDER BY e.id_egreso DESC".$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(EgresoSummary::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The bank changes matching the search, newest disbursement first.
     *
     * @return array{rows: list<CambioBancoRecord>, pagination: Pagination}
     */
    public function changes(CambioBancoSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', e.id_egreso, e.id_orden, e.concepto)");
        $from = "FROM {$this->book->changeTable()} AS b INNER JOIN {$this->book->table()} AS e ON e.id_egreso = b.id_egreso AND e.tipo_mov = ?";
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count("{$from} WHERE 1 = 1{$where}", $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT b.*, e.id_orden, e.fecha, '.self::thirdPartyNameSql()." AS nombre_tercero
               {$from}
              WHERE 1 = 1{$where}
              ORDER BY e.id_egreso DESC, b.id DESC".$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(CambioBancoRecord::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The disbursement as the view shows it, or null when there is none
     * with that number.
     */
    public function disbursement(int $number): ?BancoEgresoDetails
    {
        $row = Query::select(
            $this->connection,
            'SELECT e.*, '.self::thirdPartyNameSql()." AS nombre_tercero FROM {$this->book->table()} AS e WHERE e.id_egreso = ? AND e.tipo_mov = ?",
            [$number, self::MOVEMENT],
        )[0] ?? null;
        if ($row === null) {
            return null;
        }

        return match ($this->book) {
            TipoEgreso::Regular => $this->regularDisbursement($row),
            TipoEgreso::Payroll => $this->payrollDisbursement($row),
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
        return (new CuentaBancariaDirectory($this->connection))->active();
    }

    /**
     * Moves the disbursement and the bank lines of its voucher to the
     * requested account, reference and method, and logs the change (and its
     * audit entry, when given), all or nothing.
     *
     * @throws InvalidCambioBanco when the disbursement got a change meanwhile or the new account has no book balance for it
     */
    public function record(CambioBancoRequest $request, BancoEgresoDetails $current, string $user, string $changedOn, WriteGuard $guard, SaldoContable $funds, ?AuditEntry $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            $logged = Query::select($this->connection, "SELECT id FROM {$this->book->changeTable()} WHERE id_egreso = ? FOR UPDATE", [$current->number]);
            if ($logged !== []) {
                throw new InvalidCambioBanco('Ya existe un comprobante de cambio para este egreso.');
            }
            if ($request->account->account !== $current->account) {
                $refusal = $funds->refusalToSave($this->connection, [$request->account->account => $this->paidFromBank($current->number)], $current->date);
                if ($refusal !== '') {
                    throw new InvalidCambioBanco($refusal);
                }
            }

            Query::execute(
                $this->connection,
                "UPDATE {$this->book->table()} SET banco = ?, cheque = ?, cuentabanco = ?, pago = ? WHERE id_egreso = ? AND tipo_mov = ?",
                [$request->account->account, $request->reference, $request->account->number, $request->method->value, $current->number, self::MOVEMENT],
            );
            try {
                (new ComprobanteStore($this->connection))->reassignLines(new ComprobanteKey((int) $this->book->voucherType(), (int) $current->number), null, $request->account->account, $guard, cheque: $request->reference, detailLike: self::BANK_LINES);
            } catch (InvalidComprobanteWrite $e) {
                throw new InvalidCambioBanco($e->getMessage());
            }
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

    /** What the disbursement's voucher takes from the bank. */
    private function paidFromBank(int $number): float
    {
        return (float) Query::select(
            $this->connection,
            'SELECT COALESCE(SUM(valcredito) - SUM(valdebito), 0) AS valor FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND detalle LIKE ?',
            [$this->book->voucherType(), $number, self::BANK_LINES],
        )[0]['valor'];
    }

    /**
     * A disbursement of a payment order: the third party, values and items
     * come from the order.
     *
     * @param  array<string, mixed>  $row
     */
    private function regularDisbursement(array $row): BancoEgresoDetails
    {
        $number = (int) $row['id_egreso'];
        $paymentOrder = (int) $row['id_orden'];
        $order = Query::select(
            $this->connection,
            'SELECT tercero, valorpagar, valorretenciones FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = ?',
            [$paymentOrder, self::MOVEMENT],
        )[0] ?? [];
        $thirdParty = (string) ($order['tercero'] ?? $row['tercero']);
        // Un pago parcial muestra lo que pagó; los anteriores, toda su orden.
        $paid = array_column(Query::select($this->connection, 'SELECT id_orden_det, valor_bruto FROM tesoegresos_det WHERE id_egreso = ?', [$number]), 'valor_bruto', 'id_orden_det');

        return new BancoEgresoDetails(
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
            orderValue: (float) ($paid === [] ? $order['valorpagar'] ?? 0 : $row['valortotal']),
            withholdings: (float) ($paid === [] ? $order['valorretenciones'] ?? 0 : $row['retenciones']),
            items: $this->items($paymentOrder, $paid),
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
    private function payrollDisbursement(array $row): BancoEgresoDetails
    {
        $number = (int) $row['id_egreso'];

        return new BancoEgresoDetails(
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
                    (SELECT ".TerceroRecord::nameSql('t')."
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
     * @param  array<int, mixed>  $paid  id de la línea => lo que pagó el egreso; vacío, la orden completa
     * @return list<array{account: string, name: string, source: string, source_name: string, value: float}>
     */
    private function items(int $paymentOrder, array $paid): array
    {
        $lines = Query::select(
            $this->connection,
            'SELECT id_det, cuentap, fuente, valor FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = ? ORDER BY id_det',
            [$paymentOrder, self::MOVEMENT],
        );
        if ($paid !== []) {
            $lines = array_map(static fn (array $line): array => ['valor' => $paid[(int) $line['id_det']] ?? 0] + $line, $lines);
            $lines = array_values(array_filter($lines, static fn (array $line): bool => (float) $line['valor'] > 0));
        }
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

    private function change(int $number): ?CambioBancoRecord
    {
        $row = Query::select($this->connection, "SELECT * FROM {$this->book->changeTable()} WHERE id_egreso = ? ORDER BY id LIMIT 1", [$number])[0] ?? null;

        return $row === null ? null : CambioBancoRecord::fromRow($row);
    }

    /** TerceroRecord::name() of the disbursement's (`e`) third party. */
    private static function thirdPartyNameSql(): string
    {
        return '(SELECT '.TerceroRecord::nameSql('t').' FROM terceros AS t WHERE t.cedulanit = e.tercero LIMIT 1)';
    }

    private function thirdPartyName(string $document): string
    {
        return $this->firstValue(
            'SELECT '.TerceroRecord::nameSql().' FROM terceros WHERE cedulanit = ?',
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
    private function filters(CambioBancoSearch $search, string $termColumns): array
    {
        $where = '';
        $parameters = [];

        if ($search->term !== '') {
            $where .= " AND {$termColumns} LIKE ?";
            $parameters[] = CambioBancoSearch::contains($search->term);
        }

        if ($search->thirdParty !== '') {
            $where .= " AND EXISTS (SELECT 1 FROM terceros AS f
                                     WHERE f.cedulanit = e.tercero
                                       AND CONCAT_WS(' ', f.nombre1, f.nombre2, f.apellido1, f.apellido2, f.razonsocial, f.cedulanit) LIKE ?)";
            $parameters[] = CambioBancoSearch::contains($search->thirdParty);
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
