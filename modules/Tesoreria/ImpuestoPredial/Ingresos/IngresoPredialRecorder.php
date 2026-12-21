<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Creates and edits property tax income codes (Crear, Editar) and switches
 * their state (the switch of Buscar).
 *
 * Crear and Editar write the lines AMS's property tax receipts are posted
 * with: ContabilizacionReciboCaja, the cash desk and the reflect read the
 * lines of a code's latest `vigencia`. As teso-editaingresosPredial.php did,
 * Editar replaces the code's type C lines of the user's fiscal year
 * (`vigencia_usuarios()`), so saving in the latest year changes what gets
 * posted from then on, and saving in an older year changes nothing that is
 * posted.
 *
 * Deliberate differences from teso-ingresosPredial.php and
 * teso-editaingresosPredial.php:
 *   - Crear stores the lines under the user's fiscal year; the legacy page
 *     left `vigencia` blank;
 *   - both refuse to save when the user has no fiscal year, instead of
 *     writing lines with a blank one;
 *   - the code is numbered when saving, inside the transaction, not when
 *     the form opened;
 *   - `tesoingresos_predial_precios` is no longer written: neither screen
 *     had a price field (every stored price is 0), Crear's insert failed,
 *     and nothing else reads the table;
 *   - every save writes its audit entry, with the lines.
 *
 * The switch writes `tesoingresos_predial.estado` and nothing else. No accounting
 * reads that column: AMS's property tax receipts
 * (ContabilizacionReciboCaja), the cash desk and the reflect read the code
 * and its `tesoingresos_predial_det` lines whatever the state, so switching
 * a code changes what Buscar shows, not what gets posted.
 *
 * Deliberate differences of the switch from teso-buscaingresosPredial.php:
 *   - the locked codes (IngresoPredial::LOCKED_CODES) are refused here too;
 *     the legacy page only hid their switch;
 *   - an unknown code or state is refused, and switching to the state the
 *     code already has writes nothing;
 *   - the change is audited (`auditoria`, "Estado: Activo → Inactivo"); the
 *     legacy page logged nothing.
 */
final class IngresoPredialRecorder
{
    public const string NOT_FOUND = 'El ingreso no existe.';

    public const string INVALID_STATUS = 'El estado no es válido.';

    /** The function name the audit report lists. */
    public const string AUDIT_FUNCTION = 'Ingresos predial';

    public const string NO_FISCAL_YEAR = 'No tiene una vigencia asignada: pida al administrador que se la asigne antes de guardar.';

    private const array AUDIT_COLUMNS = ['Concepto', 'Cuenta presupuestal', 'Cuenta clasificadora', 'Fuente', 'Porcentaje'];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Saves a new code, numbered as the legacy page numbered it: the largest
     * numeric code (codes starting with a letter left out) plus one, with a
     * leading zero below 10.
     *
     * @param  string  $fiscalYear  the user's fiscal year, which the lines are stored under
     * @return string the code saved
     *
     * @throws InvalidIngresoPredial when the user has no fiscal year
     */
    public function create(IngresoPredialForm $form, string $fiscalYear, AuditContext $audit): string
    {
        self::requireFiscalYear($fiscalYear);

        return $this->transaction(function () use ($form, $fiscalYear, $audit): string {
            $code = self::nextCode(Query::select($this->connection, "SELECT MAX(CAST(codigo AS INT)) AS ultimo FROM tesoingresos_predial WHERE codigo NOT REGEXP '^[a-z]' FOR UPDATE")[0]['ultimo'] ?? null);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoingresos_predial (codigo, nombre, tipo, estado, terceros, tipoIngreso, gravado) VALUES (?, ?, ?, 'S', '', '', '')",
                [$code, $form->name, IngresoPredialForm::TYPE],
            );
            $this->writeLines($code, $fiscalYear, $form->lines);
            $this->record($audit, AuditAction::Create, $code, new AuditDetail(
                ['Código' => $code, 'Nombre' => $form->name, 'Tipo' => 'Compuesto', 'Vigencia' => $fiscalYear],
                self::AUDIT_COLUMNS,
                self::auditRows($form->lines),
            ));

            return $code;
        });
    }

    /**
     * Saves the name and replaces the code's type C lines of $fiscalYear.
     *
     * @throws InvalidIngresoPredial when the code does not exist or the user has no fiscal year
     */
    public function update(string $code, IngresoPredialForm $form, string $fiscalYear, AuditContext $audit): void
    {
        self::requireFiscalYear($fiscalYear);

        $this->transaction(function () use ($code, $form, $fiscalYear, $audit): void {
            $row = Query::select($this->connection, 'SELECT codigo, nombre FROM tesoingresos_predial WHERE codigo = ? LIMIT 1 FOR UPDATE', [$code])[0] ?? null;
            if ($row === null) {
                throw new InvalidIngresoPredial(self::NOT_FOUND);
            }
            $code = (string) $row['codigo'];
            $before = array_map(
                IngresoPredialLinea::fromRow(...),
                Query::select($this->connection, "SELECT concepto, cuentapres, cuenta_clasificadora, fuente, porcentaje FROM tesoingresos_predial_det WHERE tipoconce = 'C' AND codigo = ? AND vigencia = ? ORDER BY id_det", [$code, $fiscalYear]),
            );

            Query::execute($this->connection, 'UPDATE tesoingresos_predial SET nombre = ?, tipo = ? WHERE codigo = ?', [$form->name, IngresoPredialForm::TYPE, $code]);
            Query::execute($this->connection, "DELETE FROM tesoingresos_predial_det WHERE tipoconce = 'C' AND codigo = ? AND vigencia = ?", [$code, $fiscalYear]);
            $this->writeLines($code, $fiscalYear, $form->lines);

            $this->record($audit, AuditAction::Edit, $code, AuditDetail::changes(
                ['Código' => $code, 'Vigencia' => $fiscalYear],
                ['Nombre' => (string) $row['nombre']],
                ['Nombre' => $form->name],
                self::AUDIT_COLUMNS,
                self::auditRows($before),
                self::auditRows($form->lines),
            ));
        });
    }

    /**
     * The code after the largest numeric one, with a leading zero below 10.
     */
    public static function nextCode(mixed $largest): string
    {
        $code = (string) ((int) $largest + 1);
        if (strlen($code) > 4) {
            throw new InvalidIngresoPredial('No quedan códigos de ingreso disponibles.');
        }

        return strlen($code) === 1 ? '0'.$code : $code;
    }

    /**
     * @param  string  $status  S (active) or N (inactive)
     *
     * @throws InvalidIngresoPredial when the code does not exist, is locked or the state is not S or N
     */
    public function setStatus(string $code, string $status, AuditContext $audit): void
    {
        if (! in_array($status, ['S', 'N'], true)) {
            throw new InvalidIngresoPredial(self::INVALID_STATUS);
        }
        if (IngresoPredial::isLockedCode($code)) {
            throw new InvalidIngresoPredial("El ingreso {$code} no se puede activar ni desactivar: lo usan los recaudos de predial.");
        }

        $this->transaction(function () use ($code, $status, $audit): void {
            $row = Query::select($this->connection, "SELECT codigo, nombre, estado FROM tesoingresos_predial WHERE codigo = ? AND estado <> '' LIMIT 1 FOR UPDATE", [$code])[0] ?? null;
            if ($row === null) {
                throw new InvalidIngresoPredial(self::NOT_FOUND);
            }
            if ((string) $row['estado'] === $status) {
                return;
            }
            Query::execute($this->connection, 'UPDATE tesoingresos_predial SET estado = ? WHERE codigo = ?', [$status, (string) $row['codigo']]);
            $this->record($audit, AuditAction::Edit, (string) $row['codigo'], AuditDetail::changes(
                ['Ingreso' => $row['codigo'].' - '.$row['nombre']],
                ['Estado' => self::label((string) $row['estado'])],
                ['Estado' => self::label($status)],
            ));
        });
    }

    /**
     * @param  list<IngresoPredialLinea>  $lines
     */
    private function writeLines(string $code, string $fiscalYear, array $lines): void
    {
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesoingresos_predial_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente) VALUES (?, ?, '4', 'C', ?, ?, ?, 'S', ?, ?)",
                [$code, $line->concept, $line->percentage, $line->budgetAccount, $line->classifierAccount, $fiscalYear, $line->source],
            );
        }
    }

    /**
     * The entry in `auditoria`, when the request came from a menu option.
     */
    private function record(AuditContext $audit, AuditAction $action, string $code, AuditDetail $detail): void
    {
        if ($audit->moduleId === 0) {
            return;
        }
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $code, $detail));
    }

    /**
     * @param  list<IngresoPredialLinea>  $lines
     * @return list<list<string>>
     */
    private static function auditRows(array $lines): array
    {
        return array_map(static fn (IngresoPredialLinea $line): array => $line->toAuditRow(), $lines);
    }

    private static function requireFiscalYear(string $fiscalYear): void
    {
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            throw new InvalidIngresoPredial(self::NO_FISCAL_YEAR);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private function transaction(callable $work): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $work();
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $result;
    }

    private static function label(string $status): string
    {
        return $status === 'S' ? 'Activo' : 'Inactivo';
    }
}
