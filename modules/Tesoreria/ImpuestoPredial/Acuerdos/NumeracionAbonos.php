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
 *
 * Every number is taken with the type locked until the transaction ends, so
 * the desk and AMS, or two desks, never take the same. Take it before the
 * transaction reads anything else: what it reads later is then what the one
 * before it left.
 */
final readonly class NumeracionAbonos
{
    public function __construct(private mysqli $connection)
    {
    }

    /** The next number of a payment of the desk, or of its reversal. */
    public function next(): int
    {
        return $this->last() + 1;
    }

    /** The voucher number of an AMS payment: its own, or the next free one. */
    public function numberFor(int $payment): int
    {
        $last = $this->last();
        $isTaken = (new ComprobanteReader($this->connection))->headerDates(new ComprobanteKey(AbonoAcuerdoService::VOUCHER_TYPE, $payment)) !== []
            || Query::select($this->connection, 'SELECT 1 FROM tesoabono WHERE id_abono = ? LIMIT 1', [$payment]) !== [];

        return $isTaken ? $last + 1 : $payment;
    }

    /** The last number of either series. The vouchers go first: both sides wait there. */
    private function last(): int
    {
        $voucher = (new ComprobanteReader($this->connection))->lastNumber(AbonoAcuerdoService::VOUCHER_TYPE, lock: true);
        $desk = Query::select($this->connection, 'SELECT MAX(id_abono) AS last_number FROM tesoabono FOR UPDATE')[0]['last_number'] ?? 0;

        return max($voucher, (int) $desk);
    }
}
