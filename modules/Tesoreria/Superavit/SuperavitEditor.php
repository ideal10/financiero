<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Edits an active surplus (new: the legacy screens could only create and
 * annul): its date, concept and line values. A line may go from 0 up to
 * what the agreement added for it, the ceiling Crear used: the sum of the
 * agreement's additions of that year with the line's account, source,
 * budget section, payment method and expense validity (the line does not
 * keep the addition's id). A line no addition matches any more cannot go
 * above its current value. The total is recomputed as Crear does, from the
 * whole parts, and an audit entry "editar" lists the values before and after.
 */
final class SuperavitEditor
{
    public const string NOT_ACTIVE = 'Solo se pueden editar los superávit activos.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The ceiling of each line of the surplus, by line id.
     *
     * @return array<int, float>
     */
    public function ceilings(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT d.id, d.valor,
                    (SELECT SUM(a.valor) FROM ccpet_adiciones a
                      WHERE a.id_acuerdo = s.id_acuerdo AND a.vigencia = s.vigencia AND a.cuenta = d.rubro AND a.fuente = d.fuente
                        AND a.seccion_presupuestal = d.seccion_presupuestal AND a.medio_pago = d.medio_pago
                        AND a.codigo_vigenciag = d.vigencia_gasto) AS tope
               FROM tesosuperavit_det d JOIN tesosuperavit s ON s.id = d.id_tesosuperavit
              WHERE d.id_tesosuperavit = ? ORDER BY d.id',
            [(string) $number],
        );
        $ceilings = [];
        foreach ($rows as $row) {
            $ceilings[(int) $row['id']] = $row['tope'] === null ? (float) $row['valor'] : (float) $row['tope'];
        }

        return $ceilings;
    }

    /**
     * @throws InvalidSuperavit when it does not exist, is not active or a value is out of range
     */
    public function edit(SuperavitEdicion $edit, AuditContext $audit): void
    {
        $header = Query::select($this->connection, 'SELECT fecha, concepto, valor, estado FROM tesosuperavit WHERE id = ?', [(string) $edit->number])[0] ?? null;
        if ($header === null) {
            throw new InvalidSuperavit("El superávit {$edit->number} no existe.");
        }
        if ($header['estado'] !== 'S') {
            throw new InvalidSuperavit(self::NOT_ACTIVE);
        }

        $lines = Query::select($this->connection, 'SELECT id, rubro, fuente, valor FROM tesosuperavit_det WHERE id_tesosuperavit = ? ORDER BY id', [(string) $edit->number]);
        $ceilings = $this->ceilings($edit->number);
        $total = 0;
        $changes = [];
        $updates = [];
        foreach ($lines as $line) {
            $id = (int) $line['id'];
            $before = (float) $line['valor'];
            $after = array_key_exists($id, $edit->values) ? Superavit::checkedValue($edit->values[$id], $ceilings[$id] ?? $before) : $before;
            $total += (int) $after;
            if ($after !== $before) {
                $updates[$id] = $after;
                $changes[] = [(string) $line['rubro'], (string) $line['fuente'], number_format($before, 2), number_format($after, 2)];
            }
        }

        $this->connection->begin_transaction();
        try {
            Query::execute(
                $this->connection,
                'UPDATE tesosuperavit SET fecha = ?, concepto = ?, valor = ? WHERE id = ?',
                [$edit->date, $edit->concept, (string) $total, (string) $edit->number],
            );
            foreach ($updates as $id => $value) {
                Query::execute($this->connection, 'UPDATE tesosuperavit_det SET valor = ? WHERE id = ?', [(string) $value, (string) $id]);
            }
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Edit,
                SuperavitRecorder::AUDIT_FUNCTION,
                (string) $edit->number,
                new AuditDetail(
                    [
                        'Superávit' => (string) $edit->number,
                        'Fecha' => $header['fecha'].' → '.$edit->date,
                        'Concepto' => $header['concepto'].' → '.$edit->concept,
                        'Valor' => number_format((float) $header['valor'], 2).' → '.number_format($total, 2),
                    ],
                    ['Rubro', 'Fuente', 'Valor anterior', 'Valor nuevo'],
                    $changes,
                ),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
