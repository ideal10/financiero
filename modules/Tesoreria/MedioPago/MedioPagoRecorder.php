<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Crea, edita, activa y desactiva los medios de pago. Reemplaza lo que
 * escribía vue/tesoreria/teso-mediosdepagonew.php.
 *
 * Diferencias a propósito:
 *   - el número lo asigna el sistema; antes se digitaba, y en Nómina, cuya
 *     tabla no tiene llave, se podía repetir;
 *   - no se repite el nombre en un mismo uso, ni el tercero entre los activos de
 *     Tesorería, ni cambia el tercero que ya está en recaudos;
 *   - se puede desactivar, y todo va en una transacción con su auditoría.
 */
final readonly class MedioPagoRecorder
{
    public const string NOT_FOUND = 'El medio de pago no existe.';

    /** El nombre de la función en el reporte de auditoría. */
    public const string AUDIT_FUNCTION = 'Medios de pago';

    public function __construct(private Connection $db, private MedioPagoRepository $repository)
    {
    }

    /**
     * @return string el código guardado (MedioPago::code())
     *
     * @throws InvalidMedioPago
     */
    public function create(MedioPagoForm $form, AuditContext $audit): string
    {
        return $this->db->transaction(function () use ($form, $audit): string {
            $this->lock($form->use);
            $this->assertNameIsFree($form);
            $this->assertAccount($form->account);
            $this->assertThirdParty($form->thirdParty, $form->use);

            $saved = new MedioPago($form->use, $this->repository->nextNumber($form->use), $form->name, $form->account, $form->thirdParty, true);
            $this->db->table($form->use->table())->insert([
                'id' => $saved->number,
                'nombre' => $saved->name,
                'cuentacontable' => $saved->account,
                'tercero' => $saved->thirdParty,
                'estado' => 'S',
                'tipo' => $form->use->storedType(),
            ]);
            $this->record($audit, AuditAction::Create, $saved, new AuditDetail(['Código' => (string) $saved->number] + $saved->auditHeader()));

            return $saved->code();
        });
    }

    /**
     * Solo se revisa lo que cambia: uno viejo que ya no cumple se puede corregir por partes.
     *
     * @throws InvalidMedioPago
     */
    public function update(string $code, MedioPagoForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($code, $form, $audit): void {
            $before = $this->locked($code);
            if ($form->use !== $before->use) {
                throw new InvalidMedioPago('Un medio de pago no cambia de uso. Cree otro y desactive este.');
            }
            if ($form->name !== $before->name) {
                $this->assertNameIsFree($form, $before->number);
            }
            if ($form->account !== $before->account) {
                $this->assertAccount($form->account);
            }
            if ($form->thirdParty !== $before->thirdParty) {
                if ($this->repository->thirdPartyIsUsed($before->thirdParty)) {
                    throw new InvalidMedioPago('Ya hay recaudos con este tercero como medio de pago: si cambia, no lo encontrarían. Cree otro y desactive este.');
                }
                $this->assertThirdParty($form->thirdParty, $form->use, $before);
            }

            $saved = new MedioPago($before->use, $before->number, $form->name, $form->account, $form->thirdParty, $before->isActive);
            $this->db->table($before->use->table())->where('id', $before->number)->update(['nombre' => $saved->name, 'cuentacontable' => $saved->account, 'tercero' => $saved->thirdParty]);
            $this->recordChanges($audit, $before, $saved);
        });
    }

    /**
     * Uno inactivo deja de ofrecerse en los documentos nuevos; los guardados no cambian.
     *
     * @throws InvalidMedioPago
     */
    public function setActive(string $code, bool $active, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($code, $active, $audit): void {
            $before = $this->locked($code);
            if ($before->isActive === $active) {
                return;
            }
            if ($active) {
                $this->assertThirdPartyIsFree($before->thirdParty, $before->use, $before->number);
            }
            $this->db->table($before->use->table())->where('id', $before->number)->update(['estado' => $active ? 'S' : 'N']);
            $this->recordChanges($audit, $before, new MedioPago($before->use, $before->number, $before->name, $before->account, $before->thirdParty, $active));
        });
    }

    /**
     * El medio, con su tabla bloqueada. Si el número está repetido no se toca,
     * porque cambiarían los dos.
     *
     * @throws InvalidMedioPago
     */
    private function locked(string $code): MedioPago
    {
        $medio = $this->repository->find($code) ?? throw new InvalidMedioPago(self::NOT_FOUND);
        $numbers = array_count_values($this->lock($medio->use));
        if (($numbers[$medio->number] ?? 0) > 1) {
            throw new InvalidMedioPago("Hay {$numbers[$medio->number]} medios de {$medio->use->label()} con el número {$medio->number}: pida a soporte que los separe antes de cambiarlos.");
        }

        return $this->repository->find($code) ?? throw new InvalidMedioPago(self::NOT_FOUND);
    }

    /**
     * Dos que guardan a la vez esperan, para no repetir el número ni el tercero.
     *
     * @return list<int>
     */
    private function lock(UsoMedio $use): array
    {
        return $this->db->table($use->table())->lockForUpdate()->pluck('id')->map(intval(...))->all();
    }

    /**
     * @throws InvalidMedioPago
     */
    private function assertNameIsFree(MedioPagoForm $form, int $except = 0): void
    {
        $other = $this->repository->numberNamed($form->name, $form->use, $except);
        if ($other !== null) {
            throw new InvalidMedioPago("El medio {$other} de {$form->use->label()} ya tiene ese nombre.");
        }
    }

    /**
     * @throws InvalidMedioPago
     */
    private function assertAccount(string $account): void
    {
        if (! $this->repository->isPostable($account)) {
            throw new InvalidMedioPago('La cuenta contable debe ser auxiliar y estar activa.');
        }
    }

    /**
     * @throws InvalidMedioPago
     */
    private function assertThirdParty(string $document, UsoMedio $use, ?MedioPago $before = null): void
    {
        if (! $use->hasThirdParty()) {
            return;
        }
        if (! $this->repository->isActiveThirdParty($document)) {
            throw new InvalidMedioPago('El tercero no existe o está inactivo.');
        }
        if ($before === null || $before->isActive) {
            $this->assertThirdPartyIsFree($document, $use, $before->number ?? 0);
        }
    }

    /**
     * @throws InvalidMedioPago
     */
    private function assertThirdPartyIsFree(string $document, UsoMedio $use, int $except): void
    {
        $others = $this->repository->activeWithThirdParty($document, $use, $except);
        if ($others !== []) {
            throw new InvalidMedioPago('Ese tercero ya es del medio '.implode(', ', $others).', y los recaudos solo guardan el tercero: no se sabría cuál se usó.');
        }
    }

    private function recordChanges(AuditContext $audit, MedioPago $before, MedioPago $after): void
    {
        $this->record($audit, AuditAction::Edit, $before, AuditDetail::changes(
            ['Código' => (string) $before->number, 'Medio' => $before->use->label().' - '.$before->name],
            $before->auditHeader(),
            $after->auditHeader(),
        ));
    }

    private function record(AuditContext $audit, AuditAction $action, MedioPago $medio, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $medio->code(), $detail));
    }
}
