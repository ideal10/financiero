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
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use mysqli;
use Throwable;

/**
 * Anula un recibo de caja desde Ver, como lo hacía Anular recibo de caja
 * (teso-anularecibocaja.php): anula su comprobante (tipo 5, conservando los
 * valores), reabre lo que pagó (el espejo de predial o la cuota del acuerdo,
 * la declaración de industria y comercio o el otro recaudo), lo marca 'N' y,
 * si es de predial, pide a AMS reversar el pago de la factura.
 *
 * Todo va en una transacción y AMS de último, justo antes de confirmarla: si
 * algo falla no cambia nada. Las filas de presupuesto (`pptorecibocajappto`)
 * quedan como estaban; la ejecución de ingresos no cuenta las de un recibo
 * anulado.
 */
final readonly class ReciboCajaAnnulment
{
    /** `tesoabono.tipomovimiento` de un abono a un acuerdo de pago (AbonoAcuerdoService). */
    public const string AGREEMENT_PAYMENT_MOVEMENT = '201';

    /** Tipo de recibo => tabla y llave de lo que recauda. */
    private const array SETTLEMENTS = [
        '1' => ['tesoliquidapredial', 'idpredial'],
        '2' => ['tesoindustria', 'id_industria'],
        '3' => ['tesorecaudos', 'id_recaudo'],
    ];

    public function __construct(
        private mysqli $connection,
        private PeriodoCerrado $closedPeriod,
        private ReciboPredialAnnulment $propertyTax,
    ) {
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
     *
     * @throws InvalidReciboCaja con el motivo, si no se anuló nada
     */
    public function annul(int $number, string $user, AuditContext $audit): void
    {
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
            $thirdParty = $this->thirdParty($receipt[10], $receipt[4]);
            $this->propertyTax->reopenLocally($receipt);
            if ($receipt[10] === '2' || $receipt[10] === '3') {
                [$table, $key] = self::SETTLEMENTS[$receipt[10]];
                Query::execute($this->connection, "UPDATE {$table} SET estado = 'S' WHERE {$key} = ?", [$receipt[4]]);
            }
            Query::execute($this->connection, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?", [(string) $number]);
            (new AuditLog($this->connection))->record(ReciboCajaAudit::annulled($audit, $number, $row, $thirdParty, $hasVoucher));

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
     * @param  array<string, mixed>|null  $row
     */
    private function refusalOf(int $number, ?array $row, string $user): string
    {
        return match (true) {
            $row === null => "El recibo {$number} no existe.",
            isset(ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']]) => "El recibo {$number} ya está ".ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']].'.',
            ! $this->closedPeriod->isOpenFor($user, (string) $row['fecha']) => "El recibo {$number} no se puede anular: su fecha está en un periodo cerrado.",
            // Su liquidación es el número del abono, no una factura: AMS reversaría el pago de otra.
            $this->isAgreementPayment($number) => "El recibo {$number} es de un abono a un acuerdo de pago de predial, que AMS administra: se anula reversando el abono.",
            default => '',
        };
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

    private function isAgreementPayment(int $number): bool
    {
        return Query::select(
            $this->connection,
            'SELECT 1 AS found FROM tesoabono WHERE recibo = ? AND tipomovimiento = ? LIMIT 1',
            [(string) $number, self::AGREEMENT_PAYMENT_MOVEMENT],
        ) !== [];
    }

    /**
     * El contribuyente de lo que recaudó, "documento-nombre", para la auditoría.
     */
    private function thirdParty(string $type, string $settlement): string
    {
        if (! isset(self::SETTLEMENTS[$type])) {
            return '';
        }
        [$table, $key] = self::SETTLEMENTS[$type];
        $document = (string) (Query::select($this->connection, "SELECT tercero FROM {$table} WHERE {$key} = ? LIMIT 1", [$settlement])[0]['tercero'] ?? '');

        return trim($document.' - '.(new LegacyNames($this->connection))->thirdParty($document), ' -');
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
