<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Closure;
use mysqli;
use Throwable;

/**
 * Writes an accounting voucher from the voucher screens: creates it, replaces
 * its lines and header, or annuls it. The writes are those of the legacy
 * ComprobanteModel, in the same order, each change in one transaction; the
 * checks are the caller's.
 */
final class VoucherEditor
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Writes an active header with the next number of the type, then its
     * lines with the fiscal year of $date, then logs the entry $audit makes
     * of the saved header, all or nothing. The number is read and taken in
     * the same transaction, locking the type's vouchers until it ends.
     *
     * @param  list<VoucherLine>  $lines
     * @param  (Closure(VoucherHeader): AuditEntry)|null  $audit
     *
     * @throws Throwable when a write fails, after undoing the others
     */
    public function create(string $type, string $date, string $concept, array $lines, ?Closure $audit = null): VoucherHeader
    {
        $this->connection->begin_transaction();
        try {
            $last = Query::select($this->connection, 'SELECT MAX(numerotipo) AS last_number FROM comprobante_cab WHERE tipo_comp = ? FOR UPDATE', [$type]);
            $header = new VoucherHeader((string) ((int) ($last[0]['last_number'] ?? 0) + 1), $type, $date, $concept, '1');

            Query::execute(
                $this->connection,
                "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, 0, 0, 0, 0, '1')",
                [$header->number, $type, $date, $concept],
            );
            $this->insertLines($type, $header->number, $date, $lines);
            if ($audit !== null) {
                (new AuditLog($this->connection))->record($audit($header));
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $header;
    }

    /**
     * Deletes the voucher's lines, writes the given ones with the fiscal year
     * of $date, then sets the header's date and concept and logs $audit, all
     * or nothing.
     *
     * @param  list<VoucherLine>  $lines
     *
     * @throws Throwable when a write fails, after undoing the others
     */
    public function update(string $type, string $number, string $date, string $concept, array $lines, ?AuditEntry $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            Query::execute($this->connection, 'DELETE FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ?', [$type, $number]);
            $this->insertLines($type, $number, $date, $lines);

            Query::execute(
                $this->connection,
                'UPDATE comprobante_cab SET fecha = ?, concepto = ? WHERE tipo_comp = ? AND numerotipo = ?',
                [$date, $concept, $type, $number],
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
     * Marks the voucher annulled (`estado = '0'`), its lines staying as they
     * are, and logs $audit, all or nothing.
     *
     * @throws Throwable when a write fails, after undoing the other
     */
    public function annul(string $type, string $number, ?AuditEntry $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            Query::execute($this->connection, "UPDATE comprobante_cab SET estado = ? WHERE tipo_comp = ? AND numerotipo = ?", ['0', $type, $number]);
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
     * Writes active lines with the fiscal year of $date; the table's trigger
     * fills their type and number from `id_comp`.
     *
     * @param  list<VoucherLine>  $lines
     */
    private function insertLines(string $type, string $number, string $date, array $lines): void
    {
        $fiscalYear = date('Y', (int) strtotime($date));
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                'INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                ["{$type} {$number}", $line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit, '1', $fiscalYear],
            );
        }
    }
}
