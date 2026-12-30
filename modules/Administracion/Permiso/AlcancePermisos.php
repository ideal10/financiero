<?php

declare(strict_types=1);

namespace Modules\Administracion\Permiso;

/**
 * A quién se le aplican los cambios de permisos de un perfil.
 */
final readonly class AlcancePermisos
{
    public const string PROFILE = 'perfil';

    public const string ALL = 'todos';

    public const string SELECTED = 'seleccionados';

    /**
     * @param  list<int>  $userIds  los escogidos, solo para SELECTED
     */
    private function __construct(private string $kind, private array $userIds = [])
    {
    }

    /** El perfil y quienes lo siguen; los que tienen permisos individuales conservan los suyos. */
    public static function profileOnly(): self
    {
        return new self(self::PROFILE);
    }

    /** Todos los usuarios del perfil, también en sus permisos individuales. */
    public static function allUsers(): self
    {
        return new self(self::ALL);
    }

    /**
     * Solo los escogidos; los demás conservan exactamente lo que tienen.
     *
     * @param  list<int>  $userIds
     */
    public static function selected(array $userIds): self
    {
        return new self(self::SELECTED, $userIds);
    }

    /**
     * @param  list<int>  $userIds
     * @return self|null null si no se escogió
     */
    public static function fromInput(string $kind, array $userIds): ?self
    {
        return match ($kind) {
            self::PROFILE => self::profileOnly(),
            self::ALL => self::allUsers(),
            self::SELECTED => self::selected($userIds),
            default => null,
        };
    }

    public function reaches(int $userId, bool $isIndividual): bool
    {
        return match ($this->kind) {
            self::PROFILE => ! $isIndividual,
            self::ALL => true,
            default => in_array($userId, $this->userIds, true),
        };
    }

    public function label(): string
    {
        return match ($this->kind) {
            self::PROFILE => 'Solo al perfil',
            self::ALL => 'A todos los usuarios del perfil',
            default => 'A los usuarios seleccionados',
        };
    }
}
