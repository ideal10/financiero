<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use Throwable;

/**
 * Anula una reversión hecha por error: la liquidación vuelve a quedar pendiente
 * de recaudo (S), sin fecha ni concepto de reversión, y se anula el comprobante
 * de la reversión. El de la liquidación nunca se tocó, así que sigue vigente.
 *
 * La liquidación no conserva rastro de la reversión anulada: queda en la
 * auditoría, con su fecha, su motivo y sus líneas. La fila 301 de una reversión
 * de las páginas legacy pasa a N.
 */
final class ReversionAnnulment
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @throws InvalidReversion si la liquidación no existe o no está reversada
     * @throws InvalidComprobanteWrite si el periodo está cerrado en la fecha de la reversión o el comprobante no se puede anular
     */
    public function annul(TipoLiquidacion $type, int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $this->connection->begin_transaction();
        try {
            $reversal = $this->reversed($type, $number);
            $guard->assertOpen([$reversal['date']]);

            $key = new ComprobanteKey($type->reversalVoucherType(), $number);
            $reader = new ComprobanteReader($this->connection);
            $lines = $reader->lines($key);
            // Una reversión sin comprobante activo no tiene nada que anular allí.
            $hasVoucher = $reader->activeHeaderExists($key);
            if ($hasVoucher) {
                (new ComprobanteStore($this->connection))->annul($key, $guard);
            }

            $movement = $type->hasMovementType() ? " AND tipo_mov = '101'" : '';
            Query::execute($this->connection, "UPDATE {$type->table()} SET estado = 'S', fecha_reversion = NULL, concepto_reversion = NULL WHERE id_recaudo = ? AND estado = 'R'{$movement}", [$number]);
            if ($type->hasMovementType()) {
                Query::execute($this->connection, "UPDATE {$type->table()} SET estado = 'N' WHERE id_recaudo = ? AND tipo_mov = '301'", [$number]);
            }

            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Annul,
                $type->title(),
                (string) $number,
                new AuditDetail(
                    [
                        'Liquidación' => (string) $number,
                        'Tercero' => $reversal['third_party'],
                        'Valor' => AuditDetail::amount($reversal['value']),
                        'Estado' => 'Reversada → Pendiente de recaudo',
                        'Fecha reversión anulada' => $reversal['date'],
                        'Concepto reversión anulada' => $reversal['concept'],
                        'Comprobante' => $hasVoucher ? "{$key->type} - {$number}: Activo → Anulado" : 'No tenía comprobante activo',
                    ],
                    ['Cuenta', 'Tercero', 'C. costo', 'Detalle', 'Débito', 'Crédito'],
                    array_map(static fn (ComprobanteLine $line): array => [
                        $line->account,
                        $line->thirdParty,
                        $line->costCenter,
                        $line->detail,
                        AuditDetail::amount((float) $line->debit),
                        AuditDetail::amount((float) $line->credit),
                    ], $lines),
                ),
            ));

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * La liquidación reversada, bloqueada. La fecha es la de la reversión: la
     * suya, la de la fila 301 legacy o, si no hay ninguna, la de la liquidación.
     *
     * @return array{date: string, concept: string, third_party: string, value: float}
     *
     * @throws InvalidReversion
     */
    private function reversed(TipoLiquidacion $type, int $number): array
    {
        $isLegacyKept = $type->hasMovementType();
        $row = Query::select(
            $this->connection,
            "SELECT fecha, fecha_reversion, concepto_reversion, tercero, CAST(valortotal AS CHAR) AS valortotal, estado FROM {$type->table()} WHERE id_recaudo = ?".($isLegacyKept ? " AND tipo_mov = '101'" : '').' FOR UPDATE',
            [$number],
        )[0] ?? null;
        if ($row === null || $row['estado'] !== 'R') {
            throw new InvalidReversion("La liquidación {$number} no existe o no está reversada.");
        }
        $legacy = $isLegacyKept
            ? (Query::select($this->connection, "SELECT fecha, concepto FROM {$type->table()} WHERE id_recaudo = ? AND tipo_mov = '301'", [$number])[0] ?? null)
            : null;

        return [
            'date' => (string) ($row['fecha_reversion'] ?? $legacy['fecha'] ?? $row['fecha']),
            'concept' => (string) ($row['concepto_reversion'] ?? $legacy['concepto'] ?? ''),
            'third_party' => (string) $row['tercero'],
            'value' => (float) $row['valortotal'],
        ];
    }
}
