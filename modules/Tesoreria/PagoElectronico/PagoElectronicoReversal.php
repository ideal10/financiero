<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoElectronico;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Query;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use mysqli;
use Throwable;

/**
 * Undoes what api/electronic-payment-voucher.php or
 * api/ica-electronic-payment-voucher.php booked for a payment AMS reversed:
 * the type 5 voucher is annulled through ComprobanteStore, the receipt and its
 * lines are marked 'N' and its budget lines deleted, as the reversal of an
 * agreement payment does. An ICA payment also gives its installment back to
 * the liquidation, so it can be paid again.
 *
 * A booking of a higher cycle than the reversed one is never touched (see
 * ContabilizacionRegistry).
 */
final readonly class PagoElectronicoReversal
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * Reverses every booking of the payment up to $cycle, all or nothing.
     * Returns the endpoint's response body.
     *
     * @return array<string, bool>
     *
     * @throws InvalidComprobanteWrite when a voucher may not be annulled (closed period or bank reconciliation)
     * @throws ReversalRefused when the ICA liquidation is no longer at that installment
     */
    public function reverse(string $paymentId, int $cycle, WriteGuard $guard): array
    {
        $propertyTax = ContabilizacionRegistry::propertyTax($this->connection);
        $industryAndCommerce = ContabilizacionRegistry::industryAndCommerce($this->connection);
        // Read before the transaction, as a registry may have to add its cycle columns.
        $propertyTaxBookings = $propertyTax->bookingsOf($paymentId);
        $icaBookings = $industryAndCommerce->bookingsOf($paymentId);

        if ($propertyTaxBookings === [] && $icaBookings === []) {
            return ['ok' => true, 'nothing_to_reverse' => true];
        }

        $isReversed = false;
        $this->connection->begin_transaction();
        try {
            foreach ($propertyTaxBookings as $booking) {
                $isReversed = $this->reverseBooking($propertyTax, $booking, $cycle, $guard) || $isReversed;
            }
            foreach ($icaBookings as $booking) {
                if ($this->reverseBooking($industryAndCommerce, $booking, $cycle, $guard)) {
                    $this->giveBackInstallment((int) $booking['id_industria'], (int) $booking['installment']);
                    $isReversed = true;
                }
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return ['ok' => true, $isReversed ? 'reversed' : 'already_reversed' => true];
    }

    /**
     * @param  array<string, mixed>  $booking
     */
    private function reverseBooking(ContabilizacionRegistry $registry, array $booking, int $cycle, WriteGuard $guard): bool
    {
        $booking = $registry->lock($booking);
        if ($booking === null || $booking['reversed_at'] !== null || (int) $booking['booking_cycle'] > $cycle) {
            return false;
        }

        $this->voidReceipt((int) $booking['id_recibos'], $guard);
        $registry->markReversed($booking, $cycle);

        return true;
    }

    private function voidReceipt(int $receipt, WriteGuard $guard): void
    {
        // A receipt already annulled in Anular recibo de caja has no active voucher.
        $key = new ComprobanteKey(ContabilizacionReciboCaja::VOUCHER_TYPE, $receipt);
        if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
            (new ComprobanteStore($this->connection))->annul($key, $guard);
        }

        Query::execute($this->connection, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?", [$receipt]);
        Query::execute($this->connection, "UPDATE tesoreciboscaja_det SET estado = 'N' WHERE id_recibos = ?", [$receipt]);
        Query::execute($this->connection, 'DELETE FROM pptorecibocajappto WHERE idrecibo = ?', [$receipt]);
    }

    /**
     * Takes the liquidation back one installment and reopens it when that was
     * its last one.
     *
     * `tesoindustria.pagos` only counts the installments paid, so there is no
     * way to leave a hole: with a later one paid, going back one would offer
     * that later installment again and this one could never be booked. Such a
     * reversal is refused until the later installments are reversed.
     */
    private function giveBackInstallment(int $liquidation, int $installment): void
    {
        $row = Query::select(
            $this->connection,
            "SELECT pagos, estado FROM tesoindustria WHERE id_industria = ? AND tipo_mov = '201' FOR UPDATE",
            [$liquidation],
        )[0] ?? null;

        if ($row === null || ! in_array($row['estado'], ['S', 'P'], true)) {
            throw new ReversalRefused("The ICA liquidation {$liquidation} is annulled or does not exist, so installment {$installment} cannot be given back.");
        }
        if ((int) $row['pagos'] > $installment) {
            throw new ReversalRefused("The ICA liquidation {$liquidation} has later installments paid (it is at {$row['pagos']}); reverse them before installment {$installment}.");
        }
        if ((int) $row['pagos'] < $installment) {
            throw new ReversalRefused("The ICA liquidation {$liquidation} has {$row['pagos']} installments paid, so installment {$installment} cannot be given back.");
        }

        Query::execute(
            $this->connection,
            "UPDATE tesoindustria SET pagos = ?, estado = 'S' WHERE id_industria = ? AND tipo_mov = '201'",
            [$installment - 1, $liquidation],
        );
    }
}
