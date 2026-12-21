<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use mysqli;
use Throwable;

/**
 * Saves, edits and annuls bank notes as vue/tesoreria/teso-notasbancarias_new.php
 * did (guardar, used by create and edit, and anulaN):
 * - the header in `tesonotasbancarias_cab` (estado S, vigencia = the date's
 *   year, tipo_mov, user);
 * - one `tesonotasbancarias_det` row per line (docban, cc, ncuentaban, the
 *   bank as tercero, the charge code, valor, estado S, the header's tipo_mov);
 * - for each line whose charge has a budget line, a `pptonotasbanppto` row
 *   (sección 16, CSF, vigencia del gasto 1, the charge code in `condigo`);
 * - the type 9 voucher with the note's number (NotaBancariaAsiento),
 *   through the voucher store;
 * - annulling: estado N, the voucher annulled and a `tesonotasbancarias_anu`
 *   row with the reason; the lines and budget rows stay, as the budget
 *   reports skip annulled notes through the header.
 *
 * Fixed on purpose (docs/es/tesoreria/notas-bancarias.md): the number was taken when
 * the page opened and a second user saving at the same time replaced the
 * first note; the server trusted every account, third party and value the
 * browser sent, joined with commas (a comma in a bank name shifted them);
 * editing an annulled note activated it again and set its user to the
 * editor; annulling skipped the closed-period check when the voucher was
 * missing, annulled a note twice and wrote the annulment of notes that did
 * not exist. New: an audit entry for each action.
 */
final class NotaBancariaRecorder
{
    public const int VOUCHER_TYPE = 9;

    public const string AUDIT_FUNCTION = 'Nota bancaria';

    public const string NOT_ACTIVE = 'La nota bancaria no está activa.';

    public const string LOCKED = 'No es posible anular, la fecha está bloqueada.';

    public const string SHORT_REASON = 'La razón de la anulación debe tener más de 10 caracteres.';

    public const string REASON_TOO_LONG = 'La razón de la anulación no puede tener más de 200 caracteres.';

    public const string BANK_NOT_FOUND = 'La cuenta bancaria %s no existe.';

    public const string CHARGE_NOT_FOUND = 'El gasto bancario %s no existe.';

    public const string NO_ACCOUNT = 'El gasto bancario %s no tiene cuenta contable para el centro de costo %s en esa fecha.';

    public const string UNKNOWN_MOVEMENT = 'El tipo de movimiento no es válido.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly NotaBancariaCatalog $catalog,
    ) {
    }

    /**
     * @return int the note's number
     *
     * @throws InvalidNotaBancaria when an account, charge or movement type is not valid
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher store refuses it (closed period…)
     */
    public function create(NuevaNotaBancaria $note, WriteGuard $guard, AuditContext $audit, string $login): int
    {
        $types = array_column($this->catalog->movementTypes(), 'value');
        $movementType = $note->movementType === '' ? (string) ($types[0] ?? '') : $note->movementType;
        if (! in_array($movementType, $types, true)) {
            throw new InvalidNotaBancaria(self::UNKNOWN_MOVEMENT);
        }
        $lines = $this->resolve($note);

        return $this->atomically(function () use ($note, $movementType, $lines, $guard, $audit, $login): int {
            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id_comp), 0) + 1 AS siguiente FROM tesonotasbancarias_cab FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov, user) VALUES (?, ?, ?, 'S', ?, ?, ?)",
                [(string) $number, $note->date, $note->year(), $note->concept, $movementType, $login],
            );
            $this->writeLines($number, $note->year(), $movementType, $lines);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $note->date, $note->concept, NotaBancariaAsiento::lines($lines), CabeceraTotals::DebitCredit, $guard);
            $this->audit($audit, AuditAction::Create, $number, $note, $lines);

            return $number;
        });
    }

    /**
     * Replaces the date, concept and lines of an active note and rewrites
     * its voucher; the movement type and the user who made it stay.
     *
     * @throws InvalidNotaBancaria
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function update(int $number, NuevaNotaBancaria $note, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->active($number);
        $lines = $this->resolve($note);

        $this->atomically(function () use ($number, $note, $stored, $lines, $guard, $audit): void {
            Query::execute($this->connection, 'DELETE FROM pptonotasbanppto WHERE idrecibo = ?', [(string) $number]);
            Query::execute($this->connection, 'DELETE FROM tesonotasbancarias_det WHERE id_notabancab = ?', [(string) $number]);
            Query::execute($this->connection, 'UPDATE tesonotasbancarias_cab SET fecha = ?, vigencia = ?, concepto = ? WHERE id_comp = ?', [$note->date, $note->year(), $note->concept, (string) $number]);
            $this->writeLines($number, $note->year(), (string) $stored['tipo_mov'], $lines);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $note->date, $note->concept, NotaBancariaAsiento::lines($lines), CabeceraTotals::DebitCredit, $guard);
            $this->audit($audit, AuditAction::Edit, $number, $note, $lines);
        });
    }

    /**
     * @param  string  $today  Y-m-d, the annulment's date
     *
     * @throws InvalidNotaBancaria
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function annul(int $number, string $reason, string $today, WriteGuard $guard, AuditContext $audit, string $login): void
    {
        $stored = $this->active($number);
        $reason = trim($reason);
        if (mb_strlen($reason) <= 10) {
            throw new InvalidNotaBancaria(self::SHORT_REASON);
        }
        if (mb_strlen($reason) > 200) {
            throw new InvalidNotaBancaria(self::REASON_TOO_LONG);
        }
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, (string) $stored['fecha'])) {
            throw new InvalidNotaBancaria(self::LOCKED);
        }

        $this->atomically(function () use ($number, $reason, $today, $stored, $guard, $audit, $login): void {
            Query::execute($this->connection, "UPDATE tesonotasbancarias_cab SET estado = 'N' WHERE id_comp = ?", [(string) $number]);
            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ($store->reader()->activeHeaderExists($key)) {
                $store->annul($key, $guard);
            }
            Query::execute(
                $this->connection,
                "INSERT INTO tesonotasbancarias_anu (id_comp, fecha, detalle, usuario, estado) VALUES (?, ?, ?, ?, 'S')",
                [(string) $number, $today, $reason, $login],
            );
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Annul,
                self::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail(['Nota bancaria' => (string) $number, 'Fecha' => (string) $stored['fecha'], 'Concepto' => (string) $stored['concepto'], 'Razón' => $reason]),
            ));
        });
    }

    /**
     * Whether Ver and Buscar offer Editar and Anular: the note is active and
     * the user may change documents of its date.
     */
    public function canChange(string $status, string $date, string $userDocument): bool
    {
        return $status === 'S' && (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $date);
    }

    /**
     * Reads every account the lines need; nothing the browser sent but the
     * codes, the document and the value is used.
     *
     * @return list<LineaNotaBancaria>
     */
    public function resolve(NuevaNotaBancaria $note): array
    {
        $lines = [];
        foreach ($note->lines as $line) {
            $bank = $this->catalog->bankAccount($line['bank_account']);
            if ($bank === null) {
                throw new InvalidNotaBancaria(sprintf(self::BANK_NOT_FOUND, $line['bank_account']));
            }
            $charge = $this->catalog->bankCharge($line['charge'], $note->date, $line['cost_center']);
            if ($charge === null) {
                throw new InvalidNotaBancaria(sprintf(self::CHARGE_NOT_FOUND, $line['charge']));
            }
            if ($charge->account === '') {
                throw new InvalidNotaBancaria(sprintf(self::NO_ACCOUNT, $charge->code.' '.$charge->name, $line['cost_center']));
            }
            $lines[] = new LineaNotaBancaria($line['cost_center'], $line['document'], $bank, $charge, $line['value'], $this->catalog->budgetLine($charge->code));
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
                    "INSERT INTO pptonotasbanppto (cuenta, idrecibo, valor, vigencia, fuente, condigo, seccion_presupuestal, medio_pago, vigencia_gasto, cuenta_clasificadora)
                     VALUES (?, ?, ?, ?, ?, ?, '16', 'CSF', '1', ?)",
                    [$line->budget['account'], (string) $number, self::amount($line->value), $year, $line->budget['source'], $line->charge->code, $line->budget['classifier']],
                );
            }
            Query::execute(
                $this->connection,
                "INSERT INTO tesonotasbancarias_det (id_notabancab, docban, cc, ncuentaban, tercero, gastoban, valor, estado, tipo_mov) VALUES (?, ?, ?, ?, ?, ?, ?, 'S', ?)",
                [(string) $number, $line->document, $line->costCenter, $line->bankAccount->number, $line->bankAccount->bank, $line->charge->code, self::amount($line->value), $movementType],
            );
        }
    }

    /**
     * @param  list<LineaNotaBancaria>  $lines
     */
    private function audit(AuditContext $audit, AuditAction $action, int $number, NuevaNotaBancaria $note, array $lines): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry(
            $audit,
            $action,
            self::AUDIT_FUNCTION,
            (string) $number,
            new AuditDetail(
                ['Nota bancaria' => (string) $number, 'Fecha' => $note->date, 'Concepto' => $note->concept, 'Valor' => number_format($note->total(), 2)],
                ['Centro de costo', 'Doc. banco', 'Cuenta bancaria', 'Gasto bancario', 'Valor'],
                array_map(fn (LineaNotaBancaria $line): array => [
                    $line->costCenter, $line->document, $line->bankAccount->number, $line->charge->label(), number_format($line->value, 2),
                ], $lines),
            ),
        ));
    }

    /**
     * The header of an active note.
     *
     * @return array<string, mixed>
     */
    private function active(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT fecha, concepto, estado, tipo_mov FROM tesonotasbancarias_cab WHERE id_comp = ? ORDER BY id_notaban DESC LIMIT 1', [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidNotaBancaria("La nota bancaria {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidNotaBancaria(self::NOT_ACTIVE);
        }

        return $row;
    }

    private static function amount(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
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
