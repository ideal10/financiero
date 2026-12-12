<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt\Annulment;

use App\Accounting\ClosedPeriod;
use App\Query;
use App\Treasury\CashReceipt\InvalidCashReceipt;
use App\Treasury\PropertyTax\ReceiptAnnulment;
use mysqli;

/**
 * Annuls a cash receipt as Anular recibo de caja (teso-anularecibocaja.php)
 * did: when the user may change documents of its date, AMS reverses the
 * invoice payment of a property tax receipt first, and only then the receipt's
 * voucher (comprobante type 5) is zeroed and voided, what it paid is reopened
 * (the property tax mirror or agreement installment, the industry and commerce
 * settlement or the other collection) and the receipt is marked 'N'.
 *
 * As on the legacy screen, the budget (type 16 voucher, pptorecibocajappto)
 * is left as it was, and the receipt is annulled again even when it already
 * is. The one rule the legacy screen lacked: a receipt of an agreement
 * payment is refused, because its settlement number is the payment's and
 * not an invoice's, so AMS would be asked to reverse another invoice.
 */
final readonly class CashReceiptAnnulment
{
    public function __construct(
        private mysqli $connection,
        private ClosedPeriod $closedPeriod,
        private ReceiptAnnulment $propertyTax,
        private AnnulmentRepository $repository,
    ) {
    }

    /**
     * @param  string  $user  the user's document (`$_SESSION['cedulausu']`), for the closed-period check
     *
     * @throws InvalidCashReceipt with the message to show, when nothing was annulled
     */
    public function annul(string $number, string $user): void
    {
        $row = Query::select(
            $this->connection,
            'SELECT id_recibos, fecha, CAST(id_recaudo AS CHAR) AS id_recaudo, tipo FROM tesoreciboscaja WHERE id_recibos = ?',
            [$number],
        )[0] ?? null;
        if ($row === null) {
            throw new InvalidCashReceipt("El recibo {$number} no existe.");
        }
        $number = self::number($row['id_recibos']);
        $type = (string) $row['tipo'];

        if (! $this->closedPeriod->isOpenFor($user, (string) $row['fecha'])) {
            throw new InvalidCashReceipt('No Tiene los Permisos para Modificar este Documento');
        }
        if ($this->repository->isAgreementPayment($number)) {
            throw new InvalidCashReceipt("El recibo {$number} es de un abono a un acuerdo de pago de predial, que AMS administra. Anúlelo reversando el abono, no desde esta pantalla.");
        }

        // The tesoreciboscaja row by position, as ReceiptAnnulment reads it.
        $receipt = [0 => $number, 4 => self::number($row['id_recaudo']), 10 => $type];
        $amsError = $this->propertyTax->reverseInAms($receipt);
        if ($amsError !== null) {
            throw new InvalidCashReceipt($amsError);
        }

        Query::execute($this->connection, "UPDATE comprobante_cab SET total_debito = 0, total_credito = 0, estado = '0' WHERE tipo_comp = '5' AND numerotipo = ?", [$number]);
        Query::execute($this->connection, 'UPDATE comprobante_det SET valdebito = 0, valcredito = 0 WHERE id_comp = ?', ["5 {$number}"]);
        $this->propertyTax->reopenLocally($receipt);
        if ($type === '2') {
            Query::execute($this->connection, "UPDATE tesoindustria SET estado = 'S' WHERE id_industria = ?", [$receipt[4]]);
        }
        if ($type === '3') {
            Query::execute($this->connection, "UPDATE tesorecaudos SET estado = 'S' WHERE id_recaudo = ?", [$receipt[4]]);
        }
        Query::execute($this->connection, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?", [$number]);
    }

    /**
     * A number kept in a float or double column, as text without decimals.
     */
    private static function number(mixed $value): string
    {
        return is_numeric($value) ? (string) (int) $value : (string) $value;
    }
}
