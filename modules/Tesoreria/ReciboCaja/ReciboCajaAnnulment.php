<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use mysqli;
use Throwable;

/**
 * Anula un recibo de caja desde Ver, como lo hacía Anular recibo de caja
 * (teso-anularecibocaja.php): anula su comprobante (tipo 5, conservando los
 * valores), reabre lo que pagó (la copia del documento de predial o la cuota del
 * acuerdo, la declaración de industria y comercio o el otro recaudo) y lo marca
 * 'N'. Si es de predial, AMS debe reversar el pago de la factura: el aviso queda
 * guardado en la misma transacción y se envía al terminar (AvisoReciboCaja).
 *
 * Todo va en una transacción: si algo falla no cambia nada. Las filas de presupuesto (`pptorecibocajappto`)
 * quedan como estaban; la ejecución de ingresos no cuenta las de un recibo
 * anulado.
 */
final readonly class ReciboCajaAnnulment
{
    /**
     * Tipo de recibo => tabla y llave de lo que recauda, y cómo se reabre: la
     * declaración de industria y comercio recibe de vuelta la cuota.
     */
    private const array SETTLEMENTS = [
        '2' => ['tesoindustria', 'id_industria', "estado = 'S', pagos = GREATEST(pagos - 1, 0)"],
        '3' => ['tesorecaudos', 'id_recaudo', "estado = 'S'"],
    ];

    public function __construct(
        private mysqli $connection,
        private PeriodoCerrado $closedPeriod,
        private ReciboPredialAnnulment $propertyTax,
        private AvisoReciboCaja $notices,
    ) {
    }

    /** Con el AMS y el periodo cerrado de esa base. */
    public static function on(mysqli $connection): self
    {
        return new self($connection, new PeriodoCerrado($connection), new ReciboPredialAnnulment($connection), new AvisoReciboCaja($connection));
    }

    /**
     * Por qué este usuario no puede anular el recibo, o '' si puede.
     *
     * @param  string  $user  el documento del usuario (`$_SESSION['cedulausu']`)
     */
    public function refusal(int $number, string $user): string
    {
        return $this->refusalOf($number, $this->stored($number), $user);
    }

    /**
     * @param  string  $user  el documento del usuario, para el periodo cerrado
     * @return string cómo quedó el aviso a AMS, para mostrarlo; '' si no hay nada que avisarle
     *
     * @throws InvalidReciboCaja con el motivo, si no se anuló nada
     */
    public function annul(int $number, string $user, AuditContext $audit): string
    {
        OrigenRecibo::ensureColumns($this->connection);
        (new CopiaLiquidacion($this->connection))->ensureColumns();
        $this->notices->ensureTable();
        $documentType = null;
        $this->connection->begin_transaction();
        try {
            $row = $this->stored($number, ' FOR UPDATE');
            $refusal = $this->refusalOf($number, $row, $user);
            if ($row === null || $refusal !== '') {
                throw new InvalidReciboCaja($refusal);
            }

            // La fila de tesoreciboscaja por posición, como la lee ReciboPredialAnnulment.
            $receipt = [0 => (string) $number, 4 => (string) (int) $row['id_recaudo'], 10 => (string) $row['tipo']];
            $hasVoucher = $this->annulVoucher($number, WriteGuard::forUser($this->closedPeriod, $user));
            $taxpayer = new ContribuyenteRecibo($this->connection);
            $thirdParty = $taxpayer->label($taxpayer->of($number));
            $this->propertyTax->reopenLocally($receipt);
            if (isset(self::SETTLEMENTS[$receipt[10]])) {
                [$table, $key, $reopened] = self::SETTLEMENTS[$receipt[10]];
                Query::execute($this->connection, "UPDATE {$table} SET {$reopened} WHERE {$key} = ?", [$receipt[4]]);
            }
            Query::execute($this->connection, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?", [(string) $number]);
            (new AuditLog($this->connection))->record(ReciboCajaAudit::annulled($audit, $number, $row, $thirdParty, $hasVoucher));

            $documentType = $this->propertyTaxDocument($number, $receipt);
            if ($documentType !== null) {
                $this->notices->annulled($number, $documentType, (int) $receipt[4], substr($audit->recordedAt, 0, 10), $user);
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $documentType === null ? '' : $this->notices->tellAnnulled($number, $documentType, (int) $receipt[4]);
    }

    /**
     * El documento de AMS que pagó el recibo, o null si pagó otra cosa: no es de
     * predial, o es de un acuerdo de los de antes.
     *
     * @param  array<int, string>  $receipt
     */
    private function propertyTaxDocument(int $number, array $receipt): ?string
    {
        if ($receipt[10] !== TipoRecibo::PropertyTax->value || $this->propertyTax->agreementOf($number) !== null) {
            return null;
        }

        return OrigenRecibo::of($this->connection, $number)?->type
            ?? (new CopiaLiquidacion($this->connection))->documentType((int) $receipt[4])
            ?? DocumentoPredial::INVOICE;
    }

    /**
     * @param  array<string, mixed>|null  $row
     */
    private function refusalOf(int $number, ?array $row, string $user): string
    {
        return match (true) {
            $row === null => "El recibo {$number} no existe.",
            isset(ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']]) => "El recibo {$number} ya está ".ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']].'.',
            ! $this->closedPeriod->isOpenFor($user, (string) $row['fecha']) => "El recibo {$number} no se puede anular: su fecha está en un periodo cerrado.",
            default => $this->undoneInAms($number),
        };
    }

    /**
     * Lo que recaudó lo deshace AMS: aquí solo quedaría anulado de un lado.
     */
    private function undoneInAms(int $number): string
    {
        $origin = OrigenRecibo::of($this->connection, $number)
            ?? ($this->propertyTax->isAgreementPayment($number) ? new OrigenRecibo(OrigenRecibo::AGREEMENT_PAYMENT, '') : null);
        $reason = $origin?->undoneInAms() ?? '';

        return $reason === '' ? '' : "El recibo {$number} es {$reason}.";
    }

    /**
     * @return array<string, mixed>|null
     */
    private function stored(int $number, string $lock = ''): ?array
    {
        return Query::select(
            $this->connection,
            "SELECT fecha, CAST(id_recaudo AS CHAR) AS id_recaudo, tipo, estado, descripcion, valor FROM tesoreciboscaja WHERE id_recibos = ?{$lock}",
            [(string) $number],
        )[0] ?? null;
    }

    /**
     * @return bool si tenía comprobante activo
     *
     * @throws InvalidReciboCaja si la contabilidad no deja anularlo
     */
    private function annulVoucher(int $number, WriteGuard $guard): bool
    {
        $key = new ComprobanteKey(5, $number);
        if (! (new ComprobanteReader($this->connection))->activeHeaderExists($key)) {
            return false;
        }
        try {
            (new ComprobanteStore($this->connection))->annul($key, $guard);
        } catch (InvalidComprobanteWrite $e) {
            throw new InvalidReciboCaja($e->getMessage());
        }

        return true;
    }
}
