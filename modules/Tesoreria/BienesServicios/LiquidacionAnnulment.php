<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use mysqli;
use Throwable;

/**
 * Anula una liquidación de bienes y servicios que no tiene recaudo, junto con
 * su comprobante contable (tipo 41, con el número de la liquidación), en una
 * sola transacción.
 *
 * Diferencia deliberada: la página legacy quería anular el comprobante, pero
 * su UPDATE separaba las condiciones con una coma y nunca se ejecutaba. Como
 * ahora cambia la contabilidad, el periodo del comprobante debe estar abierto
 * para el usuario. Una liquidación sin comprobante activo (sin causación) se
 * anula sin esa revisión, como antes.
 */
final readonly class LiquidacionAnnulment
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @throws InvalidLiquidacion si no existe, ya tiene recaudo o ya está anulada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular: periodo cerrado o conciliación bancaria cerrada
     */
    public function annul(string $number, WriteGuard $guard, ?AuditContext $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            $settlement = Query::select($this->connection, 'SELECT fecha, tercero, concepto, estado, CAST(valortotal AS CHAR) AS valortotal FROM tesobienesservicios WHERE id_recaudo = ? FOR UPDATE', [$number])[0] ?? null;
            if ($settlement === null) {
                throw new InvalidLiquidacion("La liquidación {$number} no existe.");
            }
            $receipt = Query::select($this->connection, "SELECT id_recibos FROM teso_ingreso_bienes_servicios WHERE id_recaudo = ? AND estado = 'S' LIMIT 1", [$number])[0]['id_recibos'] ?? null;
            if ($receipt !== null) {
                throw new InvalidLiquidacion("La liquidación {$number} ya tiene el recaudo {$receipt} y no se puede anular.");
            }
            if ($settlement['estado'] !== 'S') {
                throw new InvalidLiquidacion("La liquidación {$number} ya está anulada.");
            }

            $store = new ComprobanteStore($this->connection);
            $voucher = new ComprobanteKey(LiquidacionRecorder::VOUCHER_TYPE, (int) $number);
            $hasVoucher = $store->reader()->activeHeaderExists($voucher);
            if ($hasVoucher) {
                $store->annul($voucher, $guard);
            }
            Query::execute($this->connection, "UPDATE tesobienesservicios SET estado = 'N' WHERE id_recaudo = ?", [$number]);
            if ($audit !== null) {
                $thirdParty = (string) $settlement['tercero'];
                (new AuditLog($this->connection))->record(LiquidacionAudit::annulled($audit, $number, [
                    'date' => (string) $settlement['fecha'],
                    'third_party' => trim($thirdParty.' - '.(new LegacyNames($this->connection))->thirdParty($thirdParty), ' -'),
                    'concept' => (string) $settlement['concepto'],
                    'total' => (string) $settlement['valortotal'],
                ], $hasVoucher));
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
