<?php

declare(strict_types=1);

namespace Modules\Administracion\Permiso;

use Illuminate\Database\Connection;

/**
 * Los permisos de un perfil y los individuales de sus usuarios. Lo que
 * decide es la opción: el permiso de una sección o de un módulo es el de
 * cualquiera de sus opciones, y se vuelve a calcular en lo que cambió porque
 * las páginas anteriores leen el de la sección.
 *
 * Los de los niveles (modulos_niveles_permisos) no se escriben: el menú
 * siempre los calcula, y un mismo número de nivel se repite entre módulos.
 *
 * Se crea dentro de la transacción que va a escribir, con el perfil bloqueado.
 */
final readonly class PermisosPerfil
{
    private FilasPermiso $options;

    private FilasPermiso $sections;

    private FilasPermiso $modules;

    public function __construct(Connection $db, private PermisoCatalog $catalog, int $roleId)
    {
        $this->options = FilasPermiso::options($db, $roleId);
        $this->sections = FilasPermiso::sections($db, $roleId);
        $this->modules = FilasPermiso::modules($db, $roleId);
    }

    /**
     * Los del perfil: lo que recibe un usuario sin permisos individuales.
     *
     * @return array<int, Permiso> opción => permiso, de todas las opciones activas
     */
    public function ofProfile(): array
    {
        return $this->ofUser(0);
    }

    /**
     * Los que de verdad tiene el usuario.
     *
     * @return array<int, Permiso> opción => permiso, de todas las opciones activas
     */
    public function ofUser(int $userId): array
    {
        $permissions = [];
        foreach (array_keys($this->catalog->options()) as $option) {
            $permissions[$option] = $this->options->effective($userId, $option);
        }

        return $permissions;
    }

    /**
     * Si el usuario tiene permisos propios guardados, sean o no distintos de los del perfil.
     */
    public function isIndividual(int $userId): bool
    {
        return array_any(array_keys($this->catalog->options()), fn (int $option): bool => $this->options->own($userId, $option) !== null);
    }

    /**
     * Las opciones en que el usuario no tiene lo mismo que el perfil.
     *
     * @return array<int, Permiso> opción => el permiso del usuario
     */
    public function differences(int $userId): array
    {
        return self::changed($this->ofProfile(), $this->ofUser($userId));
    }

    /**
     * Los que tendría en este perfil quien viene de otro: los de este y, en
     * las que tenía distintas de su perfil, las suyas.
     *
     * @param  array<int, Permiso>  $own  las differences() en el perfil del que viene
     * @return array<int, Permiso> opción => permiso, de todas las opciones activas
     */
    public function receiving(array $own): array
    {
        return array_replace($this->ofProfile(), $own);
    }

    /**
     * Lo que cambia entre dos juegos de permisos. Lo que no es una opción
     * activa del menú no cuenta.
     *
     * @param  array<int, Permiso>  $before
     * @param  array<int, Permiso>  $after  puede traer solo algunas opciones
     * @return array<int, Permiso> opción => el permiso de después
     */
    public static function changed(array $before, array $after): array
    {
        return array_filter(
            array_intersect_key($after, $before),
            static fn (Permiso $permission, int $option): bool => ! $permission->equals($before[$option]),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * Cambia el perfil y lo que corresponda de cada usuario suyo, según el
     * alcance. Solo se tocan las opciones que cambian: lo demás que un usuario
     * tenga de individual se conserva siempre.
     *
     * @param  array<int, Permiso>  $changes  opción => permiso nuevo
     * @param  list<int>  $userIds  los usuarios del perfil
     */
    public function apply(array $changes, array $userIds, AlcancePermisos $scope): void
    {
        $changes = self::changed($this->ofProfile(), $changes);
        foreach ($userIds as $userId) {
            $receives = $scope->reaches($userId, $this->isIndividual($userId));
            foreach ($changes as $option => $permission) {
                $own = $this->options->own($userId, $option);
                if ($receives && $own !== null) {
                    $this->options->setOwn($userId, $option, $permission);
                } elseif (! $receives && $own === null) {
                    // Lo recibía del perfil: queda como propio para que no le cambie.
                    $this->options->setOwn($userId, $option, $this->options->inherited($option));
                }
            }
        }
        foreach ($changes as $option => $permission) {
            $this->options->setProfile($option, $permission);
        }

        $this->summarize(array_keys($changes), $userIds);
    }

    /**
     * Los permisos de un solo usuario. Lo que quede igual a lo que ya recibe
     * no se escribe: sigue llegándole del perfil.
     *
     * @param  array<int, Permiso>  $changes
     */
    public function applyToUser(int $userId, array $changes): void
    {
        $changes = self::changed($this->ofUser($userId), $changes);
        foreach ($changes as $option => $permission) {
            $this->options->setOwn($userId, $option, $permission);
        }
        $this->summarize(array_keys($changes), [$userId], withProfile: false);
    }

    /**
     * Deja todas las opciones, secciones y módulos con su fila del perfil: un perfil nuevo.
     *
     * @param  array<int, Permiso>  $permissions
     */
    public function initialize(array $permissions): void
    {
        $options = array_keys($this->catalog->options());
        foreach ($options as $option) {
            $this->options->setProfile($option, $permissions[$option] ?? new Permiso());
        }
        $this->summarize($options, []);
    }

    /**
     * @param  list<int>  $options  las que cambiaron
     * @param  list<int>  $userIds
     */
    private function summarize(array $options, array $userIds, bool $withProfile = true): void
    {
        foreach ($this->catalog->sections() as $section => $inSection) {
            if (array_intersect($inSection, $options) === []) {
                continue;
            }
            $of = fn (int $userId): Permiso => Permiso::anyOf(array_map(fn (int $option): Permiso => $this->options->effective($userId, $option), $inSection));
            $sections = [];
            foreach ($userIds as $userId) {
                $sections[$userId] = $of($userId);
            }
            if ($withProfile) {
                $this->sections->setProfile($section, $of(0));
            }
            foreach ($sections as $userId => $permission) {
                if (! $this->sections->effective($userId, $section)->equals($permission)) {
                    $this->sections->setOwn($userId, $section, $permission);
                }
            }
        }
        if (! $withProfile) {
            return;
        }
        foreach ($this->catalog->modules() as $module => $inModule) {
            if (array_intersect($inModule, $options) !== []) {
                $this->modules->setProfile($module, Permiso::anyOf(array_map($this->options->inherited(...), $inModule)));
            }
        }
    }
}
