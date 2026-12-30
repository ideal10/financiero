<?php

declare(strict_types=1);

namespace Modules\Administracion\Permiso;

/**
 * Qué se puede hacer en una opción del menú: Leer, Crear, Actualizar y
 * Eliminar, las columnas r, w, u y d de las tablas de permisos.
 */
final readonly class Permiso
{
    /** @var array<string, string> columna => nombre en pantalla */
    public const array ACTIONS = ['r' => 'Leer', 'w' => 'Crear', 'u' => 'Actualizar', 'd' => 'Eliminar'];

    public function __construct(
        public bool $read = false,
        public bool $create = false,
        public bool $update = false,
        public bool $delete = false,
    ) {
    }

    /**
     * @param  object|array<string, mixed>  $row  con r, w, u y d
     */
    public static function fromRow(object|array $row): self
    {
        $row = (array) $row;
        $flag = static fn (string $column): bool => filter_var($row[$column] ?? false, FILTER_VALIDATE_BOOL);

        return new self($flag('r'), $flag('w'), $flag('u'), $flag('d'));
    }

    /**
     * Lo que permite cualquiera de ellos: el permiso de una sección o de un módulo.
     *
     * @param  iterable<self>  $permissions
     */
    public static function anyOf(iterable $permissions): self
    {
        $flags = ['r' => false, 'w' => false, 'u' => false, 'd' => false];
        foreach ($permissions as $permission) {
            foreach ($permission->toRow() as $column => $value) {
                $flags[$column] = $flags[$column] || $value === 1;
            }
        }

        return self::fromRow($flags);
    }

    public function equals(self $other): bool
    {
        return $this->toRow() === $other->toRow();
    }

    public function isEmpty(): bool
    {
        return $this->equals(new self());
    }

    /**
     * @return array{r: int, w: int, u: int, d: int}
     */
    public function toRow(): array
    {
        return ['r' => (int) $this->read, 'w' => (int) $this->create, 'u' => (int) $this->update, 'd' => (int) $this->delete];
    }

    /**
     * En palabras, para Auditoría: "Leer, Crear", "Todos" o "Ninguno".
     */
    public function label(): string
    {
        $allowed = array_intersect_key(self::ACTIONS, array_filter($this->toRow()));

        return match (count($allowed)) {
            0 => 'Ninguno',
            count(self::ACTIONS) => 'Todos',
            default => implode(', ', $allowed),
        };
    }
}
