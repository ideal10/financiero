<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use Throwable;

/**
 * Saves a commission refund as the Guardar button of
 * teso-devolucion-comision-crear.php did (DevolucionComisionModel):
 * - the refund in `teso_devolucion_comision` (estado S), with the
 *   obligation's value (to pay minus withholdings) and the bank's
 *   accounting account; the number is the table's AUTO_INCREMENT;
 * - its voucher, type 49 with the refund's number, dated and described as
 *   the refund: a debit to the bank's accounting account and a credit to
 *   the debit account (`cuenta_deb`) of the obligation's first active
 *   account row (`tesoordenpago_cuenta`, by id), both for the refund's
 *   value, for the obligation's beneficiary, in the cost center of that
 *   row's budget section (`centrocostos_seccionpresupuestal`, empty when it
 *   has none), described "Devolucion de comision";
 * - the audit entries "Crear" (AuditoriaDevolucionLog).
 *
 * Kept from the legacy screen: the obligation must have no active refund
 * and the value may not exceed the obligation's. Unlike it, these are
 * checked on the server too, the obligation's value, beneficiary and the
 * bank's accounting account are read here instead of trusting the form,
 * and the refund, its voucher and its audit are saved in one transaction
 * (the legacy refund and voucher went through two connections).
 *
 * Al guardar se bloquea la obligación, para que dos personas no la devuelvan
 * a la vez, y se rechaza una sin cuenta contable débito: su comprobante
 * quedaba con la cuenta del crédito vacía.
 */
final class DevolucionComisionRecorder
{
    public const int VOUCHER_TYPE = 49;

    public const string VOUCHER_LINE_DETAIL = 'Devolucion de comision';

    public const string NOT_AVAILABLE = 'La obligación no existe o ya tiene una devolución activa.';

    public const string BANK_NOT_FOUND = 'La cuenta bancaria no existe o no está activa.';

    public const string NO_ACCOUNT = 'La obligación no tiene cuenta contable débito: no se puede contabilizar su devolución.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly DevolucionComisionCatalog $catalog,
    ) {
    }

    /**
     * @return int the refund's number
     *
     * @throws InvalidDevolucionComision when the obligation or the bank account cannot be used, or the value is too high
     * @throws InvalidComprobanteWrite when the voucher store refuses the voucher (closed period…)
     */
    public function record(DevolucionComision $refund, WriteGuard $guard, AuditoriaDevolucion $audit): int
    {
        $obligation = $this->catalog->obligation($refund->obligation);
        if ($obligation === null) {
            throw new InvalidDevolucionComision(self::NOT_AVAILABLE);
        }
        if ($refund->value > $obligation->value) {
            throw new InvalidDevolucionComision(DevolucionComision::TOO_HIGH);
        }
        $bank = $this->catalog->bankAccount($refund->bankAccountNumber);
        if ($bank === null) {
            throw new InvalidDevolucionComision(self::BANK_NOT_FOUND);
        }

        [$creditAccount, $costCenter] = $this->obligationAccount($obligation->number);
        if (trim($creditAccount) === '') {
            throw new InvalidDevolucionComision(self::NO_ACCOUNT);
        }

        $this->connection->begin_transaction();
        try {
            $this->lockObligation($obligation->number);
            Query::execute(
                $this->connection,
                "INSERT INTO teso_devolucion_comision (fecha, cod_obligacion, valor_obligacion, valor_devolucion, cuenta_bancaria, cuenta_contable, detalle, estado) VALUES (?, ?, ?, ?, ?, ?, ?, 'S')",
                [$refund->date, $obligation->number, (string) round($obligation->value, 2), (string) $refund->value, $bank->number, $bank->account, $refund->detail],
            );
            $number = (int) $this->connection->insert_id;

            (new ComprobanteStore($this->connection))->create(
                self::VOUCHER_TYPE,
                $number,
                $refund->date,
                $refund->detail,
                [
                    ComprobanteLine::of($bank->account, $obligation->thirdParty, $costCenter, self::VOUCHER_LINE_DETAIL, $refund->value, 0.0),
                    ComprobanteLine::of($creditAccount, $obligation->thirdParty, $costCenter, self::VOUCHER_LINE_DETAIL, 0.0, $refund->value),
                ],
                CabeceraTotals::DebitCredit,
                $guard,
            );

            (new AuditoriaDevolucionLog($this->connection))->record($audit, AuditAction::Create, $number, new AuditDetail([
                'Devolución' => (string) $number,
                'Fecha' => $refund->date,
                'Obligación' => $obligation->number,
                'Beneficiario' => trim($obligation->thirdParty.' - '.$obligation->thirdPartyName, ' -'),
                'Valor obligación' => AuditDetail::amount($obligation->value),
                'Valor devolución' => AuditDetail::amount($refund->value),
                'Cuenta bancaria' => trim($bank->number.' - '.$bank->bank, ' -'),
                'Detalle' => $refund->detail,
            ], ['Cuenta', 'Centro de costo', 'Débito', 'Crédito'], [
                [$bank->account, $costCenter, AuditDetail::amount($refund->value), AuditDetail::amount(0.0)],
                [$creditAccount, $costCenter, AuditDetail::amount(0.0), AuditDetail::amount($refund->value)],
            ]));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }

    /**
     * @throws InvalidDevolucionComision si otra persona devolvió la obligación entre la consulta y el guardado
     */
    private function lockObligation(string $obligation): void
    {
        Query::select($this->connection, "SELECT id_orden FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201' FOR UPDATE", [$obligation]);
        if (Query::select($this->connection, "SELECT id FROM teso_devolucion_comision WHERE cod_obligacion = ? AND estado <> 'N' LIMIT 1 FOR UPDATE", [$obligation]) !== []) {
            throw new InvalidDevolucionComision(self::NOT_AVAILABLE);
        }
    }

    /**
     * The debit account of the obligation's first active account row and the
     * cost center of its budget section.
     *
     * @return array{0: string, 1: string}
     */
    private function obligationAccount(string $obligation): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT cuenta_deb, seccion_presupuestal FROM tesoordenpago_cuenta WHERE id_orden = ? AND estado = 'S' ORDER BY id LIMIT 1",
            [$obligation],
        )[0] ?? [];
        $costCenter = Query::select(
            $this->connection,
            'SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp = ? LIMIT 1',
            [(string) ($row['seccion_presupuestal'] ?? '')],
        )[0]['id_cc'] ?? '';

        return [(string) ($row['cuenta_deb'] ?? ''), (string) $costCenter];
    }
}
