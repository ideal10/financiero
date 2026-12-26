<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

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
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use Throwable;

/**
 * Guarda, cambia y anula las notas bancarias:
 * - la cabecera (`tesonotasbancarias_cab`), con la vigencia del año de la fecha;
 * - una fila de `tesonotasbancarias_det` por línea, con el banco como tercero;
 * - una de `pptonotasbanppto` por cada línea cuyo gasto o ingreso tiene rubro;
 * - el comprobante tipo 9 con el número de la nota (NotaBancariaAsiento);
 * - al anular, la razón en `tesonotasbancarias_anu`. Las líneas y el
 *   presupuesto quedan: los informes excluyen las anuladas por su cabecera.
 *
 * Las reglas, y lo que cambió a propósito frente a la pantalla anterior, están
 * en docs/es/tesoreria/notas-bancarias.md.
 */
final class NotaBancariaRecorder
{
    public const int VOUCHER_TYPE = 9;

    public const string AUDIT_FUNCTION = 'Nota bancaria';

    /**
     * El tipo de movimiento "Crear documento". Ningún informe lo usa y la lista
     * ofrecía también los de reversar, que guardaban una nota corriente.
     */
    public const string MOVEMENT_TYPE = '101';

    public const int REASON_LENGTH = 200;

    public const string NOT_ALLOWED = 'No es posible guardar: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ALLOWED_TO_ANNUL = 'No es posible anular: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ACTIVE = 'La nota bancaria no está activa: no se puede cambiar.';

    public const string SHORT_REASON = 'La razón de la anulación debe tener más de 10 caracteres.';

    public const string REASON_TOO_LONG = 'La razón de la anulación no puede tener más de 200 caracteres.';

    public const string BANK_NOT_FOUND = 'La cuenta bancaria %s no existe o está inactiva.';

    public const string CHARGE_NOT_FOUND = 'El gasto o ingreso bancario %s no existe o está inactivo.';

    public const string COST_CENTER_NOT_FOUND = 'El centro de costo %s no existe o está inactivo.';

    public const string NO_ACCOUNT = '%s no tiene cuenta contable para el centro de costo %s en esa fecha.';

    private const array LINE_COLUMNS = ['Tipo', 'Doc. banco', 'Cuenta', 'Gasto o ingreso', 'Centro de costo', 'Valor'];

    public function __construct(
        private readonly mysqli $connection,
        private readonly NotaBancariaCatalog $catalog,
    ) {
    }

    /**
     * @return int el número de la nota
     *
     * @throws InvalidNotaBancaria si la fecha está cerrada o una línea no sirve
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(NuevaNotaBancaria $note, WriteGuard $guard, AuditContext $audit, string $login): int
    {
        self::assertOpen($guard, [$note->date], self::NOT_ALLOWED);
        $lines = $this->resolve($note);
        $repeated = $this->catalog->repeatedIn($note);

        return $this->atomically(function () use ($note, $lines, $repeated, $guard, $audit, $login): int {
            $number = (int) Query::select($this->connection, 'SELECT COALESCE(MAX(id_comp), 0) + 1 AS siguiente FROM tesonotasbancarias_cab FOR UPDATE')[0]['siguiente'];
            Query::execute(
                $this->connection,
                "INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov, user) VALUES (?, ?, ?, 'S', ?, ?, ?)",
                [$number, $note->date, $note->year(), $note->concept, self::MOVEMENT_TYPE, $login],
            );
            $this->writeLines($number, $note->year(), self::MOVEMENT_TYPE, $lines);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $note->date, $note->concept, NotaBancariaAsiento::lines($lines), CabeceraTotals::DebitCredit, $guard);

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(self::context($number, $repeated) + $saved['fields'], self::LINE_COLUMNS, $saved['lines']));

            return $number;
        });
    }

    /**
     * Cambia la fecha, el concepto y las líneas de una nota activa y vuelve a
     * escribir su presupuesto y su comprobante. Conserva el número, el tipo de
     * movimiento y quien la hizo.
     *
     * @throws InvalidNotaBancaria si no está activa, una de las fechas está cerrada o una línea no sirve
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir (conciliación cerrada…)
     */
    public function update(int $number, NuevaNotaBancaria $note, WriteGuard $guard, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $note, $guard, $audit): void {
            $stored = $this->lockActive($number);
            self::assertOpen($guard, [$stored['date'], $note->date], self::NOT_ALLOWED);
            $lines = $this->resolve($note, $number);
            $repeated = $this->catalog->repeatedIn($note, $number);

            $before = $this->snapshot($number);
            Query::execute($this->connection, 'DELETE FROM pptonotasbanppto WHERE idrecibo = ?', [$number]);
            Query::execute($this->connection, 'DELETE FROM tesonotasbancarias_det WHERE id_notabancab = ?', [$number]);
            Query::execute($this->connection, 'UPDATE tesonotasbancarias_cab SET fecha = ?, vigencia = ?, concepto = ? WHERE id_comp = ?', [$note->date, $note->year(), $note->concept, $number]);
            $this->writeLines($number, $note->year(), $stored['movement_type'], $lines);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $note->date, $note->concept, NotaBancariaAsiento::lines($lines), CabeceraTotals::DebitCredit, $guard);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(self::context($number, $repeated), $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * @param  string  $today  Y-m-d, la fecha de la anulación
     *
     * @throws InvalidNotaBancaria si la razón no sirve, no está activa o su fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular (conciliación cerrada…)
     */
    public function annul(int $number, string $reason, string $today, WriteGuard $guard, AuditContext $audit, string $login): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) <= 10) {
            throw new InvalidNotaBancaria(self::SHORT_REASON);
        }
        if (mb_strlen($reason) > self::REASON_LENGTH) {
            throw new InvalidNotaBancaria(self::REASON_TOO_LONG);
        }

        $this->atomically(function () use ($number, $reason, $today, $guard, $audit, $login): void {
            $stored = $this->lockActive($number);
            self::assertOpen($guard, [$stored['date']], self::NOT_ALLOWED_TO_ANNUL);
            $saved = $this->snapshot($number);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesonotasbancarias_cab SET estado = 'N' WHERE id_comp = ?", [$number]);
            Query::execute(
                $this->connection,
                "INSERT INTO tesonotasbancarias_anu (id_comp, fecha, detalle, usuario, estado) VALUES (?, ?, ?, ?, 'S')",
                [$number, $today, $reason, $login],
            );

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(self::context($number) + $saved['fields'] + [
                'Estado' => 'Activa → Anulada',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
                'Razón' => $reason,
            ]));
        });
    }

    /**
     * Lo que quedaría al guardar. No escribe nada.
     *
     * @param  int|null  $number  la nota que se edita
     * @return array{entries: list<ComprobanteLine>, budget: list<array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: float}>, without_budget: list<string>, repeated: list<int>}
     *   without_budget: los ingresos de la nota que no tienen rubro; repeated: las notas activas con un movimiento igual
     *
     * @throws InvalidNotaBancaria si una línea no sirve
     */
    public function preview(NuevaNotaBancaria $note, ?int $number = null): array
    {
        $lines = $this->resolve($note, $number);
        $withoutBudget = array_filter($lines, static fn (LineaNotaBancaria $line): bool => $line->budget === null && ! $line->charge->isExpense());

        return [
            'entries' => NotaBancariaAsiento::lines($lines),
            'budget' => array_values(array_filter(array_map(static fn (LineaNotaBancaria $line): ?array => $line->budgetRow(), $lines))),
            'without_budget' => array_values(array_unique(array_map(static fn (LineaNotaBancaria $line): string => $line->charge->code.' '.$line->charge->name, $withoutBudget))),
            'repeated' => $this->catalog->repeatedIn($note, $number),
        ];
    }

    /**
     * Por qué no se puede cambiar una nota, o vacío si se puede.
     */
    public function lockReason(NotaBancariaDetail $note, WriteGuard $guard): string
    {
        if (! $note->isActive()) {
            return $note->status === 'R' ? 'está reversada' : 'está anulada';
        }
        try {
            $guard->assertOpen([$note->date]);
        } catch (InvalidComprobanteWrite) {
            return 'su fecha está en un periodo cerrado';
        }

        return (new ComprobanteReader($this->connection))->isInClosedReconciliation(new ComprobanteKey(self::VOUCHER_TYPE, $note->number))
            ? 'está en una conciliación bancaria cerrada'
            : '';
    }

    /**
     * Lee lo que necesita cada línea: del navegador solo se usan los códigos,
     * el documento y el valor. Lo inactivo se acepta únicamente si la nota que
     * se edita ya lo tenía.
     *
     * @return list<LineaNotaBancaria>
     *
     * @throws InvalidNotaBancaria
     */
    private function resolve(NuevaNotaBancaria $note, ?int $number = null): array
    {
        $kept = $number === null ? [] : Query::select($this->connection, 'SELECT cc, ncuentaban, gastoban FROM tesonotasbancarias_det WHERE id_notabancab = ?', [$number]);
        $isKept = static fn (string $column, string $value): bool => in_array($value, array_map('strval', array_column($kept, $column)), true);
        $costCenters = array_column($this->catalog->costCenters(), 'code');

        $lines = [];
        foreach ($note->lines as $line) {
            $bank = $this->catalog->bankAccount($line['bank_account'], $line['account'], $isKept('ncuentaban', $line['bank_account']));
            if ($bank === null) {
                throw new InvalidNotaBancaria(sprintf(self::BANK_NOT_FOUND, $line['bank_account']));
            }
            if (! in_array($line['cost_center'], $costCenters, true) && ! $isKept('cc', $line['cost_center'])) {
                throw new InvalidNotaBancaria(sprintf(self::COST_CENTER_NOT_FOUND, $line['cost_center']));
            }
            $charge = $this->catalog->bankCharge($line['charge'], $note->date, $line['cost_center'], $isKept('gastoban', $line['charge']));
            if ($charge === null) {
                throw new InvalidNotaBancaria(sprintf(self::CHARGE_NOT_FOUND, $line['charge']));
            }
            if ($charge->account === '') {
                throw new InvalidNotaBancaria(sprintf(self::NO_ACCOUNT, $charge->code.' '.$charge->name, $line['cost_center']));
            }
            $lines[] = new LineaNotaBancaria($line['cost_center'], $line['document'], $bank, $charge, $line['value'], $this->catalog->budgetLine($charge->code, $note->year()));
        }

        return $lines;
    }

    /**
     * @param  list<LineaNotaBancaria>  $lines
     */
    private function writeLines(int $number, string $year, string $movementType, array $lines): void
    {
        foreach ($lines as $line) {
            if ($line->budget !== null) {
                Query::execute(
                    $this->connection,
                    'INSERT INTO pptonotasbanppto (cuenta, idrecibo, valor, vigencia, fuente, condigo, seccion_presupuestal, medio_pago, vigencia_gasto, cuenta_clasificadora) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $line->budget['account'], $number, (string) $line->value, $year, $line->budget['source'], $line->charge->code,
                        LineaNotaBancaria::BUDGET_SECTION, LineaNotaBancaria::BUDGET_MEDIUM, LineaNotaBancaria::BUDGET_EXPENSE_VALIDITY, $line->budget['classifier'],
                    ],
                );
            }
            Query::execute(
                $this->connection,
                "INSERT INTO tesonotasbancarias_det (id_notabancab, docban, cc, ncuentaban, tercero, gastoban, valor, estado, tipo_mov) VALUES (?, ?, ?, ?, ?, ?, ?, 'S', ?)",
                [$number, $line->document, $line->costCenter, $line->bankAccount->number, $line->bankAccount->bank, $line->charge->code, (string) $line->value, $movementType],
            );
        }
    }

    /**
     * La cabecera de una nota activa, bloqueada hasta el final de la transacción.
     *
     * @return array{date: string, movement_type: string}
     *
     * @throws InvalidNotaBancaria
     */
    private function lockActive(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT fecha, estado, tipo_mov FROM tesonotasbancarias_cab WHERE id_comp = ? ORDER BY id_notaban DESC LIMIT 1 FOR UPDATE', [$number])[0]
            ?? throw new InvalidNotaBancaria("La nota bancaria {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidNotaBancaria(self::NOT_ACTIVE);
        }

        return ['date' => (string) $row['fecha'], 'movement_type' => (string) $row['tipo_mov']];
    }

    /**
     * Lo que la auditoría muestra y compara: la cabecera, los movimientos, el
     * presupuesto y el comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, 'SELECT fecha, concepto FROM tesonotasbancarias_cab WHERE id_comp = ? ORDER BY id_notaban DESC LIMIT 1', [$number])[0];
        $rows = Query::select($this->connection, 'SELECT docban, ncuentaban, gastoban, cc, valor FROM tesonotasbancarias_det WHERE id_notabancab = ? ORDER BY id_notabandet', [$number]);
        $header['valor'] = round(array_sum(array_map('floatval', array_column($rows, 'valor'))), 2);
        $lines = array_map(
            static fn (array $row): array => ['Movimiento', (string) $row['docban'], (string) $row['ncuentaban'], (string) $row['gastoban'], (string) $row['cc'], AuditDetail::amount((float) $row['valor'])],
            $rows,
        );
        foreach (Query::select($this->connection, 'SELECT cuenta, fuente, condigo, valor FROM pptonotasbanppto WHERE idrecibo = ? ORDER BY id', [$number]) as $row) {
            $lines[] = ['Presupuesto', '', $row['cuenta'].' · '.$row['fuente'], (string) $row['condigo'], '', AuditDetail::amount((float) $row['valor'])];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, centrocosto, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, '', (string) $row['cuenta'], '', (string) $row['centrocosto'], AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        return ['fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'concepto' => 'Concepto', 'valor' => 'Valor']), 'lines' => $lines];
    }

    /**
     * @param  list<int>  $repeated
     * @return array<string, string>
     */
    private static function context(int $number, array $repeated = []): array
    {
        return ['Nota bancaria' => (string) $number]
            + ($repeated === [] ? [] : ['Guardada con un movimiento igual al de' => 'Nota '.implode(', ', $repeated)]);
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidNotaBancaria
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $refusal): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidNotaBancaria($refusal);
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
