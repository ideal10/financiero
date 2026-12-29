<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use Closure;
use mysqli;
use Throwable;

/**
 * Writes an accounting voucher from the voucher screens through
 * ComprobanteStore (which checks the closed period and the balance), logging
 * each change in the audit log in the same transaction.
 */
final class ComprobanteEditor
{
    private readonly ComprobanteStore $store;

    public function __construct(private readonly mysqli $connection, private readonly WriteGuard $guard)
    {
        $this->store = new ComprobanteStore($connection);
    }

    /**
     * Writes an active voucher with the next number of the type, then logs
     * the entry $audit makes of the saved header, all or nothing.
     *
     * @param  list<VoucherLine>  $lines
     * @param  (Closure(CabeceraComprobante): AuditEntry)|null  $audit
     *
     * @throws InvalidVoucherWrite when the store refuses it
     * @throws Throwable when a write fails, after undoing the others
     */
    public function create(string $type, string $date, string $concept, array $lines, ?Closure $audit = null): CabeceraComprobante
    {
        return $this->inTransaction(function () use ($type, $date, $concept, $lines, $audit): CabeceraComprobante {
            $stored = $this->store->create((int) $type, null, $date, $concept, $lines, CabeceraTotals::Zero, $this->guard);
            $header = new CabeceraComprobante((string) $stored->key->number, $type, $date, $concept, '1');
            if ($audit !== null) {
                (new AuditLog($this->connection))->record($audit($header));
            }

            return $header;
        });
    }

    /**
     * Replaces the voucher's lines, date and concept and logs $audit, all or
     * nothing.
     *
     * @param  list<VoucherLine>  $lines
     *
     * @throws InvalidVoucherWrite when the store refuses it
     * @throws Throwable when a write fails, after undoing the others
     */
    public function update(string $type, string $number, string $date, string $concept, array $lines, ?AuditEntry $audit = null): void
    {
        $this->inTransaction(function () use ($type, $number, $date, $concept, $lines, $audit): void {
            $this->store->update(new ComprobanteKey((int) $type, (int) $number), $date, $concept, $lines, $this->guard);
            if ($audit !== null) {
                (new AuditLog($this->connection))->record($audit);
            }
        });
    }

    /**
     * Annuls the voucher, its header and its lines, and logs $audit, all or
     * nothing.
     *
     * @throws InvalidVoucherWrite when the store refuses it
     * @throws Throwable when a write fails, after undoing the other
     */
    public function annul(string $type, string $number, ?AuditEntry $audit = null): void
    {
        $this->inTransaction(function () use ($type, $number, $audit): void {
            $this->store->annul(new ComprobanteKey((int) $type, (int) $number), $this->guard);
            if ($audit !== null) {
                (new AuditLog($this->connection))->record($audit);
            }
        });
    }

    /**
     * Deletes the voucher, its header and its lines, and logs $audit, all or
     * nothing.
     *
     * @throws InvalidComprobanteWrite when the store refuses it
     * @throws Throwable when a write fails, after undoing the other
     */
    public function delete(string $type, string $number, ?AuditEntry $audit = null): void
    {
        $this->inTransaction(function () use ($type, $number, $audit): void {
            $this->store->delete(new ComprobanteKey((int) $type, (int) $number), $this->guard);
            if ($audit !== null) {
                (new AuditLog($this->connection))->record($audit);
            }
        });
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function inTransaction(Closure $work): mixed
    {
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
}
