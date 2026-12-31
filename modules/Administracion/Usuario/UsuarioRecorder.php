<?php

declare(strict_types=1);

namespace Modules\Administracion\Usuario;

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
use Modules\Administracion\Perfil\PerfilRepository;
use Modules\Administracion\Permiso\DetallePermisos;
use Modules\Administracion\Permiso\Permiso;
use Modules\Administracion\Permiso\PermisoCatalog;
use Modules\Administracion\Permiso\PermisosPerfil;

/**
 * Crea, edita y elimina los usuarios con sus permisos individuales. Cada
 * guardado va en una transacción con su registro de Auditoría.
 *
 * Diferencias a propósito con la pantalla anterior:
 *   - solo queda como permiso individual lo que se cambia en el usuario; antes
 *     cada guardado le copiaba todos los del perfil y dejaba de seguirlo;
 *   - no se repiten el documento, el correo ni el usuario, tampoco al editar;
 *   - si cambia el documento, la vigencia lo sigue;
 *   - al cambiar de perfil conserva sus permisos individuales.
 */
final readonly class UsuarioRecorder
{
    /** El administrador principal: tiene todos los permisos y solo lo ve y lo edita él mismo. */
    public const int MAIN_ADMIN = 1;

    public const string AUDIT_FUNCTION = 'Usuarios';

    /** El nombre que ya usaban los registros anteriores. */
    public const string AUDIT_PERMISSIONS = 'Permisos por usuario';

    public const string NOT_FOUND = 'El usuario no existe.';

    /** El código (`id_usu`) en el registro de su eliminación: de ahí toma Auditoría el nombre de quien ya no existe. */
    public const string CODE = 'Código';

    private const string KEPT = 'Permisos individuales que conserva';

    private PermisoCatalog $catalog;

    private DetallePermisos $details;

    private ConnectionAuditLog $log;

    private VigenciaUsuario $fiscalYear;

    public function __construct(private Connection $db, private LegacyUserAccounts $accounts, private PerfilRepository $profiles)
    {
        $this->catalog = new PermisoCatalog($db);
        $this->details = new DetallePermisos($this->catalog);
        $this->log = ConnectionAuditLog::forModuleZero($db);
        $this->fiscalYear = new VigenciaUsuario($db);
    }

    /**
     * @param  array<int, Permiso>  $changes  las opciones en que tiene algo distinto de su perfil
     *
     * @throws InvalidFormulario
     */
    public function create(UsuarioForm $form, array $changes, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($form, $changes, $audit): int {
            $profile = $this->lockProfile($form);
            $this->assertIsFree($form);
            $id = $this->accounts->create($form->name, $form->username, $form->document, $form->email, $form->roleId, $form->active, $form->photo ?? '', $form->passwordHash ?? '');
            $this->fiscalYear->start($form->document, $form->username, substr($audit->recordedAt, 0, 10));
            $header = ['Nombre' => $form->name, 'Usuario' => $form->username, 'Documento' => $form->document, 'Correo' => $form->email, 'Perfil' => $profile, 'Estado' => self::status($form->active)];
            $this->record($audit, AuditAction::Create, self::AUDIT_FUNCTION, $form->document, new AuditDetail($header));
            $this->changePermissions($id, $form, $profile, $changes, $audit);

            return $id;
        });
    }

    /**
     * @param  array<int, Permiso>  $changes  las opciones que se cambiaron en la pantalla, sobre los permisos que recibe con el perfil escogido
     *
     * @throws InvalidFormulario
     */
    public function update(int $id, UsuarioForm $form, array $changes, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($id, $form, $changes, $audit): void {
            $user = $this->accounts->find($id) ?? throw new InvalidFormulario(self::NOT_FOUND);
            if ($id === $audit->userId && ! $form->active) {
                throw InvalidFormulario::fields(['estado' => 'No puede inactivar su propio usuario.']);
            }
            $profile = $this->lockProfile($form, $user);
            $form = $form->keepingCaseOf($user);
            $context = $form->roleId === $user->roleId ? [] : [self::KEPT => (string) $this->carryPermissions($user, $form->roleId)];
            $this->write($user, $form, $profile, $audit, $context);
            $this->changePermissions($id, $form, $profile, $changes, $audit);
        });
    }

    /**
     * Lo que cada uno puede cambiar en Mi perfil: ni el documento, ni el
     * perfil, ni el estado.
     *
     * @throws InvalidFormulario
     */
    public function updateOwn(int $id, UsuarioForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($id, $form, $audit): void {
            $user = $this->accounts->find($id) ?? throw new InvalidFormulario(self::NOT_FOUND);
            $own = new UsuarioForm($form->name, $form->username, $user->document, $form->email, $user->roleId, $user->active, $form->passwordHash, $form->photo);
            $this->write($user, $own->keepingCaseOf($user), (string) $user->roleName, $audit);
        });
    }

    /**
     * Se conserva lo que hizo en Auditoría, a su nombre (UsuariosEliminados). Las firmas que tenga asignadas en
     * Firmas pdf se quitan allá: aquí no se tocan.
     *
     * @param  string  $origin  por qué, si no se eliminó desde su pantalla
     *
     * @throws InvalidFormulario
     */
    public function delete(int $id, AuditContext $audit, string $origin = ''): void
    {
        $this->db->transaction(function () use ($id, $audit, $origin): void {
            $user = $this->accounts->find($id) ?? throw new InvalidFormulario(self::NOT_FOUND);
            if ($id === self::MAIN_ADMIN) {
                throw new InvalidFormulario('El administrador principal no se puede eliminar.');
            }
            if ($id === $audit->userId) {
                throw new InvalidFormulario('No puede eliminar su propio usuario.');
            }
            $permissions = (new PermisosPerfil($this->db, $this->catalog, $user->roleId))->differences($id);
            $this->accounts->delete($id);
            $this->record($audit, AuditAction::Delete, self::AUDIT_FUNCTION, $user->document, $this->details->listing([self::CODE => (string) $id, ...self::header($user, (string) $user->roleName), ...($origin === '' ? [] : ['Origen' => $origin])], $permissions));
        });
    }

    /**
     * Lo pasa a otro perfil: recibe los permisos de ese y conserva los que
     * tenía distintos de los del anterior. Va dentro de la transacción de
     * quien cambia el perfil, que ya comprobó que el nuevo está activo.
     */
    public function move(User $user, int $roleId, string $profile, string $origin, AuditContext $audit): void
    {
        $kept = $this->carryPermissions($user, $roleId);
        $this->accounts->assign($user->localId, $roleId, $user->active);
        $this->recordStatus($user, ['Perfil' => $profile], ['Origen' => $origin, self::KEPT => (string) $kept], $audit);
    }

    /**
     * Le deja en el otro perfil lo que recibe de ese y lo que tenía distinto
     * del suyo, y vuelve a leerlo.
     *
     * @return int cuántas opciones conserva
     */
    private function carryPermissions(User $user, int $roleId): int
    {
        $own = (new PermisosPerfil($this->db, $this->catalog, $user->roleId))->differences($user->localId);
        $permissions = new PermisosPerfil($this->db, $this->catalog, $roleId);
        $expected = $permissions->receiving($own);
        $permissions->applyToUser($user->localId, $expected);
        if (PermisosPerfil::changed((new PermisosPerfil($this->db, $this->catalog, $roleId))->ofUser($user->localId), $expected) !== []) {
            throw new LogicException("Usuario {$user->localId}: sus permisos no quedaron como se pidió al pasarlo al perfil {$roleId}.");
        }

        return count($own);
    }

    /**
     * Lo deja inactivo, dentro de la transacción de quien cambia su perfil.
     *
     * @throws InvalidFormulario
     */
    public function deactivate(User $user, string $origin, AuditContext $audit): void
    {
        if ($user->localId === $audit->userId) {
            throw new InvalidFormulario('No puede inactivar su propio usuario.');
        }
        $this->accounts->assign($user->localId, $user->roleId, false);
        $this->recordStatus($user, ['Estado' => self::status(false)], ['Origen' => $origin], $audit);
    }

    /**
     * @param  array<string, string>  $changes
     * @param  array<string, string>  $context
     */
    private function recordStatus(User $user, array $changes, array $context, AuditContext $audit): void
    {
        $before = self::header($user, (string) $user->roleName);
        $this->record($audit, AuditAction::Edit, self::AUDIT_FUNCTION, $user->document, AuditDetail::changes(['Usuario editado' => $user->displayName, ...$context], $before, [...$before, ...$changes]));
    }

    /**
     * @param  array<string, string>  $context  lo que se anota además de los cambios
     */
    private function write(User $user, UsuarioForm $form, string $profile, AuditContext $audit, array $context = []): void
    {
        $this->assertIsFree($form, $user->localId);
        $this->accounts->update($user->localId, $form->name, $form->username, $form->document, $form->email, $form->roleId, $form->active, $form->photo, $form->passwordHash);
        if ($form->document !== $user->document || $form->username !== $user->username) {
            $this->fiscalYear->follow($user->document, $form->document, $form->username);
        }

        $before = self::header($user, (string) $user->roleName);
        $after = ['Nombre' => $form->name, 'Usuario' => $form->username, 'Documento' => $form->document, 'Correo' => $form->email, 'Perfil' => $profile, 'Estado' => self::status($form->active)];
        if ($form->passwordHash !== null) {
            [$before['Contraseña'], $after['Contraseña']] = ['La anterior', 'Cambiada'];
        }
        if ($form->photo !== null) {
            [$before['Foto'], $after['Foto']] = [$user->photo ?? '', $form->photo];
        }
        if ($before !== $after) {
            $this->record($audit, AuditAction::Edit, self::AUDIT_FUNCTION, $form->document, AuditDetail::changes(['Usuario editado' => $form->name, ...$context], $before, $after));
        }
    }

    /**
     * @param  array<int, Permiso>  $changes
     */
    private function changePermissions(int $id, UsuarioForm $form, string $profile, array $changes, AuditContext $audit): void
    {
        $permissions = new PermisosPerfil($this->db, $this->catalog, $form->roleId);
        $before = $permissions->ofUser($id);
        $changes = PermisosPerfil::changed($before, $changes);
        if ($changes === []) {
            return;
        }
        $permissions->applyToUser($id, $changes);
        $this->record($audit, AuditAction::Edit, self::AUDIT_PERMISSIONS, $form->document, $this->details->changes([
            'Usuario' => $form->name,
            'Perfil' => $profile,
            'Origen' => 'Permisos individuales del usuario',
        ], $before, $changes));
    }

    /**
     * Uno inactivo no se le puede dar a nadie, ni se activa a quien lo tiene.
     * Quien ya estaba activo con él se puede seguir modificando.
     *
     * @return string el nombre del perfil
     *
     * @throws InvalidFormulario
     */
    private function lockProfile(UsuarioForm $form, ?User $user = null): string
    {
        $profile = $this->profiles->find($form->roleId, lock: true) ?? throw InvalidFormulario::fields(['perfil' => 'El perfil no existe.']);
        if (! $profile->active && ($user?->roleId !== $form->roleId || ($form->active && ! $user->active))) {
            throw InvalidFormulario::fields(['perfil' => 'El perfil está inactivo: escoja uno activo.']);
        }

        return $profile->name;
    }

    /**
     * @throws InvalidFormulario
     */
    private function assertIsFree(UsuarioForm $form, int $exceptId = 0): void
    {
        $errors = array_filter([
            'usuario' => $this->accounts->isTaken('username', $form->username, $exceptId) ? 'Ya hay otro usuario con ese nombre de usuario.' : '',
            'documento' => $this->accounts->isTaken('document', $form->document, $exceptId) ? 'Ya hay otro usuario con ese documento.' : '',
            'correo' => $this->accounts->isTaken('email', $form->email, $exceptId) ? 'Ya hay otro usuario con ese correo.' : '',
        ]);
        if ($errors !== []) {
            throw InvalidFormulario::fields($errors);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function header(User $user, string $profile): array
    {
        return ['Nombre' => $user->displayName, 'Usuario' => $user->username, 'Documento' => $user->document, 'Correo' => (string) $user->email, 'Perfil' => $profile, 'Estado' => self::status($user->active)];
    }

    private static function status(bool $active): string
    {
        return $active ? 'Activo' : 'Inactivo';
    }

    private function record(AuditContext $audit, AuditAction $action, string $function, string $document, AuditDetail $detail): void
    {
        $this->log->record(new AuditEntry($audit, $action, $function, $document, $detail));
    }
}
