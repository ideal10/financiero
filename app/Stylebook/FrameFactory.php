<?php

declare(strict_types=1);

namespace App\Stylebook;

use AMS\MenuModule;
use App\AppVersion;
use App\Home\FavoriteOptionRepository;
use App\Home\OptionSearch;
use App\Home\PinnedOptionCache;
use App\Navigation\OptionBadges;
use App\Navigation\UserMenu;
use App\Storage;
use Illuminate\Database\Connection;

/**
 * Makes the frame of the page that is open from the session of the user, the
 * entity and the address.
 */
final readonly class FrameFactory
{
    /**
     * @param  string  $url  the app root
     */
    public function __construct(private Connection $db, private string $url)
    {
    }

    /**
     * @param  array<string, mixed>  $session  PinnedOptionCache keeps the favourites in it
     * @param  string  $script  SCRIPT_NAME
     * @param  string  $address  the whole address of the page
     * @param  string  $logo  the address of the shield of the entity
     */
    public function make(array &$session, string $script, string $address, string $logo): Frame
    {
        $module = MenuModule::resolve($session['navegacion'] ?? [], $session['opciones_permisos'] ?? [], $session['url_permisos'] ?? [], $session['permisos'] ?? null, $script, $address)['module'] ?? [];
        $page = substr((string) parse_url($address, PHP_URL_PATH), strlen((string) parse_url($this->url, PHP_URL_PATH)));
        $entity = $this->db->table('configbasica')->first(['razonsocial', 'nit']);

        return new Frame(
            url: $this->url,
            module: ['id' => isset($module['id']) ? (int) $module['id'] : null, 'name' => (string) ($module['nombre'] ?? '')],
            menu: new ModuleMenu($module, $this->url, OptionBadges::forModule($module, (string) ($session['cedulausu'] ?? '')), $page),
            entity: ['name' => (string) ($entity->razonsocial ?? ''), 'nit' => (string) ($entity->nit ?? ''), 'logo' => $logo],
            user: [
                'name' => (string) ($session['usuario'] ?? ''),
                'role' => (string) ($session['perfil'] ?? ''),
                'photo' => $this->photo((string) ($session['info']['foto'] ?? '')),
                'since' => UserMenu::sessionStarted($session[UserMenu::SESSION_KEY] ?? null),
            ],
            options: OptionSearch::visible($session['opciones'] ?? [], $session['navegacion'] ?? []),
            pinnedIds: PinnedOptionCache::ids($session, fn (): FavoriteOptionRepository => new FavoriteOptionRepository($this->db)),
            version: AppVersion::label(),
        );
    }

    /**
     * An uploaded photo, or one of those that come with the app; empty without one.
     */
    private function photo(string $file): string
    {
        return $file === '' ? '' : (Storage::uploads()->urlIfExists('assets/img/'.$file) ?? $this->url.'/assets/img/'.$file);
    }
}
