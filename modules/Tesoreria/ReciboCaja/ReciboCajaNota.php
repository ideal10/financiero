<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * La nota para revelaciones de un recibo de caja (`teso_notasrevelaciones`).
 *
 * Se guarda como lo hacía notaspararevelacioneditar.php: se borra y se vuelve
 * a insertar con el valor del recibo y la fecha vacía (0000-00-00).
 */
final readonly class ReciboCajaNota
{
    /** Lo que cabe en `teso_notasrevelaciones.nota`. */
    public const int LENGTH = 900;

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @param  string  $userName  quien la escribe, como queda en la nota
     * @param  string  $hour  H:M sin ceros a la izquierda
     *
     * @throws InvalidReciboCaja si el recibo no existe o la nota es muy larga
     */
    public function save(int $number, string $note, string $userName, string $hour, AuditContext $audit): void
    {
        if (mb_strlen($note) > self::LENGTH) {
            throw new InvalidReciboCaja('La nota no puede tener más de '.self::LENGTH.' caracteres.');
        }

        $this->connection->begin_transaction();
        try {
            $receipt = Query::select($this->connection, 'SELECT CAST(valor AS CHAR) AS valor FROM tesoreciboscaja WHERE id_recibos = ? FOR UPDATE', [(string) $number])[0]
                ?? throw new InvalidReciboCaja("El recibo {$number} no existe.");
            $key = "modulo = 'teso' AND tipo_documento = '5' AND numero_documento = ?";
            $before = (string) (Query::select($this->connection, "SELECT nota FROM teso_notasrevelaciones WHERE {$key}", [(string) $number])[0]['nota'] ?? '');

            Query::execute($this->connection, "DELETE FROM teso_notasrevelaciones WHERE {$key}", [(string) $number]);
            Query::execute(
                $this->connection,
                "INSERT INTO teso_notasrevelaciones (hora, fecha, usuario, modulo, tipo_documento, numero_documento, valor_total_transaccion, nota)
                 VALUES (?, '0000-00-00', ?, 'teso', '5', ?, ?, ?)",
                [$hour, $userName, (string) $number, (string) $receipt['valor'], $note],
            );
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Edit,
                ReciboCajaAudit::FUNCTION_NAME,
                (string) $number,
                AuditDetail::changes(['Recibo' => (string) $number], ['Nota para revelaciones' => $before], ['Nota para revelaciones' => $note]),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
