<?php

declare(strict_types=1);

namespace App\Stylebook;

use AMS\MenuModule;
use App\AppVersion;
use App\Navigation\OptionBadges;
use App\Navigation\UserMenu;
use App\Storage;
use Closure;
use Throwable;

/**
 * Makes the frame of the page that is open from the session of the user, the
 * entity and the address.
 */
final readonly class FrameFactory
{
    public const string ENTITY_QUERY = 'SELECT razonsocial, nit, sigla FROM configbasica LIMIT 1';

    /**
     * @param  Closure(): (array{razonsocial?: string|null, nit?: string|null, sigla?: string|null}|false|null)  $entity  the first row of configbasica (ENTITY_QUERY), read with the connection each kind of page already has; one that fails leaves the page with its menu
     * @param  string  $url  the app root
     */
    public function __construct(private Closure $entity, private string $url)
    {
    }

    /**
     * @param  array<string, mixed>  $session
     * @param  string  $script  SCRIPT_NAME
     * @param  string  $address  the whole address of the page
     * @param  string  $logo  the address of the shield of the entity
     * @param  string  $moduleCode  the module a legacy page says it is of, such as "teso"
     * @param  string  $declared  route of the option of the menu a page hangs from, for when its address does not tell
     * @param  bool  $hasMenu  false for a page with only the bar
     * @param  string|null  $title  shown in the bar instead of the name of the module
     */
    public function make(
        array $session,
        string $script,
        string $address,
        string $logo,
        string $moduleCode = '',
        string $declared = '',
        bool $hasMenu = true,
        ?string $title = null,
    ): Frame {
        $module = MenuModule::resolve($session['navegacion'] ?? [], $session['opciones_permisos'] ?? [], $session['url_permisos'] ?? [], $session['permisos'] ?? null, $script, $address, $moduleCode)['module'] ?? [];
        $page = substr((string) parse_url($address, PHP_URL_PATH), strlen((string) parse_url($this->url, PHP_URL_PATH)));

        return new Frame(
            url: $this->url,
            module: ['id' => isset($module['id']) ? (int) $module['id'] : null, 'name' => $title ?? (string) ($module['nombre'] ?? '')],
            menu: $hasMenu ? new ModuleMenu($module, $this->url, OptionBadges::forModule($module, (string) ($session['cedulausu'] ?? '')), $page, $declared) : null,
            entity: [...$this->entity(), 'logo' => $logo],
            user: ! self::isOpen($session) ? null : [
                'name' => (string) ($session['usuario'] ?? ''),
                'role' => (string) ($session['perfil'] ?? ''),
                'photo' => $this->photo((string) ($session['info']['foto'] ?? '')),
                'since' => UserMenu::sessionStarted($session[UserMenu::SESSION_KEY] ?? null),
            ],
            version: AppVersion::label(),
        );
    }

    /**
     * Whether someone is logged in. A closed session is not empty: comun.inc
     * leaves the code of the domain in it, and most legacy pages still open.
     *
     * @param  array<string, mixed>  $session
     */
    public static function isOpen(array $session): bool
    {
        return ! empty($session['login']) || ! empty($session['usuario']);
    }

    /**
     * Empty when it cannot be read: the page is still of use without its name.
     *
     * @return array{name: string, nit: string, acronym: string}
     */
    private function entity(): array
    {
        try {
            $entity = ($this->entity)() ?: [];
        } catch (Throwable $e) {
            error_log("Entity of the top bar unavailable: {$e->getMessage()}");
            $entity = [];
        }

        return ['name' => (string) ($entity['razonsocial'] ?? ''), 'nit' => (string) ($entity['nit'] ?? ''), 'acronym' => (string) ($entity['sigla'] ?? '')];
    }

    /**
     * An uploaded photo, or one of those that come with the app; empty without one.
     */
    private function photo(string $file): string
    {
        return $file === '' ? '' : (Storage::uploads()->urlIfExists('assets/img/'.$file) ?? $this->url.'/assets/img/'.$file);
    }
}
