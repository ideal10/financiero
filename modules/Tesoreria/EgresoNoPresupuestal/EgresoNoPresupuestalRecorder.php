<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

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
 * Guarda, cambia y anula los egresos no presupuestales: la cabecera
 * (`tesopagotercerosvigant`), lo que se paga (`…_det`), las retenciones que se
 * practican (`…_retenciones`), los rubros de ingresos que afectan las propias
 * (`pptoretencionotrosegresos`, EgresoNoPresupuestalAfectacion) y su comprobante,
 * tipo 15 con el número del egreso (EgresoNoPresupuestalAsiento).
 *
 * Se conserva de la pantalla anterior, cada cosa con su prueba: el valor de la
 * cabecera es lo que se paga sin descontar las retenciones; `cc` es el centro
 * de costo de la primera línea; la fecha no tiene que seguir el orden de los
 * números; lo que se paga no afecta el presupuesto.
 *
 * Cambia a propósito (docs/es/tesoreria/egreso-no-presupuestal.md): uno anulado no
 * se puede editar (antes, guardarlo lo volvía a activar); editar conserva el modo
 * y el medio de pago, la resolución y su archivo, que antes se borraban; el
 * número lo pone la base, y dos usuarios a la vez no chocan; las retenciones
 * propias afectan el presupuesto de ingresos, que antes no se escribía aunque la
 * ejecución ya lo leía.
 */
final class EgresoNoPresupuestalRecorder
{
    public const int VOUCHER_TYPE = 15;

    public const string AUDIT_FUNCTION = 'Otros Egresos';

    public const string NOT_ALLOWED = 'No es posible guardar: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ALLOWED_TO_ANNUL = 'No es posible anular: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ACTIVE = 'El egreso está anulado: no se puede cambiar.';

    /** Con este `tipo` leen las filas del egreso la ejecución de ingresos y los demás informes. */
    public const string BUDGET_TYPE = 'egreso';

    /** Así quedaba "sin fecha de resolución": la columna no admite nulos. */
    private const string NO_DATE = '0000-00-00';

    private const array LINE_COLUMNS = ['Tipo', 'Concepto o cuenta', 'Centro de costo', 'Valor'];

    private const array HEADER_LABELS = [
        'fecha' => 'Fecha', 'tercero' => 'Tercero', 'concepto' => 'Concepto', 'valor' => 'Valor', 'modopago' => 'Modo de pago',
        'banco' => 'Cuenta de la que sale', 'cheque' => 'Cheque', 'transferencia' => 'Transferencia', 'mediopago' => 'Medio de pago',
        'numero_resolucion' => 'Resolución', 'fecha_resolucion' => 'Fecha de la resolución', 'archivo' => 'Archivo',
    ];

    private readonly EgresoNoPresupuestalAsiento $entry;

    private readonly EgresoNoPresupuestalAfectacion $budget;

    public function __construct(private readonly mysqli $connection, EgresoNoPresupuestalCatalog $catalog, private readonly SaldoContable $funds)
    {
        $this->entry = new EgresoNoPresupuestalAsiento($catalog);
        $this->budget = new EgresoNoPresupuestalAfectacion($catalog);
    }

    /**
     * @param  string  $file  el nombre con que quedó guardado el archivo de la resolución
     * @return int el número del egreso
     *
     * @throws InvalidEgresoNoPresupuestal si la fecha está cerrada o algo no se puede contabilizar
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(EgresoNoPresupuestal $egreso, WriteGuard $guard, AuditContext $audit, string $file = ''): int
    {
        self::assertOpen($guard, [$egreso->date], self::NOT_ALLOWED);
        $payment = self::payment($egreso);
        $accounts = $this->entry->accounts($egreso);
        $voucherLines = $this->entry->lines($egreso, $payment, $accounts);
        $budgetRows = $this->budget->rows($egreso);

        return $this->atomically(function () use ($egreso, $payment, $accounts, $voucherLines, $budgetRows, $guard, $audit, $file): int {
            $this->assertFunds($voucherLines, $egreso->date);
            $header = [...self::header($egreso, $payment), 'mes' => '', 'estado' => 'S', 'archivo' => $file];
            Query::execute(
                $this->connection,
                'INSERT INTO tesopagotercerosvigant ('.implode(', ', array_keys($header)).') VALUES ('.implode(', ', array_fill(0, count($header), '?')).')',
                array_values($header),
            );
            $number = (int) $this->connection->insert_id;
            $this->insertLines($number, $egreso, $accounts);
            $this->insertBudget($number, $egreso->date, $budgetRows);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $egreso->date, $egreso->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(['Egreso' => (string) $number] + $saved['fields'], self::LINE_COLUMNS, $saved['lines']));

            return $number;
        });
    }

    /**
     * Cambia un egreso activo y vuelve a escribir lo que se paga, sus
     * retenciones, los rubros que afectan y su comprobante. Conserva el número.
     *
     * @param  string|null  $file  el archivo de la resolución; null conserva el que tenía
     *
     * @throws InvalidEgresoNoPresupuestal si está anulado, una de las fechas está cerrada o algo no se puede contabilizar
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, EgresoNoPresupuestal $egreso, WriteGuard $guard, AuditContext $audit, ?string $file = null): void
    {
        $this->atomically(function () use ($number, $egreso, $guard, $audit, $file): void {
            self::assertOpen($guard, [$this->lockActive($number), $egreso->date], self::NOT_ALLOWED);
            $payment = self::payment($egreso);
            $accounts = $this->entry->accounts($egreso);
            $voucherLines = $this->entry->lines($egreso, $payment, $accounts);
            $budgetRows = $this->budget->rows($egreso);
            $this->assertFunds($voucherLines, $egreso->date, new ComprobanteKey(self::VOUCHER_TYPE, $number));

            $before = $this->snapshot($number);
            $header = self::header($egreso, $payment) + ($file === null ? [] : ['archivo' => $file]);
            Query::execute(
                $this->connection,
                'UPDATE tesopagotercerosvigant SET '.implode(' = ?, ', array_keys($header)).' = ? WHERE id_pago = ?',
                [...array_values($header), $number],
            );
            Query::execute($this->connection, 'DELETE FROM tesopagotercerosvigant_det WHERE id_pago = ?', [$number]);
            Query::execute($this->connection, 'DELETE FROM tesopagotercerosvigant_retenciones WHERE id_egreso = ?', [$number]);
            $this->insertLines($number, $egreso, $accounts);
            Query::execute($this->connection, 'DELETE FROM pptoretencionotrosegresos WHERE idrecibo = ? AND tipo = ?', [$number, self::BUDGET_TYPE]);
            $this->insertBudget($number, $egreso->date, $budgetRows);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $egreso->date, $egreso->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(['Egreso' => (string) $number], $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * Anula un egreso activo con su detalle, sus retenciones y su comprobante,
     * si lo tiene. Sus rubros quedan como estaban, igual que en el egreso con
     * orden de pago: la ejecución no cuenta los de un egreso anulado.
     *
     * @throws InvalidEgresoNoPresupuestal si no existe, ya está anulado o su fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $guard, $audit): void {
            self::assertOpen($guard, [$this->lockActive($number)], self::NOT_ALLOWED_TO_ANNUL);
            $saved = $this->snapshot($number);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            foreach (['tesopagotercerosvigant' => 'id_pago', 'tesopagotercerosvigant_det' => 'id_pago', 'tesopagotercerosvigant_retenciones' => 'id_egreso'] as $table => $column) {
                Query::execute($this->connection, "UPDATE {$table} SET estado = 'N' WHERE {$column} = ?", [$number]);
            }

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(['Egreso' => (string) $number] + $saved['fields'] + [
                'Estado' => 'Activo → Anulado',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
            ]));
        });
    }

    /**
     * @param  list<ComprobanteLine>  $voucherLines
     *
     * @throws InvalidEgresoNoPresupuestal si la cuenta bancaria no tiene saldo contable
     */
    private function assertFunds(array $voucherLines, string $date, ?ComprobanteKey $own = null): void
    {
        $refusal = $this->funds->refusalToSave($this->connection, SaldoContable::outgoing($voucherLines), $date, $own);
        if ($refusal !== '') {
            throw new InvalidEgresoNoPresupuestal($refusal);
        }
    }

    /**
     * Bloquea la fila y da su fecha.
     *
     * @throws InvalidEgresoNoPresupuestal
     */
    private function lockActive(int $number): string
    {
        $row = Query::select($this->connection, 'SELECT fecha, estado FROM tesopagotercerosvigant WHERE id_pago = ? FOR UPDATE', [$number])[0]
            ?? throw new InvalidEgresoNoPresupuestal("El egreso {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidEgresoNoPresupuestal(self::NOT_ACTIVE);
        }

        return (string) $row['fecha'];
    }

    /**
     * @throws InvalidEgresoNoPresupuestal
     */
    private static function payment(EgresoNoPresupuestal $egreso): FormaPago
    {
        return $egreso->payment ?? throw new InvalidEgresoNoPresupuestal(EgresoNoPresupuestal::NO_PAYMENT);
    }

    /**
     * @return array<string, string> columna => valor
     */
    private static function header(EgresoNoPresupuestal $egreso, FormaPago $payment): array
    {
        return [
            'tercero' => $egreso->thirdParty,
            'banco' => $payment->account,
            'cheque' => $payment->type === FormaPago::CHEQUE ? $payment->document : '',
            'transferencia' => $payment->type === FormaPago::TRANSFER ? $payment->document : '',
            'valor' => (string) $egreso->total(),
            'concepto' => $egreso->concept,
            'cc' => $egreso->lines[0]->costCenter,
            'fecha' => $egreso->date,
            'modopago' => $payment->type === FormaPago::MEDIUM ? EgresoNoPresupuestal::WITHOUT_FUNDS : EgresoNoPresupuestal::WITH_FUNDS,
            'mediopago' => $payment->mediumId,
            'numero_resolucion' => $egreso->resolution,
            'fecha_resolucion' => $egreso->resolutionDate === '' ? self::NO_DATE : $egreso->resolutionDate,
        ];
    }

    /**
     * @param  list<string>  $accounts
     */
    private function insertLines(int $number, EgresoNoPresupuestal $egreso, array $accounts): void
    {
        foreach ($egreso->lines as $index => $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesopagotercerosvigant_det (id_pago, movimiento, tipo, valor, cuenta, estado, cc) VALUES (?, ?, ?, ?, ?, 'S', ?)",
                [$number, $line->code, $line->kind, (string) $line->value, $accounts[$index], $line->costCenter],
            );
        }
        foreach ($egreso->withholdings as $withholding) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesopagotercerosvigant_retenciones (id_retencion, id_egreso, valor, estado) VALUES (?, ?, ?, 'S')",
                [$withholding->id, $number, (string) $withholding->value],
            );
        }
    }

    /**
     * El recaudo queda en la vigencia de la fecha del egreso.
     *
     * @param  list<array{account: string, source: string, section: string, classifier: string, medium: string, expenseValidity: string, value: float}>  $rows
     */
    private function insertBudget(int $number, string $date, array $rows): void
    {
        foreach ($rows as $row) {
            Query::execute(
                $this->connection,
                'INSERT INTO pptoretencionotrosegresos (cuenta, idrecibo, valor, vigencia, tipo, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$row['account'], $number, (string) $row['value'], substr($date, 0, 4), self::BUDGET_TYPE, $row['source'], $row['classifier'], $row['section'], $row['medium'], $row['expenseValidity']],
            );
        }
    }

    /**
     * Lo que la auditoría muestra y compara: la cabecera, lo que se paga, las
     * retenciones, los rubros que afectan y el comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, 'SELECT * FROM tesopagotercerosvigant WHERE id_pago = ?', [$number])[0];
        $header['valor'] = AuditDetail::amount((float) $header['valor']);
        $header['fecha_resolucion'] = str_replace(self::NO_DATE, '', (string) $header['fecha_resolucion']);

        $lines = [];
        foreach (Query::select($this->connection, 'SELECT tipo, movimiento, cc, valor FROM tesopagotercerosvigant_det WHERE id_pago = ? ORDER BY id', [$number]) as $row) {
            $lines[] = [$row['tipo'] === EgresoLinea::WITHHOLDING ? 'Retención por pagar' : 'Ingreso por pagar', (string) $row['movimiento'], (string) $row['cc'], AuditDetail::amount((float) $row['valor'])];
        }
        foreach (Query::select($this->connection, 'SELECT t.codigo, r.valor FROM tesopagotercerosvigant_retenciones r LEFT JOIN tesoretenciones t ON t.id = r.id_retencion WHERE r.id_egreso = ? ORDER BY r.id', [$number]) as $row) {
            $lines[] = ['Retención practicada', (string) $row['codigo'], '', AuditDetail::amount((float) $row['valor'])];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, fuente, vigencia, valor FROM pptoretencionotrosegresos WHERE idrecibo = ? AND tipo = ? ORDER BY id', [$number, self::BUDGET_TYPE]) as $row) {
            $lines[] = ["Rubro de ingresos {$row['vigencia']}", "{$row['cuenta']} · fuente {$row['fuente']}", '', AuditDetail::amount((float) $row['valor'])];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, centrocosto, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], (string) $row['centrocosto'], AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        return ['fields' => AuditSnapshot::fields($header, self::HEADER_LABELS), 'lines' => $lines];
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidEgresoNoPresupuestal
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $refusal): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidEgresoNoPresupuestal($refusal);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
