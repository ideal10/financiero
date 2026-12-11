<?php

declare(strict_types=1);

namespace App\Accounting\CostClosing;

use App\Query;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * Saves a cost closing voucher as the legacy Cierre de Costos page did:
 * type 31, the next number after the highest type 31 voucher, dated on the
 * last day of the month, with zero totals and every line active, with the
 * fiscal year. The voucher is saved even when it has no lines, and nothing
 * checks whether the month was already closed or whether the period is open
 * (the legacy page did neither). Unlike the legacy page, the header and
 * lines go in one transaction, so a failure leaves no half-saved voucher.
 */
final class CostClosingRecorder
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<CostClosingLine>  $lines
     * @return int the voucher number
     */
    public function record(CostClosingVoucher $voucher, CostClosingCriteria $criteria, array $lines): int
    {
        $this->connection->begin_transaction();
        try {
            $last = Query::select($this->connection, 'SELECT MAX(numerotipo) AS last_number FROM comprobante_cab WHERE tipo_comp = ?', [CostClosingVoucher::TYPE]);
            $number = (int) ($last[0]['last_number'] ?? 0) + 1;

            Query::execute(
                $this->connection,
                "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
                 VALUES (?, ?, ?, ?, 0, 0, 0, 0, '1')",
                [$number, CostClosingVoucher::TYPE, $criteria->lastDay(), $voucher->concept($criteria)],
            );

            $statement = $this->connection->prepare(
                "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                 VALUES (?, ?, ?, ?, ?, '', ?, ?, '1', ?, ?, ?, 0, 0, '')"
            );
            if ($statement === false) {
                throw new RuntimeException('Could not prepare the voucher lines: '.$this->connection->error);
            }
            $voucherId = CostClosingVoucher::TYPE.' '.$number;
            $description = $voucher->lineDescription($criteria);
            $type = CostClosingVoucher::TYPE;
            $account = $thirdParty = $costCenter = '';
            $debit = $credit = 0.0;
            $fiscalYear = $criteria->fiscalYear;
            $statement->bind_param('sssssddsii', $voucherId, $account, $thirdParty, $costCenter, $description, $debit, $credit, $fiscalYear, $type, $number);
            foreach ($lines as $line) {
                $account = $line->account;
                $thirdParty = $line->thirdParty;
                $costCenter = $line->costCenter;
                $debit = $line->debit;
                $credit = $line->credit;
                if (! $statement->execute()) {
                    throw new RuntimeException('Could not save a voucher line: '.$statement->error);
                }
            }
            $statement->close();

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }
}
