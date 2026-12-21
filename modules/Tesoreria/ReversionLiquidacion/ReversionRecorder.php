<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use Throwable;

/**
 * Reverses a pending liquidation as the legacy Reversion*Model::insertReversion*()
 * did: the liquidation gets estado R with the reversal's date and concept,
 * and a reversal voucher (the liquidation's type plus 2000, same number,
 * dated on the reversal) carries every line of the liquidation's voucher
 * with debit and credit swapped and "reversion " before its detail. In a
 * later year than the liquidation's, the lines that become debits post to
 * the deficit account (`dominios` CUENTA_DEFICIT).
 *
 * Kept on purpose, each with a test: a negative amount becomes 0 on the
 * other side (the legacy `> 0` checks); the voucher concept is the cleaned
 * one while the liquidation keeps the concept as typed.
 *
 * Fixed: the server checks that the liquidation is still pending (the legacy
 * screen reversed whatever number it was sent), reads its date from the
 * database instead of the form, refuses a reversal dated before the
 * liquidation, asks for the deficit account in ingresos internos too (it
 * posted the lines with a blank account) and writes the audit entry with its
 * detail in the same transaction (the legacy one went through another
 * connection, without detail).
 */
final class ReversionRecorder
{
    public const string NO_DEFICIT_ACCOUNT = 'Debe parametrizar primeramente la cuenta déficit para reversar otras vigencias';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @throws InvalidReversion when the liquidation does not exist, is not pending, the date is before it or the deficit account is missing
     * @throws InvalidComprobanteWrite when the voucher store refuses the reversal voucher (closed period, no lines, unbalanced)
     */
    public function record(TipoLiquidacion $type, NuevaReversion $reversal, WriteGuard $guard, AuditContext $audit): void
    {
        $this->connection->begin_transaction();
        try {
            $liquidation = $this->pendingLiquidation($type, $reversal->liquidation);
            if ($reversal->date < $liquidation['fecha']) {
                throw new InvalidReversion('La fecha de reversión no puede ser anterior a la de la liquidación ('.self::shortDate($liquidation['fecha']).').');
            }

            $isLaterYear = (int) substr($liquidation['fecha'], 0, 4) < (int) substr($reversal->date, 0, 4);
            $deficitAccount = $isLaterYear ? $this->deficitAccount() : '';
            if ($isLaterYear && $deficitAccount === '') {
                throw new InvalidReversion(self::NO_DEFICIT_ACCOUNT);
            }

            $lines = array_map(
                fn (ComprobanteLine $line): ComprobanteLine => self::reversed($line, $isLaterYear ? $deficitAccount : null),
                (new ComprobanteReader($this->connection))->lines(new ComprobanteKey($type->voucherType(), $reversal->liquidation)),
            );

            Query::execute(
                $this->connection,
                "UPDATE {$type->table()} SET fecha_reversion = ?, concepto_reversion = ?, estado = 'R' WHERE id_recaudo = ? AND estado = 'S'".($type->hasMovementType() ? " AND tipo_mov = '101'" : ''),
                [$reversal->date, $reversal->concept, $reversal->liquidation],
            );
            (new ComprobanteStore($this->connection))->create(
                $type->reversalVoucherType(),
                $reversal->liquidation,
                $reversal->date,
                $reversal->voucherConcept,
                $lines,
                CabeceraTotals::DebitCredit,
                $guard,
            );
            (new AuditLog($this->connection))->record(self::auditEntry($type, $reversal, $liquidation, $lines, $audit));

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * The liquidation's 101 row, locked, when it may be reversed.
     *
     * @return array{fecha: string, tercero: string, valortotal: string, concepto: string}
     *
     * @throws InvalidReversion
     */
    private function pendingLiquidation(TipoLiquidacion $type, int $number): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT fecha, tercero, CAST(valortotal AS CHAR) AS valortotal, concepto, estado FROM {$type->table()} WHERE id_recaudo = ?".($type->hasMovementType() ? " AND tipo_mov = '101'" : '').' FOR UPDATE',
            [$number],
        )[0] ?? null;
        if ($row === null) {
            throw new InvalidReversion("La liquidación {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidReversion("La liquidación {$number} no está activa sin pagar: no se puede reversar.");
        }
        if ($type->excludesCollected() && Query::select($this->connection, 'SELECT 1 FROM tesorecaudotransferencia WHERE idcomp = ? LIMIT 1', [$number]) !== []) {
            throw new InvalidReversion("La liquidación {$number} ya tiene recaudo: no se puede reversar.");
        }

        return [
            'fecha' => (string) $row['fecha'],
            'tercero' => (string) $row['tercero'],
            'valortotal' => (string) $row['valortotal'],
            'concepto' => (string) $row['concepto'],
        ];
    }

    private function deficitAccount(): string
    {
        $row = Query::select($this->connection, "SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_DEFICIT' LIMIT 1")[0] ?? null;

        return trim((string) ($row['valor_inicial'] ?? ''));
    }

    /**
     * The line with its sides swapped as the legacy loop did (a side only
     * when it is above 0) and, in a later year, its new debit on the
     * deficit account.
     */
    private static function reversed(ComprobanteLine $line, ?string $deficitAccount): ComprobanteLine
    {
        $debit = (float) $line->credit > 0 ? (float) $line->credit : 0.0;
        $credit = (float) $line->debit > 0 ? (float) $line->debit : 0.0;

        return ComprobanteLine::of(
            $deficitAccount !== null && $debit > 0 ? $deficitAccount : $line->account,
            $line->thirdParty,
            $line->costCenter,
            'reversion '.$line->detail,
            $debit,
            $credit,
        );
    }

    /**
     * @param  array{fecha: string, tercero: string, valortotal: string, concepto: string}  $liquidation
     * @param  list<ComprobanteLine>  $lines
     */
    private static function auditEntry(TipoLiquidacion $type, NuevaReversion $reversal, array $liquidation, array $lines, AuditContext $audit): AuditEntry
    {
        return new AuditEntry(
            $audit,
            AuditAction::Reverse,
            $type->title(),
            (string) $reversal->liquidation,
            new AuditDetail(
                [
                    'Liquidación' => (string) $reversal->liquidation,
                    'Fecha liquidación' => self::shortDate($liquidation['fecha']),
                    'Tercero' => $liquidation['tercero'],
                    'Valor' => AuditDetail::amount((float) $liquidation['valortotal']),
                    'Concepto liquidación' => $liquidation['concepto'],
                    'Estado' => 'Activa → Reversada',
                    'Fecha reversión' => self::shortDate($reversal->date),
                    'Concepto reversión' => $reversal->concept,
                    'Comprobante' => $type->reversalVoucherType().' - '.$reversal->liquidation,
                ],
                ['Cuenta', 'Tercero', 'C. costo', 'Detalle', 'Débito', 'Crédito'],
                array_map(fn (ComprobanteLine $line): array => [
                    $line->account,
                    $line->thirdParty,
                    $line->costCenter,
                    $line->detail,
                    AuditDetail::amount((float) $line->debit),
                    AuditDetail::amount((float) $line->credit),
                ], $lines),
            ),
        );
    }

    /** Y-m-d → d/m/Y. */
    private static function shortDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
