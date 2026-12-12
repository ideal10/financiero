<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Changes an accounting voucher from the voucher search screen: replaces its
 * lines and header, or annuls it. The writes are those of the legacy
 * ComprobanteModel, in the same order; the checks are the caller's.
 */
final class VoucherEditor
{
    public function __construct(private readonly mysqli $connection)
    {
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

            $fiscalYear = date('Y', (int) strtotime($date));
            foreach ($lines as $line) {
                Query::execute(
                    $this->connection,
                    'INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    ["{$type} {$number}", $line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit, '1', $fiscalYear],
                );
            }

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
}
