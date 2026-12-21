<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Creates and edits the income codes of "otros tributos" (Crear, Editar).
 *
 * The lines written here are what the cash receipts, the unclassified
 * collections and the liquidations post with: they read the lines of the
 * code's latest `vigencia` (ContabilizacionOtrosRecaudos, RecaudoRecorder).
 * As tesoreria/otros_tributos/models/ingresosModel.php did, saving deletes
 * EVERY line of the code, of every year, and writes the new ones with a
 * blank `vigencia`. So what is saved is what gets posted from then on, and
 * the copies the year opening (adm-iniciage.php) made of the code are gone.
 *
 * Kept from the legacy screen: the code is the largest numeric one plus one
 * (codes starting with a letter left out, no leading zero); the destination
 * goes to `terceros`, "Terceros" to `is_tercero` (1 yes, 2 no), "Afecta
 * presupuesto" to `is_cuenta` (2 yes, 1 no) and "Contabilizar liquidación"
 * to `gravado`; the active price is the row of `tesoingresos_precios` with
 * estado S, the active sources the rows of `tesoingresos_fuentes` with
 * estado S (older ones are set to N, not deleted).
 *
 * Deliberate differences:
 *   - Crear only saves compound codes (the only type its form offered), and
 *     Editar does not turn a compound code into a simple one;
 *   - Editar keeps the code's `estado`; the legacy update set it to S;
 *   - a new price row is written only when the price changes, and the
 *     sources only when they change (the legacy page wrote both on every
 *     save, with a 12-hour clock in the price's date);
 *   - the sources are written for simple codes only: the legacy page
 *     rewrote a compound code's active sources with the same ones;
 *   - everything happens in one transaction: the legacy page deleted the
 *     lines before inserting them and stopped halfway on an error;
 *   - every save writes its audit entry, with the lines, in `auditoria`
 *     (the legacy page wrote "Crear" / "Editar" in `teso_auditoria`).
 */
final class IngresoRecorder
{
    public const string NOT_FOUND = 'El ingreso no existe.';

    /** The function name the audit report lists. */
    public const string AUDIT_FUNCTION = 'Ingresos otros tributos';

    private const array AUDIT_COLUMNS = ['Concepto', 'Cuenta presupuestal', 'Cuenta clasificadora', 'Fuente', 'Sección', 'Porcentaje'];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Saves a new compound code.
     *
     * @return string the code saved
     *
     * @throws InvalidIngreso when the form is of a simple code or no code is left
     */
    public function create(IngresoForm $form, AuditContext $audit): string
    {
        if ($form->type !== IngresoForm::COMPOUND) {
            throw new InvalidIngreso('Crear solo guarda ingresos compuestos.');
        }

        return $this->transaction(function () use ($form, $audit): string {
            $code = self::nextCode(Query::select($this->connection, "SELECT MAX(CAST(codigo AS INT)) AS ultimo FROM tesoingresos WHERE codigo NOT REGEXP '^[a-z]' FOR UPDATE")[0]['ultimo'] ?? null);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoingresos (codigo, nombre, tipo, estado, terceros, tipoIngreso, gravado, is_tercero, is_cuenta) VALUES (?, ?, ?, 'S', ?, ?, ?, ?, ?)",
                [$code, $form->name, $form->type, $form->destination, $form->incomeType, $form->accounted, $form->thirdPartyValue(), $form->affectsBudgetValue()],
            );
            $this->writePrice($code, $form->price, $audit->recordedAt);
            $this->writeLines($code, $form);
            $this->record($audit, AuditAction::Create, $code, new AuditDetail(
                ['Código' => $code] + $form->auditHeader(),
                self::AUDIT_COLUMNS,
                self::auditRows($form->lines),
            ));

            return $code;
        });
    }

    /**
     * Saves the header, the price and the sources, and replaces every line of the code.
     *
     * @throws InvalidIngreso when the code does not exist or a compound code is sent as simple
     */
    public function update(string $code, IngresoForm $form, AuditContext $audit): void
    {
        $this->transaction(function () use ($code, $form, $audit): void {
            $before = $this->stored($code);
            if ($before === null) {
                throw new InvalidIngreso(self::NOT_FOUND);
            }
            if ($before->type !== IngresoForm::SIMPLE && $form->type === IngresoForm::SIMPLE) {
                throw new InvalidIngreso('Un ingreso compuesto no se puede cambiar a simple.');
            }
            $code = $before->code;

            Query::execute(
                $this->connection,
                'UPDATE tesoingresos SET nombre = ?, tipo = ?, terceros = ?, is_tercero = ?, tipoIngreso = ?, gravado = ?, is_cuenta = ? WHERE codigo = ?',
                [$form->name, $form->type, $form->destination, $form->thirdPartyValue(), $form->incomeType, $form->accounted, $form->affectsBudgetValue(), $code],
            );
            if ((float) $before->price !== (float) $form->price) {
                $this->writePrice($code, $form->price, $audit->recordedAt);
            }
            Query::execute($this->connection, 'DELETE FROM tesoingresos_det WHERE codigo = ?', [$code]);
            $this->writeLines($code, $form);
            $sources = $form->type === IngresoForm::SIMPLE && $form->postsToBudget() ? $form->sources : $before->sourceCodes();
            if ($sources !== $before->sourceCodes()) {
                $this->writeSources($code, $sources);
            }

            $after = $form->auditHeader();
            $after['Fuentes'] = implode(', ', $sources);
            $this->record($audit, AuditAction::Edit, $code, AuditDetail::changes(
                ['Código' => $code],
                $before->auditHeader(),
                $after,
                self::AUDIT_COLUMNS,
                self::auditRows($before->lineValues()),
                self::auditRows($form->lines),
            ));
        });
    }

    /**
     * The code after the largest numeric one.
     *
     * @throws InvalidIngreso when it does not fit the four characters of the column
     */
    public static function nextCode(mixed $largest): string
    {
        $code = (string) ((int) $largest + 1);
        if (strlen($code) > 4) {
            throw new InvalidIngreso('No quedan códigos de ingreso disponibles.');
        }

        return $code;
    }

    /**
     * The code as stored, locked for the rest of the transaction: its header,
     * active price and sources and the lines of its latest year, read as
     * IngresoRepository::find() reads them (without names).
     */
    private function stored(string $code): ?IngresoDetalle
    {
        $row = Query::select($this->connection, 'SELECT codigo, nombre, tipo, estado, terceros, tipoIngreso, gravado, is_tercero, is_cuenta FROM tesoingresos WHERE codigo = ? LIMIT 1 FOR UPDATE', [$code])[0] ?? null;
        if ($row === null) {
            return null;
        }
        $code = (string) $row['codigo'];
        $lines = array_map(IngresoLinea::fromRow(...), Query::select(
            $this->connection,
            'SELECT concepto, porcentaje, cuentapres, cuenta_clasificadora, fuente, seccion FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?) ORDER BY id_det',
            [$code, $code],
        ));
        if ((string) $row['tipo'] === IngresoForm::SIMPLE) {
            $lines = array_slice($lines, 0, 1);
        }
        $price = Query::select($this->connection, "SELECT precio FROM tesoingresos_precios WHERE estado = 'S' AND ingreso = ? ORDER BY precio, fecha LIMIT 1", [$code])[0]['precio'] ?? 0;
        $sources = array_values(array_unique(array_map(
            static fn (array $source): string => (string) $source['fuente'],
            Query::select($this->connection, "SELECT fuente FROM tesoingresos_fuentes WHERE codigo = ? AND estado = 'S' ORDER BY id", [$code]),
        )));

        return new IngresoDetalle(
            $code,
            (string) $row['nombre'],
            (string) $row['tipo'],
            (string) $row['estado'],
            $row['is_tercero'] === null ? null : (int) $row['is_tercero'],
            (string) $row['terceros'],
            (string) $row['tipoIngreso'],
            (string) $row['gravado'],
            $row['is_cuenta'] === null ? null : (int) $row['is_cuenta'],
            IngresoRepository::number($price),
            array_map(static fn (IngresoLinea $line): array => ['line' => $line, 'concept_name' => '', 'account_name' => '', 'classifier' => '', 'classifier_name' => '', 'source_name' => '', 'section_name' => ''], $lines),
            array_map(static fn (string $source): array => ['code' => $source, 'name' => ''], $sources),
        );
    }

    private function writeLines(string $code, IngresoForm $form): void
    {
        foreach ($form->lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES (?, ?, '4', ?, ?, ?, ?, 'S', '', ?, ?)",
                [$code, $line->concept, $form->type, $line->percentage, $line->budgetAccount, $line->classifierAccount, $line->source, $line->section],
            );
        }
    }

    private function writePrice(string $code, string $price, string $date): void
    {
        Query::execute($this->connection, "UPDATE tesoingresos_precios SET estado = 'N' WHERE ingreso = ?", [$code]);
        Query::execute($this->connection, "INSERT INTO tesoingresos_precios (ingreso, precio, fecha, estado) VALUES (?, ?, ?, 'S')", [$code, (float) $price, $date]);
    }

    /**
     * @param  list<string>  $sources
     */
    private function writeSources(string $code, array $sources): void
    {
        Query::execute($this->connection, "UPDATE tesoingresos_fuentes SET estado = 'N' WHERE codigo = ?", [$code]);
        foreach ($sources as $source) {
            Query::execute($this->connection, "INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES (?, ?, 'S')", [$code, $source]);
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
     * @param  list<IngresoLinea>  $lines
     * @return list<list<string>>
     */
    private static function auditRows(array $lines): array
    {
        return array_map(static fn (IngresoLinea $line): array => $line->toAuditRow(), $lines);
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
}
