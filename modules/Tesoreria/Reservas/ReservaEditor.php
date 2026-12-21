<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Edits an active reserve collection on Ver (new: the legacy screens could only
 * create and annul): its date, concept and line values. A line may go from
 * 0 up to what the agreement added for it, the ceiling Crear used: the sum
 * of the agreement's income additions of that year with the line's account,
 * source, expense validity and payment method (the line does not keep the
 * addition's id). A line no addition matches any more cannot go above its
 * current value. The total is recomputed as Crear does, from the whole
 * parts, and an audit entry "editar" lists the values before and after.
 */
final class ReservaEditor
{
    public const string NOT_ACTIVE = 'Solo se pueden editar las reservas activas.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The ceiling of each line of the collection, by line id.
     *
     * @return array<int, float>
     */
    public function ceilings(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT d.id, d.valor,
                    (SELECT SUM(a.valor) FROM ccpet_adiciones a
                      WHERE a.id_acuerdo = r.id_acuerdo AND a.vigencia = r.vigencia AND a.tipo_cuenta = 'I'
                        AND a.cuenta = d.rubro AND a.fuente = d.fuente AND a.codigo_vigenciag = d.vigencia_gasto
                        AND a.medio_pago = d.clasificador) AS tope
               FROM tesoreservas_det d JOIN tesoreservas r ON r.id = d.id_reserva
              WHERE d.id_reserva = ? ORDER BY d.id",
            [(string) $number],
        );
        $ceilings = [];
        foreach ($rows as $row) {
            $ceilings[(int) $row['id']] = $row['tope'] === null ? (float) $row['valor'] : (float) $row['tope'];
        }

        return $ceilings;
    }

    /**
     * @throws InvalidReserva when it does not exist, is not active or a value is out of range
     */
    public function edit(ReservaEdicion $edit, AuditContext $audit): void
    {
        $header = Query::select($this->connection, 'SELECT estado FROM tesoreservas WHERE id = ?', [(string) $edit->number])[0] ?? null;
        if ($header === null) {
            throw new InvalidReserva("La reserva {$edit->number} no existe.");
        }
        if ($header['estado'] !== 'S') {
            throw new InvalidReserva(self::NOT_ACTIVE);
        }

        $lines = Query::select($this->connection, 'SELECT id, valor FROM tesoreservas_det WHERE id_reserva = ? ORDER BY id', [(string) $edit->number]);
        $ceilings = $this->ceilings($edit->number);
        $total = 0;
        $updates = [];
        foreach ($lines as $line) {
            $id = (int) $line['id'];
            $before = (float) $line['valor'];
            $after = array_key_exists($id, $edit->values) ? Reserva::checkedValue($edit->values[$id], $ceilings[$id] ?? $before) : $before;
            $total += (int) $after;
            if ($after !== $before) {
                $updates[$id] = $after;
            }
        }

        $this->connection->begin_transaction();
        try {
            [$fieldsBefore, $linesBefore] = $this->snapshot($edit->number);
            Query::execute(
                $this->connection,
                'UPDATE tesoreservas SET fecha = ?, concepto = ?, valor = ? WHERE id = ?',
                [$edit->date, $edit->concept, (string) $total, (string) $edit->number],
            );
            foreach ($updates as $id => $value) {
                Query::execute($this->connection, 'UPDATE tesoreservas_det SET valor = ? WHERE id = ?', [(string) $value, (string) $id]);
            }
            [$fieldsAfter, $linesAfter] = $this->snapshot($edit->number);
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Edit,
                ReservaRecorder::AUDIT_FUNCTION,
                (string) $edit->number,
                AuditDetail::changes(['Reserva' => (string) $edit->number], $fieldsBefore, $fieldsAfter, ['Rubro', 'Fuente', 'Valor'], $linesBefore, $linesAfter),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * The collection's editable fields and its lines, as the audit shows them.
     *
     * @return array{0: array<string, string>, 1: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT fecha, concepto, valor FROM tesoreservas WHERE id = ?', [(string) $number])[0] ?? [];
        $lines = Query::select($this->connection, 'SELECT rubro, fuente, valor FROM tesoreservas_det WHERE id_reserva = ? ORDER BY id', [(string) $number]);

        return [
            [
                'Fecha' => (string) ($row['fecha'] ?? ''),
                'Concepto' => (string) ($row['concepto'] ?? ''),
                'Valor' => AuditDetail::amount((float) ($row['valor'] ?? 0)),
            ],
            array_map(fn (array $line): array => [(string) $line['rubro'], (string) $line['fuente'], AuditDetail::amount((float) $line['valor'])], $lines),
        ];
    }
}
