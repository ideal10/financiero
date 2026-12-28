<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Catalogo;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Exogena\InvalidExogena;

/**
 * Creates, edits, activates and deactivates formats, concepts and calculated
 * columns. Replaces what cont-{formatos,conceptos,columnas}Exogena*.php wrote.
 *
 * Deliberate difference: the code of a format or concept already configured
 * cannot change (its name can). The configurations point to the code, so the
 * legacy screens left them without a concept.
 */
final readonly class CatalogoRecorder
{
    public function __construct(private Connection $db, private CatalogoRepository $repository)
    {
    }

    /**
     * @param  string  $year  the current year, which concepts keep as their `vigencia`
     *
     * @throws InvalidExogena
     */
    public function create(Catalogo $catalog, CatalogoForm $form, string $year, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($catalog, $form, $year, $audit): int {
            $this->assertIsFree($catalog, $form);
            $this->assertFormatIsActive($catalog, $form);
            $id = (int) $this->db->table($catalog->table())->insertGetId(['nombre' => $form->name, 'estado' => 'S'] + match ($catalog) {
                Catalogo::Formatos => ['formato' => $form->format],
                Catalogo::Conceptos => ['formato' => $form->format, 'codigo' => $form->code, 'vigencia' => $year],
                Catalogo::Columnas => ['tipo' => '2'],
            });
            $record = new RegistroCatalogo($catalog, $id, $form->format, $form->code, $form->name, true);
            $this->record($audit, AuditAction::Create, $record, new AuditDetail($record->auditHeader()));

            return $id;
        });
    }

    /**
     * @throws InvalidExogena
     */
    public function update(Catalogo $catalog, int $id, CatalogoForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($catalog, $id, $form, $audit): void {
            $before = $this->lock($catalog, $id);
            $this->assertIsFree($catalog, $form, $id);
            if ($form->format !== $before->format || $form->code !== $before->code) {
                if ($this->repository->isUsed($before)) {
                    throw new InvalidExogena("{$catalog->singular()} ya está en uso: solo se puede cambiar su nombre. Si necesita otro código, cree uno nuevo y desactive este.");
                }
                $this->assertFormatIsActive($catalog, $form);
            }

            $after = new RegistroCatalogo($catalog, $id, $form->format, $form->code, $form->name, $before->isActive);
            $this->db->table($catalog->table())->where('id', $id)->update(['nombre' => $form->name] + match ($catalog) {
                Catalogo::Formatos => ['formato' => $form->format],
                Catalogo::Conceptos => ['formato' => $form->format, 'codigo' => $form->code],
                Catalogo::Columnas => [],
            });
            $this->record($audit, AuditAction::Edit, $after, AuditDetail::changes(['Registro' => $before->label()], $before->auditHeader(), $after->auditHeader()));
        });
    }

    /**
     * An inactive one is not offered in new configurations; the saved ones keep it.
     *
     * @throws InvalidExogena
     */
    public function setActive(Catalogo $catalog, int $id, bool $active, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($catalog, $id, $active, $audit): void {
            $before = $this->lock($catalog, $id);
            if ($before->isActive === $active) {
                return;
            }
            $after = new RegistroCatalogo($catalog, $id, $before->format, $before->code, $before->name, $active);
            $this->db->table($catalog->table())->where('id', $id)->update(['estado' => $active ? 'S' : 'N']);
            $this->record($audit, AuditAction::Edit, $after, AuditDetail::changes(['Registro' => $before->label(), 'Nombre' => $before->name], ['Estado' => $before->auditHeader()['Estado']], ['Estado' => $after->auditHeader()['Estado']]));
        });
    }

    /**
     * @throws InvalidExogena
     */
    private function lock(Catalogo $catalog, int $id): RegistroCatalogo
    {
        $this->db->table($catalog->table())->where('id', $id)->lockForUpdate()->first();

        return $this->repository->find($catalog, $id) ?? throw new InvalidExogena("{$catalog->singular()} no existe.");
    }

    /**
     * @throws InvalidExogena
     */
    private function assertIsFree(Catalogo $catalog, CatalogoForm $form, int $exceptId = 0): void
    {
        if ($this->repository->exists($catalog, $form, $exceptId)) {
            throw new InvalidExogena("{$catalog->singular()} ya existe, pruebe con otro.");
        }
    }

    /**
     * @throws InvalidExogena
     */
    private function assertFormatIsActive(Catalogo $catalog, CatalogoForm $form): void
    {
        if ($catalog === Catalogo::Conceptos && ! in_array($form->format, array_column($this->repository->activeFormats(), 'code'), true)) {
            throw new InvalidExogena("El formato {$form->format} no existe o está inactivo.");
        }
    }

    private function record(AuditContext $audit, AuditAction $action, RegistroCatalogo $record, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, $record->catalog->title(), $record->label(), $detail));
    }
}
