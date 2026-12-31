<?php

declare(strict_types=1);

namespace App\Stylebook;

use App\Navigation\TopBar;

/**
 * The top bar and the menu of a page, as data: the library draws the same ones
 * around a stylebook screen (Vistas/Templates/stylebook.php) and on a page of
 * the old style (Vistas/Templates/Components/appFrame.php).
 */
final readonly class Frame
{
    /**
     * @param  string  $url  the app root the links point at
     * @param  array{id: int|null, name: string}  $module  the name is the title of the bar; empty leaves only IDEAL 10
     * @param  ModuleMenu|null  $menu  null on a page with only the bar
     * @param  array{name: string, nit: string, acronym: string, logo: string}  $entity
     * @param  array{name: string, role: string, photo: string, since: string|null}|null  $user  null when the session is closed
     * @param  array{tone: string, message: string, title: string, details: string, dismissible: bool, key: string}|null  $notice  what everyone in the entity has to know, beside the help; the key tells one that was closed
     */
    public function __construct(
        private string $url,
        private array $module,
        private ?ModuleMenu $menu,
        private array $entity,
        private ?array $user,
        private ?string $version,
        private ?array $notice = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $help = $this->url.'/principal/ayuda-rapida';

        return [
            'logo' => $this->url.'/assets/img/logo_ideal.jpeg',
            'home' => $this->url.'/principal/inicio',
            'module' => $this->module,
            'menu' => $this->menu?->items(),
            'trail' => $this->menu?->trail() ?? [],
            'entity' => $this->entity(),
            'user' => $this->user === null ? null : [
                'name' => TopBar::personName($this->user['name']),
                'detail' => TopBar::personName($this->user['role']),
                'photo' => $this->user['photo'],
                'note' => $this->user['since'] === null ? '' : 'Sesión iniciada: '.$this->user['since'],
            ],
            'login' => $this->user === null ? ['href' => $this->url.'/auth/login'] : null,
            'links' => [
                'profile' => $this->url.'/administracion/sistema/usuarios/perfil',
                'logout' => $this->url.'/auth/logout',
                'help' => $this->url.'/principal/ayuda',
                'helpData' => $this->module['id'] === null ? $help : $help.'?modulo='.$this->module['id'],
            ],
            'version' => $this->version ?? '',
            'notice' => $this->notice,
        ];
    }

    /**
     * For a <script type="application/json">. The accents go as \u escapes,
     * so it reads the same in the pages that say they are iso-8859-1.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    /**
     * A name too long for the bar gives way to the acronym; the title has it whole.
     *
     * @return array{name: string, detail: string, logo: string, title: string}
     */
    private function entity(): array
    {
        $detail = $this->entity['nit'] === '' ? '' : 'NIT '.$this->entity['nit'];

        return [
            'name' => TopBar::shortEntityName($this->entity['name'], $this->entity['acronym']),
            'detail' => $detail,
            'logo' => $this->entity['logo'],
            'title' => implode(' · ', array_filter([TopBar::entityName($this->entity['name']), $detail], static fn (string $text): bool => $text !== '')),
        ];
    }
}
