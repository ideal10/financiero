<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoElectronico;

use App\Http\AmsRequest;
use App\Query;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use mysqli;

/**
 * Undoes what api/electronic-payment-voucher.php or
 * api/ica-electronic-payment-voucher.php booked for a payment AMS reversed:
 * its cash receipts are voided (ContabilizacionReciboCaja::voidReceipt()). An
 * ICA payment also gives its installment back to the liquidation, so it can be
 * paid again.
 *
 * The payment always keeps the reversal in RegistroContable, as AMS does not
 * say which of the two it was: an installment that arrives late looks there.
 */
final readonly class PagoElectronicoReversal
{
    public function __construct(private mysqli $connection, private AmsRequest $request)
    {
    }

    /**
     * Reverses every booking of the payment up to its cycle, all or nothing.
     *
     * @return array<string, bool> for AmsAnswer::reversed()
     *
     * @throws InvalidComprobanteWrite when a voucher may not be annulled (closed period or bank reconciliation)
     * @throws ReversalRefused when the ICA liquidation is no longer at that installment
     */
    public function reverse(DocumentoContable $payment): array
    {
        $registry = new RegistroContable($this->connection, $this->request);
        $undo = function (DocumentoContable $document, array $reference): void {
            $receipt = (int) $reference['id_recibos'];
            $isVoidedByStaff = Query::select($this->connection, "SELECT 1 FROM tesoreciboscaja WHERE id_recibos = ? AND estado IN ('N', 'R')", [$receipt]) !== [];
            ContabilizacionReciboCaja::voidReceipt($this->connection, $receipt, UsuarioAms::guardOrAnyUser($this->connection, $this->request->input));
            if ($document->type === DocumentoContable::ICA_ELECTRONIC_PAYMENT) {
                [, $liquidation, $installment] = explode(':', $document->id);
                $this->giveBackInstallment((int) $liquidation, (int) $installment, $isVoidedByStaff);
            }
        };

        $installments = $registry->icaInstallmentsOf($payment);
        do {
            $known = $installments;
            $result = $registry->reverse([$payment, ...$known], $undo);
            // One booked while this waited for the payment's row was not in the list; none can come after.
            $installments = $registry->icaInstallmentsOf($payment);
        } while (count($installments) > count($known));

        // Not its receipts, which AMS already has from the booking.
        return array_intersect_key(array_filter($result), array_flip(['already_reversed', 'nothing_to_reverse', 'replayed']));
    }

    /**
     * Takes the liquidation back one installment and reopens it when that was
     * its last one.
     *
     * `tesoindustria.pagos` only counts the installments paid, so there is no
     * way to leave a hole: with a later one paid, going back one would offer
     * that later installment again and this one could never be booked. Such a
     * reversal is refused until the later installments are reversed.
     *
     * A receipt staff annulled gave its installment back then
     * (ReciboCajaAnnulment), unless a release before that annulled it: it did
     * when the count is already lower, or every installment it counts has
     * another active receipt.
     */
    private function giveBackInstallment(int $liquidation, int $installment, bool $isVoidedByStaff): void
    {
        $row = Query::select(
            $this->connection,
            "SELECT pagos, estado FROM tesoindustria WHERE id_industria = ? AND tipo_mov = '201' FOR UPDATE",
            [$liquidation],
        )[0] ?? null;

        $isCollectible = $row !== null && in_array($row['estado'], ['S', 'P'], true);
        if ($isVoidedByStaff && (! $isCollectible || (int) $row['pagos'] < $installment || $this->activeReceipts($liquidation) >= (int) $row['pagos'])) {
            return;
        }
        if (! $isCollectible) {
            throw new ReversalRefused("La liquidación de ICA {$liquidation} está anulada o no existe; no se puede devolver la cuota {$installment}.");
        }
        if ((int) $row['pagos'] > $installment) {
            throw new ReversalRefused("La liquidación de ICA {$liquidation} tiene cuotas posteriores pagadas (va en la {$row['pagos']}); reviértalas antes que la cuota {$installment}.");
        }
        if ((int) $row['pagos'] < $installment) {
            throw new ReversalRefused("La liquidación de ICA {$liquidation} tiene {$row['pagos']} cuotas pagadas; no se puede devolver la cuota {$installment}.");
        }

        Query::execute(
            $this->connection,
            "UPDATE tesoindustria SET pagos = ?, estado = 'S' WHERE id_industria = ? AND tipo_mov = '201'",
            [$installment - 1, $liquidation],
        );
    }

    private function activeReceipts(int $liquidation): int
    {
        return (int) (Query::select(
            $this->connection,
            "SELECT COUNT(*) AS receipts FROM tesoreciboscaja WHERE tipo = '2' AND id_recaudo = ? AND estado = 'S' AND (origen_tipo IS NULL OR origen_tipo <> ?)",
            [$liquidation, OrigenRecibo::ICA_SLIP],
        )[0]['receipts'] ?? 0);
    }
}
