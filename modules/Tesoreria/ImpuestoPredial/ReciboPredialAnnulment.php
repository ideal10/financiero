<?php

namespace Modules\Tesoreria\ImpuestoPredial;

use App\Query;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use mysqli;

/**
 * Annulment of property tax cash receipts (tesoreciboscaja tipo '1'), for
 * Modules\Tesoreria\ReciboCaja\ReciboCajaAnnulment.
 *
 * What a receipt paid and how it is reopened here; AMS is told by AvisoReciboCaja.
 *
 * $receipt is a tesoreciboscaja row fetched with mysqli_fetch_row():
 * [0] id_recibos, [4] id_recaudo, [10] tipo.
 */
class ReciboPredialAnnulment
{
    /** `tesoabono.tipomovimiento` of a payment to an agreement (AbonoAcuerdoService). */
    public const string AGREEMENT_PAYMENT_MOVEMENT = '201';

    /** @var mysqli */
    private $con;

    public function __construct(mysqli $con)
    {
        $this->con = $con;
    }

    /**
     * The gen-1 agreement (tesoacuerdopredial.idacuerdo) a receipt paid an
     * installment of, or null when the receipt paid an invoice. For agreement
     * receipts id_recaudo is not an invoice consecutive.
     */
    public function agreementOf(int $receiptId): ?int
    {
        $row = Query::select(
            $this->con,
            'SELECT idacuerdo FROM tesoacuerdopredial WHERE FIND_IN_SET(?, recibo) > 0 AND '.OrigenRecibo::IS_INFERRED.' LIMIT 1',
            [(string) $receiptId, (string) $receiptId],
        )[0] ?? null;

        return $row === null ? null : (int) $row['idacuerdo'];
    }

    /**
     * Whether a receipt is of a payment to an agreement, registered here
     * (`tesoabono`) or in AMS (api/agreement-payment-voucher.php). Its
     * id_recaudo is the number of that payment, which an unrelated invoice may
     * also have, so it is only undone by reversing the payment.
     */
    public function isAgreementPayment(int $receiptId): bool
    {
        if (Query::select($this->con, 'SELECT 1 FROM tesoabono WHERE recibo = ? AND tipomovimiento = ? LIMIT 1', [(string) $receiptId, self::AGREEMENT_PAYMENT_MOVEMENT]) !== []) {
            return true;
        }

        // The endpoint creates its table with the first payment. id_recibos is a JSON list of numbers.
        return Query::select($this->con, "SHOW TABLES LIKE 'ams_agreement_payment_vouchers'") !== []
            && Query::select($this->con, "SELECT 1 FROM ams_agreement_payment_vouchers WHERE FIND_IN_SET(?, REPLACE(TRIM(BOTH '[' FROM TRIM(BOTH ']' FROM id_recibos)), ' ', '')) > 0 LIMIT 1", [(string) $receiptId]) !== [];
    }

    /**
     * Reopens what an annulled property tax receipt had paid in financiero's
     * local mirror: a gen-1 agreement installment, or the copy of the document
     * (CopiaLiquidacion).
     *
     * @param array<int, mixed> $receipt
     */
    public function reopenLocally(array $receipt): void
    {
        if ((string) $receipt[10] !== '1') {
            return;
        }

        $agreementId = $this->agreementOf((int) $receipt[0]);

        if ($agreementId !== null) {
            mysqli_query(
                $this->con,
                "UPDATE tesoacuerdopredial SET cuota_pagada = cuota_pagada - 1, abono = abono - (valor_pago / cuotas)
                 WHERE idacuerdo = '$agreementId'"
            );

            return;
        }

        (new CopiaLiquidacion($this->con))->mark((int) $receipt[4], 'S');
    }
}
