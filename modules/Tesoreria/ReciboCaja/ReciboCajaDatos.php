<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use mysqli;
use Throwable;

/**
 * Cambia desde Ver el contribuyente y el concepto de un recibo de caja, con los
 * de su comprobante (tipo 5): el tercero de todas sus líneas y el concepto del
 * encabezado. Los valores, las cuentas y los rubros no cambian; la liquidación
 * tampoco (ver ContribuyenteRecibo).
 */
final readonly class ReciboCajaDatos
{
    public function __construct(
        private mysqli $connection,
        private PeriodoCerrado $closedPeriod,
    ) {
    }

    /**
     * Por qué este usuario no puede cambiarlos, o '' si puede.
     *
     * @param  string  $user  el documento del usuario (`$_SESSION['cedulausu']`)
     */
    public function refusal(int $number, string $user): string
    {
        return $this->refusalOf($number, $this->stored($number), $user);
    }

    /**
     * @param  string|null  $thirdParty  el documento del contribuyente; null si no cambia
     * @param  string|null  $concept  null si no cambia
     * @param  string  $user  el documento del usuario, para el periodo cerrado
     *
     * @throws InvalidReciboCaja con el motivo, si no se cambió nada
     */
    public function change(int $number, ?string $thirdParty, ?string $concept, string $user, AuditContext $audit): void
    {
        $concept = $concept === null ? null : trim($concept);
        if ($concept === '') {
            throw new InvalidReciboCaja('Escriba el concepto del recibo.');
        }
        ConceptoRecibo::assertFits($concept ?? '');

        $this->connection->begin_transaction();
        try {
            $row = $this->stored($number, ' FOR UPDATE');
            $refusal = $this->refusalOf($number, $row, $user);
            if ($row === null || $refusal !== '') {
                throw new InvalidReciboCaja($refusal);
            }

            $taxpayer = new ContribuyenteRecibo($this->connection);
            $current = $taxpayer->of($number);
            $before = ['Contribuyente' => $taxpayer->label($current), 'Concepto' => (string) $row['descripcion']];
            $after = $before;
            if ($thirdParty !== null) {
                $thirdParty = $taxpayer->active($thirdParty);
                $after['Contribuyente'] = $taxpayer->label($thirdParty);
            }
            if ($concept !== null) {
                $after['Concepto'] = $concept;
            }
            if ($after === $before) {
                throw new InvalidReciboCaja('No cambió el contribuyente ni el concepto.');
            }

            Query::execute(
                $this->connection,
                'UPDATE tesoreciboscaja SET contribuyente = ?, descripcion = ? WHERE id_recibos = ?',
                [$thirdParty ?? (string) $row['contribuyente'], $concept ?? (string) $row['descripcion'], (string) $number],
            );
            [$voucherBefore, $voucherAfter] = $this->changeVoucher($number, $thirdParty, $concept, WriteGuard::forUser($this->closedPeriod, $user), $taxpayer);
            (new AuditLog($this->connection))->record(ReciboCajaAudit::dataChanged($audit, $number, $row, $before + $voucherBefore, $after + $voucherAfter));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * Pasa el cambio al comprobante, si tiene uno activo.
     *
     * @return array{array<string, string>, array<string, string>} lo que tenía y lo que queda, para la auditoría
     *
     * @throws InvalidReciboCaja si la contabilidad no deja cambiarlo
     */
    private function changeVoucher(int $number, ?string $thirdParty, ?string $concept, WriteGuard $guard, ContribuyenteRecibo $taxpayer): array
    {
        $key = new ComprobanteKey(ContabilizacionContext::VOUCHER_TYPE, $number);
        $store = new ComprobanteStore($this->connection);
        $voucher = $store->reader()->activeHeader($key);
        if ($voucher === null) {
            return [[], []];
        }

        $before = [];
        $after = [];
        try {
            if ($concept !== null) {
                $before['Concepto del comprobante contable'] = $voucher->concept;
                $after['Concepto del comprobante contable'] = $concept;
                $store->updateHeader($key, $voucher->date, $concept, $guard);
            }
            if ($thirdParty !== null) {
                $documents = array_unique(array_map(static fn (ComprobanteLine $line): string => $line->thirdParty, $store->reader()->lines($key)));
                $before['Tercero del comprobante contable'] = implode(', ', array_map($taxpayer->label(...), $documents));
                $after['Tercero del comprobante contable'] = $taxpayer->label($thirdParty);
                $store->reassignThirdParty($key, $thirdParty, $guard);
            }
        } catch (InvalidComprobanteWrite $e) {
            throw new InvalidReciboCaja($e->getMessage());
        }

        return [$before, $after];
    }

    /**
     * @param  array<string, mixed>|null  $row
     */
    private function refusalOf(int $number, ?array $row, string $user): string
    {
        return match (true) {
            $row === null => "El recibo {$number} no existe.",
            isset(ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']]) => "El recibo {$number} ya está ".ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']].'.',
            ! $this->closedPeriod->isOpenFor($user, (string) $row['fecha']) => "El contribuyente y el concepto del recibo {$number} no se pueden cambiar: su fecha está en un periodo cerrado.",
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
            "SELECT fecha, CAST(id_recaudo AS CHAR) AS id_recaudo, tipo, estado, descripcion, contribuyente, valor FROM tesoreciboscaja WHERE id_recibos = ?{$lock}",
            [(string) $number],
        )[0] ?? null;
    }
}
