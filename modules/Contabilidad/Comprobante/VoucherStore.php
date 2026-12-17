<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Query;
use Closure;
use mysqli;
use Throwable;

/**
 * The only writer of the accounting voucher tables (`comprobante_cab` and
 * `comprobante_det`). Every write:
 *
 * - passes the closed-period check of its WriteGuard for every date it
 *   touches (the new one and those stored);
 * - writes balanced lines only (debits and credits equal in cents) and at
 *   least one;
 * - keeps one active header per type and number, taking the next number of
 *   the type under a lock;
 * - fills every line column, the type and number included, without relying
 *   on the database's trigger;
 * - annuls the header and its lines together, keeping their amounts;
 * - leaves alone a voucher with lines in a closed bank reconciliation
 *   (`comprobante_det.conciliacion_cierre`), until it is reopened.
 *
 * Each operation is all or nothing: in its own transaction, or in the
 * caller's when one is open. A refusal is an InvalidVoucherWrite whose
 * message is for the user.
 */
final class VoucherStore
{
    public const string NOT_FOUND = 'El comprobante no existe';

    public const string ALREADY_ANNULLED = 'El comprobante ya se encuentra anulado';

    public const string IN_CLOSED_RECONCILIATION = 'El comprobante tiene movimientos en una conciliación bancaria cerrada. Reabra la conciliación para modificarlo.';

    private readonly VoucherReader $reader;

    public function __construct(private readonly mysqli $connection)
    {
        $this->reader = new VoucherReader($connection);
    }

    public function reader(): VoucherReader
    {
        return $this->reader;
    }

    /**
     * Writes a new active voucher. With no number it takes the next of the
     * type; with one (the number of the document it records) that number
     * must not have an active voucher yet.
     *
     * @param  list<VoucherLine>  $lines
     *
     * @throws InvalidVoucherWrite
     */
    public function create(int $type, ?int $number, string $date, string $concept, array $lines, HeaderTotals $totals, WriteGuard $guard): StoredVoucher
    {
        self::assertWritable($date, $lines);
        $guard->assertOpen([$date]);

        return $this->atomically(function () use ($type, $number, $date, $concept, $lines, $totals): StoredVoucher {
            if ($number === null) {
                $key = new VoucherKey($type, $this->reader->lastNumber($type, lock: true) + 1);
            } else {
                $key = new VoucherKey($type, $number);
                $this->assertNumberFree($key);
            }

            return $this->insert($key, $date, $concept, $lines, $totals);
        });
    }

    /**
     * Writes the voucher again from its document (the legacy "reflejar"):
     * every header and line of the type and number is replaced by one active
     * header and the given lines.
     *
     * @param  list<VoucherLine>  $lines
     *
     * @throws InvalidVoucherWrite
     */
    public function rewrite(VoucherKey $key, string $date, string $concept, array $lines, HeaderTotals $totals, WriteGuard $guard): StoredVoucher
    {
        self::assertWritable($date, $lines);
        $guard->assertOpen([...$this->reader->headerDates($key), $date]);
        $this->assertNotInClosedReconciliation($key);

        return $this->atomically(function () use ($key, $date, $concept, $lines, $totals): StoredVoucher {
            $this->deleteRows($key);

            return $this->insert($key, $date, $concept, $lines, $totals);
        });
    }

    /**
     * Replaces the active voucher's lines, date and concept.
     *
     * @param  list<VoucherLine>  $lines
     *
     * @throws InvalidVoucherWrite
     */
    public function update(VoucherKey $key, string $date, string $concept, array $lines, WriteGuard $guard): void
    {
        self::assertWritable($date, $lines);
        $stored = $this->activeOrFail($key);
        $guard->assertOpen([$stored->date, $date]);
        $this->assertNotInClosedReconciliation($key);

        $this->atomically(function () use ($key, $date, $concept, $lines): void {
            $this->deleteLines($key);
            $this->insertLines($key, $date, $lines);
            Query::execute(
                $this->connection,
                "UPDATE comprobante_cab SET fecha = ?, concepto = ? WHERE tipo_comp = ? AND numerotipo = ? AND estado = '1'",
                [$date, $concept, $key->type, $key->number],
            );
        });
    }

    /**
     * Changes the active voucher's date and concept, its lines staying.
     *
     * @throws InvalidVoucherWrite
     */
    public function updateHeader(VoucherKey $key, string $date, string $concept, WriteGuard $guard): void
    {
        self::assertDate($date);
        $stored = $this->activeOrFail($key);
        $guard->assertOpen([$stored->date, $date]);
        $this->assertNotInClosedReconciliation($key);

        $this->atomically(fn (): int => Query::execute(
            $this->connection,
            "UPDATE comprobante_cab SET fecha = ?, concepto = ? WHERE tipo_comp = ? AND numerotipo = ? AND estado = '1'",
            [$date, $concept, $key->type, $key->number],
        ));
    }

    /**
     * Replaces the active voucher's lines, keeping its header.
     *
     * @param  list<VoucherLine>  $lines
     *
     * @throws InvalidVoucherWrite
     */
    public function replaceLines(VoucherKey $key, array $lines, WriteGuard $guard): void
    {
        $stored = $this->activeOrFail($key);
        self::assertWritable($stored->date, $lines);
        $guard->assertOpen([$stored->date]);
        $this->assertNotInClosedReconciliation($key);

        $this->atomically(function () use ($key, $stored, $lines): void {
            $this->deleteLines($key);
            $this->insertLines($key, $stored->date, $lines);
        });
    }

    /**
     * Annuls the active voucher: its header and all its lines get
     * `estado = '0'`, their amounts staying.
     *
     * @throws InvalidVoucherWrite
     */
    public function annul(VoucherKey $key, WriteGuard $guard): void
    {
        $stored = $this->reader->activeHeader($key);
        if ($stored === null) {
            throw new InvalidVoucherWrite($this->reader->headerDates($key) === [] ? self::NOT_FOUND : self::ALREADY_ANNULLED);
        }
        $guard->assertOpen([$stored->date]);
        $this->assertNotInClosedReconciliation($key);

        $this->atomically(function () use ($key): void {
            Query::execute($this->connection, "UPDATE comprobante_cab SET estado = '0' WHERE tipo_comp = ? AND numerotipo = ? AND estado = '1'", [$key->type, $key->number]);
            Query::execute($this->connection, "UPDATE comprobante_det SET estado = '0' WHERE tipo_comp = ? AND numerotipo = ?", [$key->type, $key->number]);
            Query::execute($this->connection, "UPDATE comprobante_det SET estado = '0' WHERE id_comp = ?", [$key->lineVoucherId()]);
        });
    }

    /**
     * Deletes every header and line of the type and number.
     *
     * @throws InvalidVoucherWrite
     */
    public function delete(VoucherKey $key, WriteGuard $guard): void
    {
        $dates = $this->reader->headerDates($key);
        if ($dates === []) {
            throw new InvalidVoucherWrite(self::NOT_FOUND);
        }
        $guard->assertOpen($dates);
        $this->assertNotInClosedReconciliation($key);

        $this->atomically(fn () => $this->deleteRows($key));
    }

    /**
     * Moves the active voucher's lines from one account to another (a bank
     * change), optionally only the lines whose detail matches $detailLike
     * and setting their cheque. Without $fromAccount every matching line
     * moves.
     *
     * @return int the lines moved
     *
     * @throws InvalidVoucherWrite
     */
    public function reassignLines(VoucherKey $key, ?string $fromAccount, string $toAccount, WriteGuard $guard, ?string $cheque = null, ?string $detailLike = null): int
    {
        $stored = $this->activeOrFail($key);
        $guard->assertOpen([$stored->date]);
        $this->assertNotInClosedReconciliation($key);

        $set = ['cuenta = ?'];
        $parameters = [$toAccount];
        if ($cheque !== null) {
            $set[] = 'cheque = ?';
            $parameters[] = $cheque;
        }
        $where = ['tipo_comp = ?', 'numerotipo = ?'];
        array_push($parameters, $key->type, $key->number);
        if ($fromAccount !== null) {
            $where[] = 'cuenta = ?';
            $parameters[] = $fromAccount;
        }
        if ($detailLike !== null) {
            $where[] = 'detalle LIKE ?';
            $parameters[] = $detailLike;
        }

        return $this->atomically(fn (): int => Query::execute(
            $this->connection,
            'UPDATE comprobante_det SET '.implode(', ', $set).' WHERE '.implode(' AND ', $where),
            $parameters,
        ));
    }

    /**
     * Marks the lines of $account of each voucher as part of the closed bank
     * reconciliation $closureId (`conciliacion_cierres.id`). No amount
     * changes, so the closed period is not checked; from then on the
     * vouchers are not changed until the mark is cleared.
     *
     * @param  list<VoucherKey>  $keys
     * @return int the lines marked
     */
    public function markReconciliationClosed(int $closureId, string $account, array $keys): int
    {
        return $this->atomically(function () use ($closureId, $account, $keys): int {
            $marked = 0;
            foreach ($keys as $key) {
                $marked += Query::execute(
                    $this->connection,
                    'UPDATE comprobante_det SET conciliacion_cierre = ? WHERE tipo_comp = ? AND numerotipo = ? AND cuenta = ?',
                    [$closureId, $key->type, $key->number, $account],
                );
            }

            return $marked;
        });
    }

    /**
     * Clears the mark of the closed bank reconciliation $closureId from every
     * line that has it, when the reconciliation is opened again.
     *
     * @return int the lines cleared
     */
    public function clearReconciliationClosure(int $closureId): int
    {
        return $this->atomically(fn (): int => Query::execute(
            $this->connection,
            'UPDATE comprobante_det SET conciliacion_cierre = NULL WHERE conciliacion_cierre = ?',
            [$closureId],
        ));
    }

    /**
     * Writes the reversal of the active voucher: type plus 2000, the same
     * number, its lines with debit and credit swapped. The original stays
     * active, as the reports pair them.
     *
     * @throws InvalidVoucherWrite
     */
    public function addReversal(VoucherKey $original, string $date, string $concept, HeaderTotals $totals, WriteGuard $guard): StoredVoucher
    {
        $this->activeOrFail($original);
        $lines = array_map(fn (VoucherLine $line): VoucherLine => $line->swapped(), $this->reader->lines($original));

        $reversal = $original->reversal();

        return $this->create($reversal->type, $reversal->number, $date, $concept, $lines, $totals, $guard);
    }

    /**
     * @param  list<VoucherLine>  $lines
     */
    private function insert(VoucherKey $key, string $date, string $concept, array $lines, HeaderTotals $totals): StoredVoucher
    {
        $values = $totals->values(self::sum($lines, 'debit'), self::sum($lines, 'credit'));
        Query::execute(
            $this->connection,
            "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, ?, ?, ?, 0, '1')",
            [$key->number, $key->type, $date, $concept, $values['total'], $values['debit'], $values['credit']],
        );
        $headerId = (int) $this->connection->insert_id;
        $this->insertLines($key, $date, $lines);

        return new StoredVoucher($key, $headerId);
    }

    /**
     * @param  list<VoucherLine>  $lines
     */
    private function insertLines(VoucherKey $key, string $date, array $lines): void
    {
        $fiscalYear = substr($date, 0, 4);
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia,
                                              tipo_comp, numerotipo, numacti, cantarticulo, bodega_ubicacion, cedula_catastral)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, '1', ?, ?, ?, ?, ?, ?, ?)",
                [
                    $key->lineVoucherId(), $line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->cheque,
                    self::storedAmount($line->debit), self::storedAmount($line->credit), $fiscalYear, $key->type, $key->number,
                    $line->assetNumber, $line->quantity, $line->warehouseLocation, $line->cadastralCode,
                ],
            );
        }
    }

    private function deleteLines(VoucherKey $key): void
    {
        Query::execute($this->connection, 'DELETE FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ?', [$key->type, $key->number]);
        Query::execute($this->connection, 'DELETE FROM comprobante_det WHERE id_comp = ?', [$key->lineVoucherId()]);
    }

    private function deleteRows(VoucherKey $key): void
    {
        $this->deleteLines($key);
        Query::execute($this->connection, 'DELETE FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ?', [$key->type, $key->number]);
    }

    private function assertNotInClosedReconciliation(VoucherKey $key): void
    {
        if ($this->reader->isInClosedReconciliation($key)) {
            throw new InvalidVoucherWrite(self::IN_CLOSED_RECONCILIATION);
        }
    }

    private function activeOrFail(VoucherKey $key): VoucherHeader
    {
        return $this->reader->activeHeader($key) ?? throw new InvalidVoucherWrite(self::NOT_FOUND);
    }

    /**
     * Refuses a number that already has an active voucher, locking it until
     * the transaction ends.
     */
    private function assertNumberFree(VoucherKey $key): void
    {
        $taken = Query::select(
            $this->connection,
            "SELECT 1 FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ? AND estado = '1' LIMIT 1 FOR UPDATE",
            [$key->type, $key->number],
        );
        if ($taken !== []) {
            throw new InvalidVoucherWrite("Ya existe el comprobante {$key->type} número {$key->number}.");
        }
    }

    /**
     * Runs $work in a transaction, or in the caller's when one is open.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function atomically(Closure $work): mixed
    {
        $row = Query::select($this->connection, 'SELECT @@in_transaction AS open_transaction')[0] ?? [];
        if ((int) ($row['open_transaction'] ?? 0) === 1) {
            return $work();
        }

        $this->connection->begin_transaction();
        try {
            $result = $work();
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $result;
    }

    /**
     * @param  list<VoucherLine>  $lines
     *
     * @throws InvalidVoucherWrite
     */
    private static function assertWritable(string $date, array $lines): void
    {
        self::assertDate($date);
        if ($lines === []) {
            throw new InvalidVoucherWrite(VoucherChangeRules::NO_LINES);
        }
        if (! VoucherChangeRules::isBalanced($lines)) {
            throw new InvalidVoucherWrite(VoucherChangeRules::UNBALANCED);
        }
    }

    private static function assertDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new InvalidVoucherWrite('La fecha del comprobante no es válida.');
        }
    }

    /** A blank amount, as the screens post an empty side, is 0. */
    private static function storedAmount(string $amount): string
    {
        return trim($amount) === '' ? '0' : $amount;
    }

    /**
     * @param  list<VoucherLine>  $lines
     */
    private static function sum(array $lines, string $side): float
    {
        return round(array_sum(array_map(fn (VoucherLine $line): float => (float) ($side === 'debit' ? $line->debit : $line->credit), $lines)), 2);
    }
}
