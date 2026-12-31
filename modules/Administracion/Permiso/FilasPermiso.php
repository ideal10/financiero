<?php

declare(strict_types=1);

namespace Modules\Administracion\Permiso;

use Illuminate\Database\Connection;

/**
 * Las filas de una tabla de permisos (de opciones, de secciones o de módulos)
 * en un perfil: las del perfil llevan usuario_id 0 y las individuales, el del
 * usuario.
 *
 * El menú (App\Navigation\PermissionMenu) le da a cada uno su fila y, si no
 * tiene, **la primera que haya en el perfil, sea de quien sea**. Por eso aquí
 * la primera fila siempre queda siendo la del perfil: de otro modo un permiso
 * individual lo heredarían los demás. Las filas se cambian en su sitio; nunca
 * se borran para volverlas a crear.
 */
final class FilasPermiso
{
    /** @var array<int, array<int, array{key: int, permission: Permiso}>> elemento => usuario => su fila */
    private array $rows = [];

    /** @var array<int, int> elemento => de qué usuario es la primera fila */
    private array $first = [];

    /**
     * @param  array<string, string>  $defaults  las columnas obligatorias que nadie usa
     */
    private function __construct(
        private readonly Connection $db,
        private readonly string $table,
        private readonly string $key,
        private readonly string $roleColumn,
        private readonly string $itemColumn,
        private readonly array $defaults,
        private readonly int $roleId,
    ) {
        foreach ($db->table($table)->where($roleColumn, $roleId)->orderBy($key)->get([$key, $itemColumn, 'usuario_id', 'r', 'w', 'u', 'd']) as $row) {
            $item = (int) $row->{$itemColumn};
            $this->first[$item] ??= (int) $row->usuario_id;
            $this->rows[$item][(int) $row->usuario_id] ??= ['key' => (int) $row->{$key}, 'permission' => Permiso::fromRow($row)];
        }
    }

    public static function options(Connection $db, int $roleId): self
    {
        return new self($db, 'rol_priv', 'id_rolpriv', 'id_rol', 'id_opcion', ['est_rolpriv' => ''], $roleId);
    }

    public static function sections(Connection $db, int $roleId): self
    {
        return new self($db, 'modulos_secciones_permisos', 'id', 'rol_id', 'seccion_id', [], $roleId);
    }

    public static function modules(Connection $db, int $roleId): self
    {
        return new self($db, 'modulo_rol', 'id', 'id_rol', 'id_modulo', ['estado' => ''], $roleId);
    }

    /**
     * Lo que recibe quien no tiene fila propia.
     */
    public function inherited(int $item): Permiso
    {
        return isset($this->first[$item]) ? $this->rows[$item][$this->first[$item]]['permission'] : new Permiso();
    }

    /**
     * La fila propia del usuario, o null si sigue al perfil.
     */
    public function own(int $userId, int $item): ?Permiso
    {
        return $userId === 0 ? null : ($this->rows[$item][$userId]['permission'] ?? null);
    }

    public function effective(int $userId, int $item): Permiso
    {
        return $this->own($userId, $item) ?? $this->inherited($item);
    }

    public function setProfile(int $item, Permiso $permission): void
    {
        $this->giveFirstRowToProfile($item);
        $this->update($item, 0, $permission);
    }

    public function setOwn(int $userId, int $item, Permiso $permission): void
    {
        $this->giveFirstRowToProfile($item);
        if (isset($this->rows[$item][$userId])) {
            $this->update($item, $userId, $permission);
        } else {
            $this->insert($item, $userId, $permission);
        }
    }

    /**
     * Deja la primera fila siendo la del perfil sin cambiarle los permisos a
     * nadie: conserva el valor que los demás ya recibían de ella, y el usuario
     * al que pertenecía queda con una propia igual.
     */
    private function giveFirstRowToProfile(int $item): void
    {
        $owner = $this->first[$item] ?? null;
        if ($owner === 0) {
            return;
        }
        if ($owner === null) {
            $this->insert($item, 0, new Permiso());

            return;
        }

        $first = $this->rows[$item][$owner];
        $ofProfile = $this->rows[$item][0] ?? null;
        $this->db->table($this->table)->where($this->key, $first['key'])->update(['usuario_id' => 0]);
        $this->rows[$item][0] = $first;
        $this->first[$item] = 0;
        if ($ofProfile === null) {
            $this->insert($item, $owner, $first['permission']);

            return;
        }
        // La que estaba después no la recibía nadie: pasa a ser la del usuario.
        $this->db->table($this->table)->where($this->key, $ofProfile['key'])->update(['usuario_id' => $owner, ...$first['permission']->toRow()]);
        $this->rows[$item][$owner] = ['key' => $ofProfile['key'], 'permission' => $first['permission']];
    }

    private function update(int $item, int $userId, Permiso $permission): void
    {
        $row = $this->rows[$item][$userId];
        if ($row['permission']->equals($permission)) {
            return;
        }
        $this->db->table($this->table)->where($this->key, $row['key'])->update($permission->toRow());
        $this->rows[$item][$userId]['permission'] = $permission;
    }

    private function insert(int $item, int $userId, Permiso $permission): void
    {
        $key = (int) $this->db->table($this->table)->insertGetId([
            $this->roleColumn => $this->roleId, $this->itemColumn => $item, 'usuario_id' => $userId, ...$this->defaults, ...$permission->toRow(),
        ], $this->key);
        $this->rows[$item][$userId] = ['key' => $key, 'permission' => $permission];
        $this->first[$item] ??= $userId;
    }
}
