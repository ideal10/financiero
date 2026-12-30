<?php

namespace App\Http\Controllers\Administracion\Sistema;

use App\Audit\AuditContext;
use App\Database;
use App\Identity\Legacy\LegacyUserAccounts;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Perfil\PerfilRepository;
use Modules\Administracion\Permiso\Permiso;
use Throwable;

/**
 * Lo que Usuarios y Perfiles tienen en común. La pantalla define OPTION, la
 * opción de menú de la que toma los permisos, y BASE_URL.
 */
trait PantallaSistema
{
    private const string DEFAULT_PHOTO = 'usuario_defecto.png';

    private function accounts(): LegacyUserAccounts
    {
        return new LegacyUserAccounts(Database::connection());
    }

    private function profiles(): PerfilRepository
    {
        return new PerfilRepository(Database::connection(), $this->accounts());
    }

    /**
     * @return list<array{value: string, label: string, activo: bool}>
     */
    private function profileOptions(): array
    {
        $options = array_map(static fn (array $profile): array => ['value' => (string) $profile['id'], 'label' => $profile['nombre'], 'activo' => $profile['activo']], $this->profiles()->all());
        usort($options, static fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

        return $options;
    }

    /**
     * @return list<int> un campo como "2,7"
     */
    private static function idsOf(string $key): array
    {
        return array_values(array_map(intval(...), array_filter(explode(',', self::input($key)), ctype_digit(...))));
    }

    /**
     * Los permisos que se cambiaron en la pantalla: POST permisos, un JSON
     * {opción: {r, w, u, d}}.
     *
     * @return array<int, Permiso>
     */
    private static function changedPermissions(): array
    {
        $input = json_decode(self::input('permisos'), true);
        $permissions = [];
        foreach (is_array($input) ? $input : [] as $option => $flags) {
            if (is_int($option) && is_array($flags)) {
                $permissions[$option] = Permiso::fromRow($flags);
            }
        }

        return $permissions;
    }

    /**
     * @param  array<int, Permiso>  $permissions
     * @return object {opción: "rwud"}, con las letras de lo que se permite
     */
    private static function permissionLetters(array $permissions): object
    {
        return (object) array_map(static fn (Permiso $permission): string => implode('', array_keys(array_filter($permission->toRow()))), $permissions);
    }

    /**
     * Ejecuta el guardado y, si no se puede, responde por qué.
     */
    private function attempt(callable $write): mixed
    {
        try {
            return $write();
        } catch (InvalidFormulario $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'errores' => (object) array_map(static fn (string $error): array => [$error], $e->errors)]);
        } catch (Throwable $e) {
            error_log(self::OPTION.': '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Ocurrió un error y no se guardó nada. Inténtelo de nuevo.']);
        }
    }

    /**
     * El módulo Administración es el 0. Sin la opción en la sesión no se sigue:
     * la acción no podría quedar en Auditoría.
     */
    private function auditContext(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? null;
        if (! is_array($option) || ! isset($_SESSION['id'])) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        return $this->auditContextOf((int) $option['modulo'], (int) $option['id_opcion']);
    }

    private function auditContextOf(int $moduleId, int $optionId): AuditContext
    {
        return new AuditContext($moduleId, $optionId, (int) $_SESSION['id'], (string) getRealIP(), self::now()->format('Y-m-d H:i:s'));
    }

    /**
     * Lo que muestra la sesión de quien se edita a sí mismo. Al editar a otro no
     * se toca: antes quedaba con los datos y los permisos del editado.
     */
    private function refreshSession(int $id): void
    {
        $user = $id === (int) $_SESSION['id'] ? $this->accounts()->find($id) : null;
        if ($user === null) {
            return;
        }
        $_SESSION['info'] = [
            ...($_SESSION['info'] ?? []),
            'nombre' => $user->displayName, 'estado' => $user->active ? '1' : '2', 'id' => (string) $user->localId, 'id_rol' => (string) $user->roleId,
            'documento' => $user->document, 'usuario' => $user->username, 'correo' => (string) $user->email, 'rol' => (string) $user->roleName,
            'foto' => $user->photo ?? self::DEFAULT_PHOTO,
        ];
        $_SESSION['usuario'] = $user->displayName;
        $_SESSION['perfil'] = (string) $user->roleName;
        $_SESSION['nickusu'] = $user->username;
        $_SESSION['cedulausu'] = $user->document;
        $_SESSION['correousu'] = (string) $user->email;
        $_SESSION['nivel'] = (string) $user->roleId;
    }

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private static function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function toolbar(): Toolbar
    {
        return new Toolbar(URL.self::BASE_URL);
    }

    /**
     * @param  array<string, mixed>  $screen  lo que lee el script de la pantalla
     */
    private function page(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Administracion/Sistema/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => $screen,
        ], true);
    }

    private function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, self::OPTION);
    }

    private function requirePermission(string $permission, bool $json = true): void
    {
        if ($this->can($permission)) {
            return;
        }
        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }
}
