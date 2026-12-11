<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

use App\Query;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * Saves the transfer voucher as the legacy Cierre Predial y Bomberil page
 * did: type 13, the next number after the highest type 13 voucher, dated
 * December 31 of the fiscal year, with zero totals and every line active.
 * The voucher is saved even when it has no lines, and nothing checks whether
 * the year was already transferred or whether the user's period is open
 * (the legacy page did neither). Unlike the legacy page, the header and
 * lines go in one transaction, so a failure leaves no half-saved voucher.
 */
final class PropertyTaxTransferRecorder
{
    public const int VOUCHER_TYPE = 13;

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<PropertyTaxTransferLine>  $lines
     * @return int the voucher number
     */
    public function record(PropertyTaxTransferCriteria $criteria, array $lines): int
    {
        $this->connection->begin_transaction();
        try {
            $last = Query::select($this->connection, 'SELECT MAX(numerotipo) AS last_number FROM comprobante_cab WHERE tipo_comp = ?', [self::VOUCHER_TYPE]);
            $number = (int) ($last[0]['last_number'] ?? 0) + 1;

            Query::execute(
                $this->connection,
                "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
                 VALUES (?, ?, ?, ?, 0, 0, 0, 0, '1')",
                [$number, self::VOUCHER_TYPE, $criteria->lastDay(), "TRASLADO SALDOS PREDIAL Y BOMBERIL VIGENCIA {$criteria->fiscalYear}"],
            );

            $statement = $this->connection->prepare(
                "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                 VALUES (?, ?, ?, ?, ?, '', ?, ?, '1', ?, ?, ?, 0, 0, '')"
            );
            if ($statement === false) {
                throw new RuntimeException('Could not prepare the voucher lines: '.$this->connection->error);
            }
            $voucherId = self::VOUCHER_TYPE.' '.$number;
            $description = "TRASLADO SALDO VIGENCIA {$criteria->fiscalYear}";
            $type = self::VOUCHER_TYPE;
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
