<?php

declare(strict_types=1);

namespace App\Stylebook;

use AMS\MenuModule;
use App\AppVersion;
use App\Database;
use App\Navigation\OptionBadges;
use App\Navigation\UserMenu;
use App\Storage;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contratacion\ContratoIdeal10\VigenciaContratoIdeal10;
use Modules\Contratacion\Seguimiento\ContratosQuery;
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
     * @param  (Closure(): (array{tone: string, message: string, title: string, details: string, dismissible: bool}|null))|null  $notice  the notice of the contract with Ideal 10; null reads it from the database of the entity
     */
    public function __construct(private Closure $entity, private string $url, private ?Closure $notice = null)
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

        $entity = $this->entity();
        $isOpen = self::isOpen($session);

        return new Frame(
            url: $this->url,
            module: ['id' => isset($module['id']) ? (int) $module['id'] : null, 'name' => $title ?? (string) ($module['nombre'] ?? '')],
            menu: $hasMenu ? new ModuleMenu($module, $this->url, OptionBadges::forModule($module, (string) ($session['cedulausu'] ?? '')), $page, $declared) : null,
            entity: [...$entity, 'logo' => $logo],
            user: ! $isOpen ? null : [
                'name' => (string) ($session['usuario'] ?? ''),
                'role' => (string) ($session['perfil'] ?? ''),
                'photo' => $this->photo((string) ($session['info']['foto'] ?? '')),
                'since' => UserMenu::sessionStarted($session[UserMenu::SESSION_KEY] ?? null),
            ],
            version: AppVersion::label(),
            notice: $isOpen && ! VigenciaContratoIdeal10::esIdeal10($entity['nit']) ? $this->notice($session) : null,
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
     * None when it cannot be read: a failure must not say there is no contract.
     * The key has the start of the session and the message, which says the days
     * left: one that was closed comes back at the next login or the next day.
     *
     * @param  array<string, mixed>  $session
     * @return array{tone: string, message: string, title: string, details: string, dismissible: bool, key: string}|null
     */
    private function notice(array $session): ?array
    {
        try {
            $notice = ($this->notice ?? self::contractNotice(...))();
        } catch (Throwable $e) {
            error_log("Notice of the contract with Ideal 10 unavailable: {$e->getMessage()}");

            return null;
        }

        if ($notice === null) {
            return null;
        }
        $closed = implode('|', [(string) ($session['cedulausu'] ?? ''), (string) ($session[UserMenu::SESSION_KEY] ?? ''), $notice['message']]);

        return [...$notice, 'key' => substr(hash('sha256', $closed), 0, 16)];
    }

    /**
     * @return array{tone: string, message: string, title: string, details: string, dismissible: bool}|null
     */
    private static function contractNotice(): ?array
    {
        $today = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');

        return (new VigenciaContratoIdeal10((new ContratosQuery(Database::connection()))->delTercero(VigenciaContratoIdeal10::NIT, $today), $today))->aviso();
    }

    /**
     * An uploaded photo, or one of those that come with the app; empty without one.
     */
    private function photo(string $file): string
    {
        return $file === '' ? '' : (Storage::uploads()->urlIfExists('assets/img/'.$file) ?? $this->url.'/assets/img/'.$file);
    }
}
