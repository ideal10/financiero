<?php

declare(strict_types=1);

namespace Modules\Administracion\Perfil;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use App\Identity\Legacy\LegacyUserAccounts;
use App\Identity\User;
use Illuminate\Database\Connection;
use LogicException;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Permiso\AlcancePermisos;
use Modules\Administracion\Permiso\DetallePermisos;
use Modules\Administracion\Permiso\Permiso;
use Modules\Administracion\Permiso\PermisoCatalog;
use Modules\Administracion\Permiso\PermisosPerfil;
use Modules\Administracion\Usuario\UsuarioRecorder;

/**
 * Crea, edita y elimina los perfiles con sus permisos. Cada guardado va en
 * una transacción con su registro de Auditoría.
 *
 * Diferencias a propósito con la pantalla anterior:
 *   - guardar un perfil borraba los permisos individuales de sus usuarios;
 *     ahora se pregunta a quién se le aplica el cambio;
 *   - eliminar un perfil borraba a sus usuarios sin decirlo; ahora se
 *     confirma, y se pueden trasladar a otro;
 *   - inactivarlo no preguntaba nada por ellos; ahora se trasladan o se
 *     inactivan.
 */
final readonly class PerfilRecorder
{
    public const string AUDIT_FUNCTION = 'Perfiles';

    /** El nombre que ya usaban los registros anteriores. */
    public const string AUDIT_PERMISSIONS = 'Permisos por perfil';

    public const string NOT_FOUND = 'El perfil no existe.';

    public const string OF_MAIN_ADMIN = 'Es el perfil del administrador principal: no se puede eliminar ni inactivar.';

    private PermisoCatalog $catalog;

    private DetallePermisos $details;

    private ConnectionAuditLog $log;

    private UsuarioRecorder $users;

    public function __construct(private Connection $db, private PerfilRepository $repository, private LegacyUserAccounts $accounts)
    {
        $this->catalog = new PermisoCatalog($db);
        $this->details = new DetallePermisos($this->catalog);
        $this->log = ConnectionAuditLog::forModuleZero($db);
        $this->users = new UsuarioRecorder($db, $accounts, $repository);
    }

    /**
     * @param  array<int, Permiso>  $permissions  opción => permiso; las que falten quedan sin ninguno
     * @return int el número del perfil
     *
     * @throws InvalidFormulario
     */
    public function create(PerfilForm $form, array $permissions, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($form, $permissions, $audit): int {
            $this->assertNameIsFree($form->name);
            $id = (int) $this->db->table('roles')->insertGetId($this->row($form), 'id_rol');
            $ofRole = new PermisosPerfil($this->db, $this->catalog, $id);
            $ofRole->initialize($permissions);
            $this->record($audit, AuditAction::Create, self::AUDIT_FUNCTION, $id, $this->details->listing($form->auditHeader(), $ofRole->ofProfile()));

            return $id;
        });
    }

    /**
     * @param  array<int, Permiso>  $changes  las opciones que se cambiaron en la pantalla
     * @param  AlcancePermisos|null  $scope  null si todavía no se ha preguntado
     * @param  DestinoUsuarios|null  $destination  para los usuarios, si se inactiva; null si todavía no se ha preguntado
     *
     * @throws InvalidFormulario
     * @throws AlcancePendiente si cambian los permisos, hay usuarios y no se ha dicho a quién se le aplican
     * @throws UsuariosPendientes si se inactiva con usuarios activos y no se ha dicho qué pasa con ellos
     */
    public function update(int $id, PerfilForm $form, array $changes, ?AlcancePermisos $scope, AuditContext $audit, ?DestinoUsuarios $destination = null): void
    {
        $this->db->transaction(function () use ($id, $form, $changes, $scope, $audit, $destination): void {
            $before = $this->repository->find($id, lock: true) ?? throw new InvalidFormulario(self::NOT_FOUND);
            $form = $form->keepingCaseOf($before);
            $this->assertNameIsFree($form->name, $id);
            $permissions = new PermisosPerfil($this->db, $this->catalog, $id);
            $changes = PermisosPerfil::changed($permissions->ofProfile(), $changes);
            if ($changes !== [] && $scope === null) {
                $users = $this->repository->affectedUsers($id);
                if ($users !== []) {
                    throw new AlcancePendiente($users, count($changes));
                }
            }

            if ($before->auditHeader() !== $form->auditHeader()) {
                $users = $before->active && ! $form->active ? $this->accounts->ofRole($id) : [];
                $settled = array_any($users, static fn (User $user): bool => $user->active)
                    ? $this->settleUsers($id, $users, $destination, DestinoUsuarios::DEACTIVATE, "Inactivación del perfil {$form->name}", $audit)
                    : [];
                $this->db->table('roles')->where('id_rol', $id)->update($this->row($form));
                $this->record($audit, AuditAction::Edit, self::AUDIT_FUNCTION, $id, AuditDetail::changes(['Perfil' => $form->name, ...$settled], $before->auditHeader(), $form->auditHeader()));
            }
            if ($changes !== []) {
                $this->changePermissions($id, $form->name, $permissions, $changes, $scope ?? AlcancePermisos::profileOnly(), $audit);
            }
        });
    }

    /**
     * @param  DestinoUsuarios|null  $destination  para sus usuarios; null si no se ha preguntado
     *
     * @throws InvalidFormulario
     * @throws UsuariosPendientes si tiene usuarios y no se ha dicho qué pasa con ellos
     */
    public function delete(int $id, AuditContext $audit, ?DestinoUsuarios $destination = null): void
    {
        $this->db->transaction(function () use ($id, $audit, $destination): void {
            $profile = $this->repository->find($id, lock: true) ?? throw new InvalidFormulario(self::NOT_FOUND);
            $users = $this->accounts->ofRole($id);
            $settled = $users === [] ? [] : $this->settleUsers($id, $users, $destination, DestinoUsuarios::DELETE, "Eliminación del perfil {$profile->name}", $audit);
            $permissions = (new PermisosPerfil($this->db, $this->catalog, $id))->ofProfile();
            foreach (['rol_priv' => 'id_rol', 'modulo_rol' => 'id_rol', 'modulos_secciones_permisos' => 'rol_id', 'modulos_niveles_permisos' => 'rol_id'] as $table => $column) {
                $this->db->table($table)->where($column, $id)->delete();
            }
            $this->db->table('roles')->where('id_rol', $id)->delete();
            $this->record($audit, AuditAction::Delete, self::AUDIT_FUNCTION, $id, $this->details->listing([...$profile->auditHeader(), ...$settled], $permissions));
        });
    }

    /**
     * Le asigna el perfil a un usuario que ya existe. Cada uno tiene un solo
     * perfil: sale del que tenía, con sus permisos individuales.
     *
     * @param  int  $previousRoleId  el que tenía cuando se confirmó
     * @param  bool  $fromPrevious  si se trasladó desde la lista de ese y no desde la de este
     *
     * @throws InvalidFormulario
     */
    public function addUser(int $id, int $userId, int $previousRoleId, AuditContext $audit, bool $fromPrevious = false): void
    {
        $this->db->transaction(function () use ($id, $userId, $previousRoleId, $audit, $fromPrevious): void {
            $profile = $this->repository->find($id, lock: true) ?? throw new InvalidFormulario(self::NOT_FOUND);
            $user = $this->accounts->find($userId) ?? throw new InvalidFormulario(UsuarioRecorder::NOT_FOUND);
            $refusal = match (true) {
                ! $profile->active => "El perfil {$profile->name} está inactivo: actívelo antes de agregarle usuarios.",
                $userId === UsuarioRecorder::MAIN_ADMIN => 'El administrador principal no se cambia de perfil desde aquí.',
                $user->roleId === $id => 'El usuario ya tiene este perfil.',
                $user->roleId !== $previousRoleId => 'El perfil del usuario cambió mientras confirmaba. Búsquelo de nuevo.',
                default => '',
            };
            if ($refusal !== '') {
                throw new InvalidFormulario($refusal);
            }
            $this->users->move($user, $id, $profile->name, $fromPrevious ? "Trasladado desde el perfil {$user->roleName}" : "Agregado desde el perfil {$profile->name}", $audit);
        });
    }

    /**
     * Hace con los usuarios lo que se confirmó: trasladarlos o lo que
     * corresponde a lo que se le hace al perfil.
     *
     * @param  non-empty-list<User>  $users  todos los del perfil
     * @param  string  $own  DELETE al eliminar el perfil, DEACTIVATE al inactivarlo
     * @return array<string, string> lo que se anota en el registro del perfil
     *
     * @throws InvalidFormulario
     * @throws UsuariosPendientes
     */
    private function settleUsers(int $id, array $users, ?DestinoUsuarios $destination, string $own, string $origin, AuditContext $audit): array
    {
        if ($this->repository->isOfMainAdmin($id)) {
            throw new InvalidFormulario(self::OF_MAIN_ADMIN);
        }
        if ($destination === null || ! in_array($destination->action, [$own, DestinoUsuarios::MOVE], true) || ! $destination->covers($users)) {
            throw new UsuariosPendientes();
        }
        $names = static fn (array $users): string => implode(', ', array_map(static fn (User $user): string => $user->displayName, $users));

        if ($destination->action === DestinoUsuarios::MOVE) {
            $target = $destination->roleId === $id ? null : $this->repository->find($destination->roleId, lock: true);
            if ($target === null || ! $target->active) {
                throw InvalidFormulario::fields(['perfil_destino' => 'Escoja otro perfil que esté activo.']);
            }
            foreach ($users as $user) {
                $this->users->move($user, $destination->roleId, $target->name, $origin, $audit);
            }

            return ["Usuarios trasladados a {$target->name}" => $names($users)];
        }
        if ($own === DestinoUsuarios::DELETE) {
            foreach ($users as $user) {
                $this->users->delete($user->localId, $audit, $origin);
            }

            return ['Usuarios eliminados' => $names($users)];
        }
        $active = array_filter($users, static fn (User $user): bool => $user->active);
        foreach ($active as $user) {
            $this->users->deactivate($user, $origin, $audit);
        }

        return ['Usuarios inactivados' => $names($active)];
    }

    /**
     * @param  array<int, Permiso>  $changes
     */
    private function changePermissions(int $id, string $name, PermisosPerfil $permissions, array $changes, AlcancePermisos $scope, AuditContext $audit): void
    {
        $users = array_column(
            array_filter($this->accounts->ofRole($id), static fn (User $user): bool => $user->localId !== UsuarioRecorder::MAIN_ADMIN),
            null,
            'localId',
        );
        $before = $permissions->ofProfile();
        $expected = $changed = $beforeOf = [];
        foreach ($users as $userId => $user) {
            $beforeOf[$userId] = $permissions->ofUser($userId);
            $receives = $scope->reaches($userId, $permissions->isIndividual($userId));
            $expected[$userId] = $receives ? array_replace($beforeOf[$userId], $changes) : $beforeOf[$userId];
            if (PermisosPerfil::changed($beforeOf[$userId], $expected[$userId]) !== []) {
                $changed[$userId] = $user;
            }
        }

        $permissions->apply($changes, array_keys($users), $scope);
        $this->assertSaved($id, array_replace($before, $changes), $expected);

        $names = static fn (array $users): string => $users === [] ? 'Ninguno' : implode(', ', array_map(static fn (User $user): string => $user->displayName, $users));
        $this->record($audit, AuditAction::Edit, self::AUDIT_PERMISSIONS, $id, $this->details->changes([
            'Perfil' => $name,
            ...($users === [] ? [] : [
                'Aplicado' => $scope->label(),
                'Usuarios que cambiaron' => $names($changed),
                'Usuarios que conservaron sus permisos' => $names(array_diff_key($users, $changed)),
            ]),
        ], $before, $changes));
        foreach ($changed as $userId => $user) {
            $this->log->record(new AuditEntry($audit, AuditAction::Edit, UsuarioRecorder::AUDIT_PERMISSIONS, $user->document, $this->details->changes([
                'Usuario' => $user->displayName,
                'Perfil' => $name,
                'Origen' => 'Cambio de permisos del perfil',
            ], $beforeOf[$userId], $expected[$userId])));
        }
    }

    /**
     * Vuelve a leer lo guardado: si a alguien no le quedó lo que se autorizó,
     * no se guarda nada.
     *
     * @param  array<int, Permiso>  $ofProfile
     * @param  array<int, array<int, Permiso>>  $ofUsers  usuario => sus permisos
     */
    private function assertSaved(int $id, array $ofProfile, array $ofUsers): void
    {
        $saved = new PermisosPerfil($this->db, $this->catalog, $id);
        foreach ([0 => $ofProfile] + $ofUsers as $userId => $expected) {
            if (PermisosPerfil::changed($saved->ofUser($userId), $expected) !== []) {
                throw new LogicException("Perfil {$id}: los permisos del usuario {$userId} no quedaron como se pidió.");
            }
        }
    }

    /**
     * @throws InvalidFormulario
     */
    private function assertNameIsFree(string $name, int $exceptId = 0): void
    {
        if ($this->repository->isNameTaken($name, $exceptId)) {
            throw InvalidFormulario::fields(['nombre' => 'Ya hay un perfil con ese nombre.']);
        }
    }

    /**
     * @return array<string, string>
     */
    private function row(PerfilForm $form): array
    {
        return ['nom_rol' => $form->name, 'desc_rol' => $form->description, 'est_rol' => $form->active ? '1' : '2'];
    }

    private function record(AuditContext $audit, AuditAction $action, string $function, int $id, AuditDetail $detail): void
    {
        $this->log->record(new AuditEntry($audit, $action, $function, (string) $id, $detail));
    }
}
