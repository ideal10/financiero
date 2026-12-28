<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Crea, edita, activa, desactiva y elimina las cuentas bancarias. Reemplaza lo
 * que escribían teso-cuentas-bancarias-{crear,editar,buscar}.php.
 *
 * Diferencias a propósito:
 *   - se guarda una cuenta a la vez; antes, todas las de un banco, y la que
 *     faltaba en la lista se borraba aunque tuviera movimientos;
 *   - no cambia la cuenta contable con movimientos, ni el número que ya está en
 *     documentos, ni se repite un número;
 *   - solo se elimina la que nunca se ha usado; las demás se desactivan;
 *   - todo va en una transacción, con su auditoría.
 */
final readonly class CuentaBancariaRecorder
{
    public const string NOT_FOUND = 'La cuenta bancaria no existe.';

    /** El nombre de la función en el reporte de auditoría. */
    public const string AUDIT_FUNCTION = 'Cuentas bancarias';

    public function __construct(private Connection $db, private CuentaBancariaRepository $repository)
    {
    }

    /**
     * @throws InvalidCuentaBancaria
     */
    public function create(CuentaBancariaForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($form, $audit): void {
            $this->lock();
            $this->assertAccount($form->account);
            $this->assertBank($form->bank);
            $this->assertNumberIsFree($form->number);

            // cuentant es la cuenta del plan anterior; las nuevas no tienen.
            $this->db->table('tesobancosctas')->insert(self::row($form) + ['estado' => 'S', 'cuentant' => '']);
            $this->record($audit, AuditAction::Create, $form->account, new AuditDetail(self::saved($form, true)->auditHeader()));
        });
    }

    /**
     * Solo se revisa lo que cambia: una vieja que ya no cumple se puede corregir por partes.
     *
     * @throws InvalidCuentaBancaria
     */
    public function update(string $account, CuentaBancariaForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($account, $form, $audit): void {
            $this->lock();
            $before = $this->repository->find($account) ?? throw new InvalidCuentaBancaria(self::NOT_FOUND);
            if ($form->account !== $before->account) {
                if ($this->repository->hasMovements($before->account)) {
                    throw new InvalidCuentaBancaria('Ya tiene movimientos contables: no se puede cambiar su cuenta contable. Cree otra cuenta bancaria y desactive esta.');
                }
                $this->assertWithoutSources($before);
                $this->assertAccount($form->account);
            }
            if ($form->number !== $before->number) {
                if ($this->repository->numberIsUsed($before->number)) {
                    throw new InvalidCuentaBancaria("El número {$before->number} ya está en documentos: si cambia, no la encontrarían. Cree otra cuenta bancaria y desactive esta.");
                }
                $this->assertNumberIsFree($form->number, $before->account);
            }
            if ($form->bank !== $before->bank) {
                $this->assertBank($form->bank);
            }
            if ([$form->bank, $form->number, $form->type->value] !== [$before->bank, $before->number, $before->type] && $this->repository->checkbooks($before) > 0) {
                throw new InvalidCuentaBancaria('Tiene chequeras: no se puede cambiar su banco, su número ni su tipo.');
            }

            $this->db->table('tesobancosctas')->where('cuenta', $before->account)->update(self::row($form));
            $this->record($audit, AuditAction::Edit, $form->account, AuditDetail::changes(
                ['Cuenta' => $before->number],
                $before->auditHeader(),
                self::saved($form, $before->isActive)->auditHeader(),
            ));
        });
    }

    /**
     * Una inactiva deja de ofrecerse en los documentos nuevos; los guardados no cambian.
     *
     * @throws InvalidCuentaBancaria
     */
    public function setActive(string $account, bool $active, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($account, $active, $audit): void {
            $this->lock();
            $before = $this->repository->find($account) ?? throw new InvalidCuentaBancaria(self::NOT_FOUND);
            if ($before->isActive === $active) {
                return;
            }
            $this->db->table('tesobancosctas')->where('cuenta', $before->account)->update(['estado' => $active ? 'S' : 'N']);
            $after = new CuentaBancaria($before->account, $before->bank, $before->number, $before->type, $active);
            $this->record($audit, AuditAction::Edit, $before->account, AuditDetail::changes(['Cuenta' => $before->number], $before->auditHeader(), $after->auditHeader()));
        });
    }

    /**
     * @throws InvalidCuentaBancaria
     */
    public function delete(string $account, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($account, $audit): void {
            $this->lock();
            $before = $this->repository->find($account) ?? throw new InvalidCuentaBancaria(self::NOT_FOUND);
            if ($this->repository->hasMovements($before->account) || $this->repository->numberIsUsed($before->number) || $this->repository->checkbooks($before) > 0) {
                throw new InvalidCuentaBancaria('Ya se ha usado: no se puede eliminar. Desactívela para que no se ofrezca más.');
            }
            $this->assertWithoutSources($before);
            $this->db->table('tesobancosctas')->where('cuenta', $before->account)->delete();
            $this->record($audit, AuditAction::Delete, $before->account, new AuditDetail($before->auditHeader()));
        });
    }

    /** Dos que guardan a la vez esperan, para no repetir un número ni una cuenta contable. */
    private function lock(): void
    {
        $this->db->table('tesobancosctas')->lockForUpdate()->pluck('cuenta');
    }

    /**
     * @throws InvalidCuentaBancaria
     */
    private function assertAccount(string $account): void
    {
        if (! $this->repository->isFree($account)) {
            throw new InvalidCuentaBancaria('La cuenta contable debe ser auxiliar, activa, de bancos ('.implode(', ', CuentaBancariaRepository::PREFIXES).') y no estar en otra cuenta bancaria.');
        }
    }

    /**
     * @throws InvalidCuentaBancaria
     */
    private function assertBank(string $document): void
    {
        if ($this->repository->activeBank($document) === null) {
            throw new InvalidCuentaBancaria('El banco no es un tercero activo.');
        }
    }

    /**
     * @throws InvalidCuentaBancaria
     */
    private function assertNumberIsFree(string $number, string $except = ''): void
    {
        $others = $this->repository->accountsNumbered($number, $except);
        if ($others !== []) {
            throw new InvalidCuentaBancaria("El número {$number} ya está en la cuenta contable ".implode(', ', $others).'.');
        }
    }

    /**
     * @throws InvalidCuentaBancaria
     */
    private function assertWithoutSources(CuentaBancaria $account): void
    {
        if ($this->repository->sources($account->account) !== []) {
            throw new InvalidCuentaBancaria('Tiene fuentes en Relación fuente - banco: quíteselas primero.');
        }
    }

    /**
     * @return array{cuenta: string, tercero: string, ncuentaban: string, tipo: string}
     */
    private static function row(CuentaBancariaForm $form): array
    {
        return ['cuenta' => $form->account, 'tercero' => $form->bank, 'ncuentaban' => $form->number, 'tipo' => $form->type->value];
    }

    private static function saved(CuentaBancariaForm $form, bool $isActive): CuentaBancaria
    {
        return new CuentaBancaria($form->account, $form->bank, $form->number, $form->type->value, $isActive);
    }

    private function record(AuditContext $audit, AuditAction $action, string $account, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $account, $detail));
    }
}
