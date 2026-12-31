<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use mysqli;

/**
 * The numbers of the type 34 vouchers. Two series share them: the payments
 * registered at the desk, whose voucher has the payment's number
 * (`tesoabono.id_abono`, which its reversals also take), and those AMS
 * registers, which take their own number while it is free.
 *
 * The accounting reports join headers and lines by type and number, so a
 * number that has a voucher, even an annulled one, is never given again.
 */
final readonly class NumeracionAbonos
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * The voucher number of an AMS payment: its own, or the next free one. The
     * type stays locked until the transaction ends, so two payments never take
     * the same.
     */
    public function numberFor(int $payment): int
    {
        $last = $this->last(lock: true);
        $isTaken = (new ComprobanteReader($this->connection))->headerDates(new ComprobanteKey(AbonoAcuerdoService::VOUCHER_TYPE, $payment)) !== []
            || Query::select($this->connection, 'SELECT 1 FROM tesoabono WHERE id_abono = ? LIMIT 1', [$payment]) !== [];

        return $isTaken ? $last + 1 : $payment;
    }

    /** The last number of either series. */
    public function last(bool $lock = false): int
    {
        $desk = Query::select($this->connection, 'SELECT MAX(id_abono) AS last_number FROM tesoabono')[0]['last_number'] ?? 0;

        return max((int) $desk, (new ComprobanteReader($this->connection))->lastNumber(AbonoAcuerdoService::VOUCHER_TYPE, $lock));
    }
}
