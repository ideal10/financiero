<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Audit\AuditAction;
use App\Query;
use mysqli;
use Throwable;

/**
 * Saves the withholdings as ModelRetenciones (insertCabecera(),
 * updateCabecera(), insertDetalle(), updateStatus()) did, in one
 * transaction with bound values, with the same two audit entries.
 *
 * Kept on purpose, each with a test:
 * - a new withholding takes the highest numeric code plus one, type C
 *   (compound), participation N and destination '', and is refused when
 *   another one has the same name; Editar does not check it;
 * - saving deletes the stored lines, their budget lines and the sources
 *   (`tesoretenciones_det_fuentes`, which nothing reads) under the code and
 *   writes the lines again; no source is written (the screen never sent
 *   one); an empty concept is stored as -1;
 * - switching the state compares the code as a number (1 matches "01").
 *
 * Fixed on purpose (docs/es/tesoreria/retenciones-pago.md), each with a test:
 * - the lines of a new withholding are stored under its code; the legacy
 *   model stored them under the table's `id`, so where both differed the
 *   new withholding showed no lines until it was edited;
 * - each line's cod_presu is the highest numeric one plus one; the legacy
 *   model took a text maximum ("99" above "100"), so lines shared one;
 * - Editar keeps the state, the type and the participation; the legacy
 *   model re-activated the withholding and forced type C and participation N.
 */
final class RetencionPagoRecorder
{
    /** `teso_funciones.id` the legacy model logged every action under. */
    public const int AUDIT_FUNCTION_ID = 2;

    public const string NAME_TAKEN = 'El nombre ya existe, pruebe con uno diferente.';

    public const string NOT_FOUND = 'La retención no existe.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @return string the new withholding's code
     *
     * @throws InvalidRetencionPago when the name is taken
     */
    public function create(RetencionPago $withholding, AuditoriaRetencion $audit): string
    {
        return $this->transaction(function () use ($withholding, $audit): string {
            if (Query::select($this->connection, 'SELECT id FROM tesoretenciones WHERE nombre = ? LIMIT 1', [$withholding->name]) !== []) {
                throw new InvalidRetencionPago(self::NAME_TAKEN);
            }
            $code = (string) ((int) (Query::select($this->connection, 'SELECT MAX(CAST(codigo AS SIGNED)) AS consecutivo FROM tesoretenciones FOR UPDATE')[0]['consecutivo'] ?? 0) + 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoretenciones (codigo, nombre, tipo, estado, retencion, terceros, iva, destino, nomina, participacion)
                 VALUES (?, ?, 'C', 'S', ?, ?, ?, '', ?, 'N')",
                [$code, $withholding->name, (string) $withholding->value, self::flag($withholding->forThirdParties), self::flag($withholding->isVat), self::flag($withholding->isPayroll)],
            );
            $this->writeLines($code, $withholding->lines);
            $this->log($audit, AuditAction::Create, $code);

            return $code;
        });
    }

    /**
     * @throws InvalidRetencionPago when the withholding does not exist
     */
    public function update(string $code, RetencionPago $withholding, AuditoriaRetencion $audit): void
    {
        $this->transaction(function () use ($code, $withholding, $audit): void {
            if (Query::select($this->connection, 'SELECT id FROM tesoretenciones WHERE codigo = ? LIMIT 1', [$code]) === []) {
                throw new InvalidRetencionPago(self::NOT_FOUND);
            }
            Query::execute(
                $this->connection,
                "UPDATE tesoretenciones SET nombre = ?, retencion = ?, terceros = ?, iva = ?, nomina = ? WHERE codigo = ?",
                [$withholding->name, (string) $withholding->value, self::flag($withholding->forThirdParties), self::flag($withholding->isVat), self::flag($withholding->isPayroll), $code],
            );
            $this->writeLines($code, $withholding->lines);
            $this->log($audit, AuditAction::Edit, $code);
        });
    }

    /**
     * Activates (S) or deactivates (N) a withholding.
     *
     * @throws InvalidRetencionPago when the state is not S or N, or no withholding has the code
     */
    public function setStatus(string $code, string $status, AuditoriaRetencion $audit): void
    {
        if (! in_array($status, ['S', 'N'], true) || preg_match('/^\d+$/', $code) !== 1) {
            throw new InvalidRetencionPago(self::NOT_FOUND);
        }
        $number = (string) (int) $code;
        $this->transaction(function () use ($number, $status, $audit): void {
            if (Query::select($this->connection, 'SELECT id FROM tesoretenciones WHERE codigo + 0 = ? LIMIT 1', [$number]) === []) {
                throw new InvalidRetencionPago(self::NOT_FOUND);
            }
            Query::execute($this->connection, 'UPDATE tesoretenciones SET estado = ? WHERE codigo + 0 = ?', [$status, $number]);
            $this->log($audit, AuditAction::Edit, $number);
        });
    }

    /**
     * @param  list<RetencionPagoLinea>  $lines
     */
    private function writeLines(string $key, array $lines): void
    {
        Query::execute($this->connection, 'DELETE FROM tesoretenciones_det WHERE codigo = ?', [$key]);
        Query::execute($this->connection, 'DELETE FROM tesoretenciones_det_presu WHERE codigo = ?', [$key]);
        Query::execute($this->connection, 'DELETE FROM tesoretenciones_det_fuentes WHERE retencion_id = ?', [$key]);
        foreach ($lines as $line) {
            $budgetCode = (string) ((int) (Query::select($this->connection, 'SELECT MAX(CAST(cod_presu AS UNSIGNED)) AS consecutivo FROM tesoretenciones_det')[0]['consecutivo'] ?? 0) + 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoretenciones_det (codigo, cod_presu, conceptocausa, conceptoingreso, modulo, tipoconce, porcentaje, estado, conceptosgr, destino)
                 VALUES (?, ?, ?, ?, 4, 'RE-RI', ?, 'S', ?, ?)",
                [$key, $budgetCode, RetencionPagoLinea::storedConcept($line->causationConcept), RetencionPagoLinea::storedConcept($line->incomeConcept),
                    (string) $line->percentage, RetencionPagoLinea::storedConcept($line->sgrConcept), $line->destination],
            );
            Query::execute(
                $this->connection,
                'INSERT INTO tesoretenciones_det_presu (id_retencion, codigo, cod_presu, cuentapres, cuenta_clasificadora, fuente, seccion) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [(string) $this->connection->insert_id, $key, $budgetCode, $line->account, $line->classifierAccount, $line->source, $line->section],
            );
        }
    }

    /**
     * The entry in `teso_auditoria` ("Crear" or "Editar") and, when the
     * request came from a menu option, in `auditoria`.
     */
    private function log(AuditoriaRetencion $audit, AuditAction $action, string $code): void
    {
        $context = $audit->context;
        Query::execute(
            $this->connection,
            'INSERT INTO teso_auditoria (teso_funciones_id, accion, cedula, usuario, ip, consecutivo) VALUES (?, ?, ?, ?, ?, ?)',
            [(string) self::AUDIT_FUNCTION_ID, ucfirst($action->value), $audit->userDocument, mb_substr($audit->userName, 0, 25), $context->ipAddress, $code],
        );
        if ($context->moduleId === 0) {
            return;
        }
        Query::execute(
            $this->connection,
            "INSERT INTO auditoria (modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '')",
            [(string) $context->moduleId, (string) $context->optionId, (string) $context->userId, $action->value, $context->ipAddress, ucfirst(strtolower($audit->optionName)), $context->recordedAt, $code],
        );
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

    private static function flag(bool $value): string
    {
        return $value ? '1' : '0';
    }
}
