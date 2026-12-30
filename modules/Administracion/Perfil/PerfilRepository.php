<?php

declare(strict_types=1);

namespace Modules\Administracion\Perfil;

use App\Identity\Legacy\LegacyUserAccounts;
use App\Identity\User;
use Illuminate\Database\Connection;
use Modules\Administracion\Permiso\PermisoCatalog;
use Modules\Administracion\Permiso\PermisosPerfil;
use Modules\Administracion\Usuario\UsuarioRecorder;

/**
 * Los perfiles (`roles`) con sus usuarios.
 */
final readonly class PerfilRepository
{
    public function __construct(private Connection $db, private LegacyUserAccounts $accounts)
    {
    }

    /**
     * @return list<array{id: int, nombre: string, descripcion: string, activo: bool, usuarios: int}> el más reciente primero
     */
    public function all(): array
    {
        $users = $this->accounts->countByRole();

        return $this->db->table('roles')->orderByDesc('id_rol')->get()->map(static fn (object $row): array => [
            'id' => (int) $row->id_rol,
            'nombre' => (string) $row->nom_rol,
            'descripcion' => (string) $row->desc_rol,
            'activo' => (string) $row->est_rol === '1',
            'usuarios' => $users[(int) $row->id_rol] ?? 0,
        ])->all();
    }

    /**
     * @param  bool  $lock  dentro de la transacción que va a cambiar el perfil o a sus usuarios
     */
    public function find(int $id, bool $lock = false): ?PerfilForm
    {
        $row = $this->db->table('roles')->where('id_rol', $id)->when($lock, static fn ($query) => $query->lockForUpdate())->first();

        return $row === null ? null : new PerfilForm((string) $row->nom_rol, (string) $row->desc_rol, (string) $row->est_rol === '1');
    }

    public function isNameTaken(string $name, int $exceptId = 0): bool
    {
        return $this->db->table('roles')->where('nom_rol', $name)->where('id_rol', '<>', $exceptId)->exists();
    }

    /**
     * El anterior y el siguiente, para las flechas; null si no hay.
     *
     * @return array{anterior: int|null, siguiente: int|null}
     */
    public function neighbors(int $id): array
    {
        $previous = $this->db->table('roles')->where('id_rol', '<', $id)->max('id_rol');
        $next = $this->db->table('roles')->where('id_rol', '>', $id)->min('id_rol');

        return ['anterior' => $previous === null ? null : (int) $previous, 'siguiente' => $next === null ? null : (int) $next];
    }

    public function isOfMainAdmin(int $id): bool
    {
        return $this->accounts->find(UsuarioRecorder::MAIN_ADMIN)?->roleId === $id;
    }

    /**
     * A quiénes les pueden cambiar los permisos con los del perfil. El
     * administrador principal no va: siempre puede todo.
     *
     * @return list<array{id: int, nombre: string, usuario: string, activo: bool, individual: bool, diferencias: int}>
     */
    public function affectedUsers(int $id): array
    {
        $permissions = new PermisosPerfil($this->db, new PermisoCatalog($this->db), $id);

        return array_map(static fn (User $user): array => [
            'id' => $user->localId,
            'nombre' => $user->displayName,
            'usuario' => $user->username,
            'activo' => $user->active,
            'individual' => $permissions->isIndividual($user->localId),
            'diferencias' => count($permissions->differences($user->localId)),
        ], array_values(array_filter($this->accounts->ofRole($id), static fn (User $user): bool => $user->localId !== UsuarioRecorder::MAIN_ADMIN)));
    }
}
