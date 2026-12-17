<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja\Anulacion;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Query;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use mysqli;
use Throwable;

/**
 * Annuls a cash receipt as Anular recibo de caja (teso-anularecibocaja.php)
 * did: when the user may change documents of its date, the receipt's voucher
 * (comprobante type 5) is annulled, what it paid is reopened (the property
 * tax mirror or agreement installment, the industry and commerce settlement
 * or the other collection), the receipt is marked 'N', and AMS reverses the
 * invoice payment of a property tax receipt.
 *
 * As on the legacy screen, the budget (type 16 voucher, pptorecibocajappto)
 * is left as it was. What changed:
 * - a receipt of an agreement payment is refused, because its settlement
 *   number is the payment's and not an invoice's, so AMS would be asked to
 *   reverse another invoice;
 * - an annulled receipt is refused, instead of being reversed in AMS again;
 * - the voucher is annulled through ComprobanteStore: header and lines in state
 *   '0', keeping their amounts (the legacy screen zeroed them and left the
 *   lines active);
 * - everything is done in one transaction, and AMS is asked last, right
 *   before the commit, so a failure anywhere leaves everything as it was.
 */
final readonly class ReciboCajaAnnulment
{
    public function __construct(
        private mysqli $connection,
        private PeriodoCerrado $closedPeriod,
        private ReciboPredialAnnulment $propertyTax,
        private AnulacionRepository $repository,
    ) {
    }

    /**
     * @param  string  $user  the user's document (`$_SESSION['cedulausu']`), for the closed-period check
     *
     * @throws InvalidReciboCaja with the message to show, when nothing was annulled
     */
    public function annul(string $number, string $user): void
    {
        $row = Query::select(
            $this->connection,
            'SELECT id_recibos, fecha, CAST(id_recaudo AS CHAR) AS id_recaudo, tipo, estado FROM tesoreciboscaja WHERE id_recibos = ?',
            [$number],
        )[0] ?? null;
        if ($row === null) {
            throw new InvalidReciboCaja("El recibo {$number} no existe.");
        }
        $number = self::number($row['id_recibos']);
        $type = (string) $row['tipo'];

        if (! $this->closedPeriod->isOpenFor($user, (string) $row['fecha'])) {
            throw new InvalidReciboCaja('No Tiene los Permisos para Modificar este Documento');
        }
        if ((string) $row['estado'] === 'N') {
            throw new InvalidReciboCaja("El recibo {$number} ya está anulado.");
        }
        if ($this->repository->isAgreementPayment($number)) {
            throw new InvalidReciboCaja("El recibo {$number} es de un abono a un acuerdo de pago de predial, que AMS administra. Anúlelo reversando el abono, no desde esta pantalla.");
        }

        // The tesoreciboscaja row by position, as ReciboPredialAnnulment reads it.
        $receipt = [0 => $number, 4 => self::number($row['id_recaudo']), 10 => $type];
        $guard = WriteGuard::forUser($this->closedPeriod, $user);

        $this->connection->begin_transaction();
        try {
            $this->annulLocally($receipt, $guard);
            $amsError = $this->propertyTax->reverseInAms($receipt);
            if ($amsError !== null) {
                throw new InvalidReciboCaja($amsError);
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * @param  array{0: string, 4: string, 10: string}  $receipt
     *
     * @throws InvalidReciboCaja when the voucher store refuses the annulment
     */
    private function annulLocally(array $receipt, WriteGuard $guard): void
    {
        [$number, $type] = [$receipt[0], $receipt[10]];
        $key = new ComprobanteKey(5, (int) $number);
        if ((new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
            try {
                (new ComprobanteStore($this->connection))->annul($key, $guard);
            } catch (InvalidComprobanteWrite $e) {
                throw new InvalidReciboCaja($e->getMessage());
            }
        }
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
