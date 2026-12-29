<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\ExogenaTesoreria\InvalidExogenaTesoreria;

/**
 * Creates, changes, turns on or off and deletes the 2276 columns.
 *
 * Deliberate difference: the legacy edit kept the old payroll types when all
 * of them were removed; here the column is left without any.
 */
final readonly class ColumnaNominaRecorder
{
    private const array AUDIT_COLUMNS = ['Variable', 'Nombre'];

    public function __construct(private Connection $db, private ColumnaNominaRepository $repository)
    {
    }

    /**
     * @throws InvalidExogenaTesoreria
     */
    public function create(ColumnaNominaForm $form, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($form, $audit): int {
            $id = 1 + (int) $this->db->table('contcodigosinternos')->lockForUpdate()->max('idnum');
            $this->assertIsFree($form, 0);
            $this->db->table('contcodigosinternos')->insert(['idnum' => $id, 'codigo' => $form->codigo, 'nombre' => $form->nombre, 'estado' => 'S']);
            $column = new ColumnaNomina($id, $form->codigo, $form->nombre, true, $this->resolve($form->variables, []));
            $this->insertVariables($column);
            $this->record($audit, AuditAction::Create, $column, new AuditDetail($column->auditHeader(), self::AUDIT_COLUMNS, $column->auditRows()));

            return $id;
        });
    }

    /**
     * @throws InvalidExogenaTesoreria
     */
    public function update(int $id, ColumnaNominaForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($id, $form, $audit): void {
            $before = $this->lock($id);
            $this->assertIsFree($form, $id);
            $after = new ColumnaNomina($id, $form->codigo, $form->nombre, $before->isActive, $this->resolve($form->variables, $before->variables));
            $this->db->table('contcodigosinternos')->where('idnum', $id)->update(['codigo' => $after->codigo, 'nombre' => $after->nombre]);
            $this->db->table('contcodigosinternos_det')->where('idnum', $id)->delete();
            $this->insertVariables($after);
            $this->record($audit, AuditAction::Edit, $after, AuditDetail::changes(['Columna' => $before->codigo.' - '.$before->nombre], $before->auditHeader(), $after->auditHeader(), self::AUDIT_COLUMNS, $before->auditRows(), $after->auditRows()));
        });
    }

    /**
     * @throws InvalidExogenaTesoreria
     */
    public function setActive(int $id, bool $active, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($id, $active, $audit): void {
            $before = $this->lock($id);
            if ($before->isActive === $active) {
                return;
            }
            $after = new ColumnaNomina($id, $before->codigo, $before->nombre, $active, $before->variables);
            $this->db->table('contcodigosinternos')->where('idnum', $id)->update(['estado' => $active ? 'S' : 'N']);
            $this->record($audit, AuditAction::Edit, $after, AuditDetail::changes(['Columna' => $before->codigo.' - '.$before->nombre], ['Estado' => $before->auditHeader()['Estado']], ['Estado' => $after->auditHeader()['Estado']]));
        });
    }

    /**
     * @throws InvalidExogenaTesoreria
     */
    public function delete(int $id, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($id, $audit): void {
            $before = $this->lock($id);
            $this->db->table('contcodigosinternos')->where('idnum', $id)->delete();
            $this->db->table('contcodigosinternos_det')->where('idnum', $id)->delete();
            $this->record($audit, AuditAction::Delete, $before, new AuditDetail($before->auditHeader(), self::AUDIT_COLUMNS, $before->auditRows()));
        });
    }

    /**
     * The payroll types of the codes: the ones the column already had keep
     * their stored name and concept, the rest come from the catalog.
     *
     * @param  list<string>  $codes
     * @param  list<Variable>  $stored
     * @return list<Variable>
     *
     * @throws InvalidExogenaTesoreria
     */
    private function resolve(array $codes, array $stored): array
    {
        $known = [];
        foreach ([...$this->repository->variables(), ...$stored] as $variable) {
            $known[$variable->codigo] = $variable;
        }

        return array_map(
            static fn (string $code): Variable => $known[$code] ?? throw new InvalidExogenaTesoreria("La variable de pago {$code} no existe."),
            $codes,
        );
    }

    private function insertVariables(ColumnaNomina $column): void
    {
        $next = 1 + (int) $this->db->table('contcodigosinternos_det')->lockForUpdate()->max('iddet');
        foreach ($column->variables as $variable) {
            $this->db->table('contcodigosinternos_det')->insert(['iddet' => $next++, 'idnum' => $column->id, 'codigo' => $variable->codigo, 'nombre' => $variable->nombre, 'concepto' => $variable->concepto, 'estado' => 'S']);
        }
    }

    /**
     * @throws InvalidExogenaTesoreria
     */
    private function lock(int $id): ColumnaNomina
    {
        $this->db->table('contcodigosinternos')->where('idnum', $id)->lockForUpdate()->first();

        return $this->repository->find($id) ?? throw new InvalidExogenaTesoreria('La columna no existe.');
    }

    /**
     * @throws InvalidExogenaTesoreria
     */
    private function assertIsFree(ColumnaNominaForm $form, int $exceptId): void
    {
        if ($this->repository->isTaken($form->codigo, $form->nombre, $exceptId)) {
            throw new InvalidExogenaTesoreria('La columna ya existe, pruebe con otro código y nombre.');
        }
    }

    private function record(AuditContext $audit, AuditAction $action, ColumnaNomina $column, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, 'Exógena Tesorería: columnas 2276', (string) $column->id, $detail));
    }
}
