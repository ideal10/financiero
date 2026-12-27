<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Egreso\FormaPago;
use mysqli;
use Throwable;

/**
 * Guarda, cambia, anula y refleja los pagos de recaudo a terceros: la cabecera
 * (`tesopagoterceros`), el detalle por documento (`…_det`) y su comprobante,
 * tipo 12 con el número del pago (PagoTercerosAsiento).
 *
 * `valor` es lo que sale del banco, ya ajustado a miles, y `diferencia` lo que
 * ese ajuste sumó o restó. La liquidación se hace aquí, con un candado: dos
 * usuarios a la vez no pagan lo mismo.
 */
final class PagoTercerosRecorder
{
    public const int VOUCHER_TYPE = 12;

    public const string AUDIT_FUNCTION = 'Pago Recaudo Terceros';

    public const string REFLECT_AUDIT_FUNCTION = 'Reflejar Pago Recaudo Terceros';

    public const string NOT_ALLOWED = 'No es posible %s: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ACTIVE = 'El pago está anulado: no se puede cambiar.';

    public const string NOTHING_OWED = 'No hay nada por pagar de esos conceptos en ese periodo.';

    public const string CHANGED = 'Lo que se debe cambió mientras llenaba el formulario: revise la nueva liquidación y guarde otra vez.';

    public const string BUSY = 'Otro usuario está guardando un pago a terceros: intente de nuevo en unos segundos.';

    public const string INCOMPLETE = 'El detalle guardado de este pago no suma lo que se pagó: reflejarlo dejaría incompleto su comprobante.';

    private const int LOCK_SECONDS = 10;

    private const array LINE_COLUMNS = ['Concepto', 'Documento', 'Cuenta', 'Centro de costo', 'Valor'];

    private const array HEADER_LABELS = [
        'fecha' => 'Fecha', 'desde' => 'Desde', 'hasta' => 'Hasta', 'tercero' => 'Tercero', 'concepto' => 'Concepto', 'valor' => 'Valor pagado',
        'ajuste' => 'Ajuste a miles', 'banco' => 'Cuenta de la que sale', 'cheque' => 'Cheque', 'transferencia' => 'Transferencia',
    ];

    private readonly PagoTercerosLiquidacion $settlement;

    private readonly PagoTercerosAsiento $entry;

    public function __construct(private readonly mysqli $connection, PagoTercerosCatalog $catalog, private readonly SaldoContable $funds)
    {
        $this->settlement = new PagoTercerosLiquidacion($connection, $catalog);
        $this->entry = new PagoTercerosAsiento($catalog);
    }

    /**
     * @return int el número del pago
     *
     * @throws InvalidPagoTerceros si la fecha está cerrada, no se debe nada o algo no se puede contabilizar
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(PagoTerceros $payment, WriteGuard $guard, AuditContext $audit): int
    {
        self::assertOpen($guard, [$payment->date], 'guardar');

        return $this->exclusively(function () use ($payment, $guard, $audit): int {
            [$header, $lines, $voucherLines] = $this->prepare($payment);
            $header['estado'] = 'S';
            Query::execute(
                $this->connection,
                'INSERT INTO tesopagoterceros ('.implode(', ', array_keys($header)).') VALUES ('.implode(', ', array_fill(0, count($header), '?')).')',
                array_values($header),
            );
            $number = (int) $this->connection->insert_id;
            $this->insertLines($number, $payment, $lines);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $payment->date, $payment->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(['Pago' => (string) $number] + $saved['fields'], self::LINE_COLUMNS, $saved['lines']));

            return $number;
        });
    }

    /**
     * Cambia un pago activo y vuelve a escribir su detalle y su comprobante.
     * Conserva el número y lo liquidado de los conceptos que siguen, salvo que
     * cambie el periodo o se pida recalcular.
     *
     * @throws InvalidPagoTerceros si está anulado, una de las fechas está cerrada, no se debe nada o algo no se puede contabilizar
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, PagoTerceros $payment, WriteGuard $guard, AuditContext $audit): void
    {
        $this->exclusively(function () use ($number, $payment, $guard, $audit): void {
            self::assertOpen($guard, [$this->lockActive($number), $payment->date], 'guardar');
            [$header, $lines, $voucherLines] = $this->prepare($payment, $number);

            $before = $this->snapshot($number);
            Query::execute(
                $this->connection,
                'UPDATE tesopagoterceros SET '.implode(' = ?, ', array_keys($header)).' = ? WHERE id_pago = ?',
                [...array_values($header), (string) $number],
            );
            Query::execute($this->connection, 'DELETE FROM tesopagoterceros_det WHERE id_pago = ?', [(string) $number]);
            $this->insertLines($number, $payment, $lines);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $payment->date, $payment->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(['Pago' => (string) $number], $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * Anula un pago activo con su detalle y su comprobante, si lo tiene: lo que
     * pagaba queda otra vez por pagar.
     *
     * @throws InvalidPagoTerceros si no existe, ya está anulado o su fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $this->exclusively(function () use ($number, $guard, $audit): void {
            self::assertOpen($guard, [$this->lockActive($number)], 'anular');
            $saved = $this->snapshot($number);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            foreach (['tesopagoterceros', 'tesopagoterceros_det'] as $table) {
                Query::execute($this->connection, "UPDATE {$table} SET estado = 'N' WHERE id_pago = ?", [(string) $number]);
            }

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(['Pago' => (string) $number] + $saved['fields'] + [
                'Estado' => 'Activo → Anulado',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
            ]));
        });
    }

    /**
     * Vuelve a escribir el comprobante desde lo guardado, sin tocar el pago:
     * antes, cada vez que se reflejaba se le sumaba otra vez el ajuste al valor.
     *
     * @throws InvalidPagoTerceros si está anulado, su fecha está cerrada o su detalle está incompleto
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function reflect(PagoTercerosDetail $saved, WriteGuard $guard, AuditContext $audit): void
    {
        $this->exclusively(function () use ($saved, $guard, $audit): void {
            self::assertOpen($guard, [$this->lockActive($saved->number)], 'reflejar');
            if (! $saved->isComplete()) {
                throw new InvalidPagoTerceros(self::INCOMPLETE);
            }
            $voucherLines = $this->entry->lines(
                $saved->thirdParty,
                new FormaPago($saved->paymentType, $saved->account, $saved->accountNumber, $saved->document),
                $saved->period->from,
                $saved->period->to,
                $saved->lines,
                $saved->difference(),
            );

            $before = $this->voucher($saved->number);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $saved->number), $saved->date, $saved->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);

            $this->audit($audit, AuditAction::Reflect, $saved->number, AuditDetail::changes(
                ['Pago' => (string) $saved->number, 'Fecha' => $saved->date, 'Valor pagado' => AuditDetail::amount($saved->value)],
                [],
                [],
                self::LINE_COLUMNS,
                $before,
                $this->voucher($saved->number),
            ), self::REFLECT_AUDIT_FUNCTION);
        });
    }

    /**
     * Liquida y arma lo que se va a escribir.
     *
     * @return array{0: array<string, string>, 1: list<PagoLinea>, 2: list<ComprobanteLine>} la cabecera, el detalle y el comprobante
     *
     * @throws InvalidPagoTerceros
     */
    private function prepare(PagoTerceros $payment, ?int $number = null): array
    {
        $method = $payment->payment ?? throw new InvalidPagoTerceros(PagoTerceros::NO_PAYMENT);
        $owed = $this->settlement->of($payment, $number);
        if ($owed->problems !== []) {
            throw new InvalidPagoTerceros(implode(' ', $owed->problems));
        }
        $total = $owed->total();
        $paid = $payment->paid($total);
        if ($total <= 0 || $paid <= 0) {
            throw new InvalidPagoTerceros(self::NOTHING_OWED);
        }
        if ($payment->expected !== null && abs($payment->expected - $paid) >= 0.01) {
            throw new InvalidPagoTerceros(self::CHANGED);
        }
        $difference = round($paid - $total, 2);
        $voucherLines = $this->entry->lines($payment->thirdParty, $method, $payment->from, $payment->to, $owed->lines, $difference);
        $refusal = $this->funds->refusalToSave($this->connection, SaldoContable::outgoing($voucherLines), $payment->date, $number === null ? null : new ComprobanteKey(self::VOUCHER_TYPE, $number));
        if ($refusal !== '') {
            throw new InvalidPagoTerceros($refusal);
        }

        return [
            [
                'tercero' => $payment->thirdParty,
                'banco' => $method->account,
                'cheque' => $method->type === FormaPago::CHEQUE ? $method->document : '',
                'transferencia' => $method->type === FormaPago::TRANSFER ? $method->document : '',
                'valor' => (string) $paid,
                'mes' => substr($payment->to, 5, 2),
                'concepto' => $payment->concept,
                'cc' => $owed->lines[0]->costCenter,
                'fecha' => $payment->date,
                'ajuste' => $payment->rounds ? '1' : '',
                'anos' => substr($payment->to, 0, 4),
                'desde' => $payment->from,
                'hasta' => $payment->to,
                'diferencia' => (string) $difference,
            ],
            $owed->lines,
            $voucherLines,
        ];
    }

    /**
     * @param  list<PagoLinea>  $lines
     */
    private function insertLines(int $number, PagoTerceros $payment, array $lines): void
    {
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesopagoterceros_det (id_pago, movimiento, tipo, valor, cuenta, estado, mes, anio, cc, destino, consecutivo, origen) VALUES (?, ?, ?, ?, ?, 'S', ?, ?, ?, ?, ?, ?)",
                [(string) $number, $line->concept->movement, $line->concept->kind, (string) $line->value, $line->account, substr($payment->to, 5, 2), substr($payment->to, 0, 4), $line->costCenter, $line->concept->destination, (string) $line->document, $line->source->value ?? ''],
            );
        }
    }

    /**
     * Bloquea la fila y da su fecha.
     *
     * @throws InvalidPagoTerceros
     */
    private function lockActive(int $number): string
    {
        $row = Query::select($this->connection, 'SELECT fecha, estado FROM tesopagoterceros WHERE id_pago = ? FOR UPDATE', [(string) $number])[0]
            ?? throw new InvalidPagoTerceros("El pago {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidPagoTerceros(self::NOT_ACTIVE);
        }

        return (string) $row['fecha'];
    }

    /**
     * Lo que la auditoría muestra y compara: la cabecera, el detalle y el
     * comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, 'SELECT * FROM tesopagoterceros WHERE id_pago = ?', [(string) $number])[0];
        $header['valor'] = AuditDetail::amount((float) $header['valor']);
        $header['ajuste'] = (string) $header['ajuste'] === '1' ? 'Sí ('.AuditDetail::amount((float) $header['diferencia']).')' : 'No';

        $lines = array_map(static fn (PagoLinea $line): array => [$line->concept->label(), $line->sourceLabel(), $line->account, $line->costCenter, AuditDetail::amount($line->value)], $this->settlement->stored($number));

        return ['fields' => AuditSnapshot::fields($header, self::HEADER_LABELS), 'lines' => [...$lines, ...$this->voucher($number)]];
    }

    /**
     * @return list<list<string>>
     */
    private function voucher(int $number): array
    {
        $lines = [];
        foreach (Query::select($this->connection, 'SELECT cuenta, centrocosto, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [(string) self::VOUCHER_TYPE, (string) $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, 'Comprobante', (string) $row['cuenta'], (string) $row['centrocosto'], AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        return $lines;
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail, string $function = self::AUDIT_FUNCTION): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, $function, (string) $number, $detail));
    }

    /**
     * @param  list<string>  $dates
     * @param  string  $action  lo que no se puede hacer: "guardar"
     *
     * @throws InvalidPagoTerceros
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $action): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidPagoTerceros(sprintf(self::NOT_ALLOWED, $action));
        }
    }

    /**
     * En una transacción y de a uno: entre ver qué se debe y guardarlo no se
     * puede meter otro pago.
     *
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     *
     * @throws InvalidPagoTerceros si otro usuario no termina a tiempo
     */
    private function exclusively(callable $write): mixed
    {
        $lock = "CONCAT(LEFT(DATABASE(), 40), ':pago-terceros')";
        if ((int) (Query::select($this->connection, "SELECT GET_LOCK({$lock}, ".self::LOCK_SECONDS.') AS ok')[0]['ok'] ?? 0) !== 1) {
            throw new InvalidPagoTerceros(self::BUSY);
        }
        try {
            $this->connection->begin_transaction();
            try {
                $result = $write();
                $this->connection->commit();

                return $result;
            } catch (Throwable $e) {
                $this->connection->rollback();

                throw $e;
            }
        } finally {
            Query::select($this->connection, "SELECT RELEASE_LOCK({$lock})");
        }
    }
}
