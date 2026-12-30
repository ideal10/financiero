<?php

declare(strict_types=1);

namespace Modules\Administracion\Perfil;

use App\Identity\User;

/**
 * Qué pasa con los usuarios de un perfil que se elimina o se inactiva, y a
 * quiénes vio en la lista quien lo confirmó.
 */
final readonly class DestinoUsuarios
{
    public const string DELETE = 'eliminar';

    public const string DEACTIVATE = 'inactivar';

    public const string MOVE = 'trasladar';

    /**
     * @param  self::*  $action
     * @param  list<int>  $userIds
     */
    private function __construct(public string $action, private array $userIds, public int $roleId = 0)
    {
    }

    /**
     * @param  list<int>  $userIds
     */
    public static function delete(array $userIds): self
    {
        return new self(self::DELETE, $userIds);
    }

    /**
     * @param  list<int>  $userIds
     */
    public static function deactivate(array $userIds): self
    {
        return new self(self::DEACTIVATE, $userIds);
    }

    /**
     * @param  list<int>  $userIds
     */
    public static function moveTo(int $roleId, array $userIds): self
    {
        return new self(self::MOVE, $userIds, $roleId);
    }

    /**
     * @param  list<int>  $userIds
     * @return self|null null si no se escogió
     */
    public static function fromInput(string $action, int $roleId, array $userIds): ?self
    {
        return match ($action) {
            self::DELETE => self::delete($userIds),
            self::DEACTIVATE => self::deactivate($userIds),
            self::MOVE => self::moveTo($roleId, $userIds),
            default => null,
        };
    }

    /**
     * Si los usuarios son los mismos que se mostraron: a uno que llegó al
     * perfil mientras tanto nadie lo autorizó.
     *
     * @param  list<User>  $users
     */
    public function covers(array $users): bool
    {
        $ids = array_map(static fn (User $user): int => $user->localId, $users);
        $shown = array_unique($this->userIds);

        return array_diff($ids, $shown) === [] && array_diff($shown, $ids) === [];
    }
}
