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
 * Reversa una liquidación pendiente: queda en R con la fecha y el concepto de
 * la reversión, y un comprobante (el tipo de la liquidación más 2000, con su
 * mismo número y la fecha de la reversión) lleva cada línea del comprobante de
 * la liquidación con débito y crédito cambiados y "reversion " antes del
 * detalle.
 *
 * Si se reversa en un año posterior, los ingresos de la liquidación ya se
 * cerraron: sus débitos van a la cuenta déficit (`dominios` CUENTA_DEFICIT).
 * Solo las cuentas de resultado (clases 4 a 7); las de balance, como lo
 * recaudado para terceros, no se cierran y vuelven a su propia cuenta. El
 * modelo legacy mandaba todos los débitos a la de déficit y dejaba viva la
 * cuenta por pagar.
 *
 * Se conserva, con su prueba: un valor negativo queda en 0 al cambiar de lado.
 *
 * No se reversa una liquidación con un cobro vigente aunque siga en estado S
 * (hay liquidaciones viejas así), ni una sin asiento contable activo.
 */
final class ReversionRecorder
{
    public const string NO_DEFICIT_ACCOUNT = 'Debe parametrizar primeramente la cuenta déficit para reversar otras vigencias';

    /** Primer dígito de las cuentas que se cierran al terminar el año. */
    private const array RESULT_CLASSES = ['4', '5', '6', '7'];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Las líneas que tendría el comprobante de la reversión, con las mismas
     * reglas con que se guarda y sin guardar nada. `deficit_account` es la
     * cuenta déficit si alguna línea la usa, o ''.
     *
     * @return array{lines: list<ComprobanteLine>, deficit_account: string}
     *
     * @throws InvalidReversion si no se puede reversar en esa fecha
     */
    public function preview(TipoLiquidacion $type, int $liquidation, string $date): array
    {
        $lines = $this->prepare($type, $liquidation, $date)['lines'];
        $deficitAccount = $this->deficitAccount();

        return [
            'lines' => $lines,
            'deficit_account' => $deficitAccount !== '' && in_array($deficitAccount, array_map(static fn (ComprobanteLine $line): string => $line->account, $lines), true) ? $deficitAccount : '',
        ];
    }

    /**
     * @throws InvalidReversion si no existe, no está pendiente, ya se cobró, no tiene comprobante, la fecha es anterior o falta la cuenta déficit
     * @throws InvalidComprobanteWrite si el comprobante no se puede guardar (periodo cerrado, descuadrado)
     */
    public function record(TipoLiquidacion $type, NuevaReversion $reversal, WriteGuard $guard, AuditContext $audit): void
    {
        $this->connection->begin_transaction();
        try {
            ['liquidation' => $liquidation, 'lines' => $lines] = $this->prepare($type, $reversal->liquidation, $reversal->date);

            Query::execute(
                $this->connection,
                "UPDATE {$type->table()} SET fecha_reversion = ?, concepto_reversion = ?, estado = 'R' WHERE id_recaudo = ? AND estado = 'S'".($type->hasMovementType() ? " AND tipo_mov = '101'" : ''),
                [$reversal->date, $reversal->concept, $reversal->liquidation],
            );
            $this->saveVoucher(new ComprobanteKey($type->reversalVoucherType(), $reversal->liquidation), $reversal, $lines, $guard);
            (new AuditLog($this->connection))->record(self::auditEntry($type, $reversal, $liquidation, $lines, $audit));

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * La liquidación, que dentro de una transacción queda bloqueada, y las
     * líneas de su reversión.
     *
     * @return array{liquidation: array{fecha: string, tercero: string, valortotal: string, concepto: string}, lines: list<ComprobanteLine>}
     *
     * @throws InvalidReversion
     */
    private function prepare(TipoLiquidacion $type, int $number, string $date): array
    {
        $liquidation = $this->pendingLiquidation($type, $number);
        if ($date < $liquidation['fecha']) {
            throw new InvalidReversion('La fecha de reversión no puede ser anterior a la de la liquidación ('.self::shortDate($liquidation['fecha']).').');
        }

        $reader = new ComprobanteReader($this->connection);
        $key = new ComprobanteKey($type->voucherType(), $number);
        $voucherLines = $reader->activeHeaderExists($key) ? $reader->lines($key) : [];
        if ($voucherLines === []) {
            throw new InvalidReversion("La liquidación {$number} no tiene un asiento contable activo que reversar. Si no se va a recaudar, anúlela desde su pantalla.");
        }

        $isLaterYear = (int) substr($liquidation['fecha'], 0, 4) < (int) substr($date, 0, 4);
        $deficitAccount = $isLaterYear ? $this->deficitAccount() : '';
        $lines = [];
        foreach ($voucherLines as $line) {
            $usesDeficit = $isLaterYear && (float) $line->credit > 0 && in_array(substr($line->account, 0, 1), self::RESULT_CLASSES, true);
            if ($usesDeficit && $deficitAccount === '') {
                throw new InvalidReversion(self::NO_DEFICIT_ACCOUNT);
            }
            $lines[] = self::reversed($line, $usesDeficit ? $deficitAccount : $line->account);
        }

        return ['liquidation' => $liquidation, 'lines' => $lines];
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
        $collections = $type->collections();
        if (Query::select($this->connection, "SELECT 1 FROM {$collections['table']} c WHERE c.{$collections['column']} = ? AND {$collections['condition']} LIMIT 1", [$number]) !== []) {
            throw new InvalidReversion("La liquidación {$number} ya tiene recaudo: no se puede reversar.");
        }

        return [
            'fecha' => (string) $row['fecha'],
            'tercero' => (string) $row['tercero'],
            'valortotal' => (string) $row['valortotal'],
            'concepto' => (string) $row['concepto'],
        ];
    }

    /**
     * Si la liquidación ya tuvo una reversión que se anuló, el comprobante
     * nuevo reemplaza al anulado: con el mismo número, sus líneas quedarían
     * mezcladas.
     *
     * @param  list<ComprobanteLine>  $lines
     *
     * @throws InvalidComprobanteWrite
     */
    private function saveVoucher(ComprobanteKey $key, NuevaReversion $reversal, array $lines, WriteGuard $guard): void
    {
        $store = new ComprobanteStore($this->connection);
        $reader = $store->reader();
        if ($reader->headerDates($key) !== [] && ! $reader->activeHeaderExists($key)) {
            $store->rewrite($key, $reversal->date, $reversal->concept, $lines, CabeceraTotals::DebitCredit, $guard);

            return;
        }
        $store->create($key->type, $key->number, $reversal->date, $reversal->concept, $lines, CabeceraTotals::DebitCredit, $guard);
    }

    private function deficitAccount(): string
    {
        $row = Query::select($this->connection, "SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_DEFICIT' LIMIT 1")[0] ?? null;

        return trim((string) ($row['valor_inicial'] ?? ''));
    }

    /**
     * The line with its sides swapped as the legacy loop did (a side only
     * when it is above 0), on the account given.
     */
    private static function reversed(ComprobanteLine $line, string $account): ComprobanteLine
    {
        return ComprobanteLine::of(
            $account,
            $line->thirdParty,
            $line->costCenter,
            'reversion '.$line->detail,
            max(0.0, (float) $line->credit),
            max(0.0, (float) $line->debit),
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
