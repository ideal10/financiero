<?php

declare(strict_types=1);

namespace App\Stylebook;

use App\Navigation\TopBar;

/**
 * What the frame of a stylebook screen shows around it: the top bar, the
 * menu and the shortcuts of the toolbar. Vistas/Templates/stylebook.php reads
 * it from the session and the database and assets/js/stylebook/frame.js draws it.
 */
final readonly class Frame
{
    /**
     * @param  string  $url  the app root the links point at
     * @param  array{id: int|null, name: string}  $module
     * @param  array{name: string, nit: string, logo: string}  $entity
     * @param  array{name: string, role: string, photo: string, since: string|null}  $user
     * @param  list<array{id: int, name: string, url: string, module: string}>  $options  the ones the user may open
     * @param  list<int>  $pinnedIds
     */
    public function __construct(
        private string $url,
        private array $module,
        private ModuleMenu $menu,
        private array $entity,
        private array $user,
        private array $options,
        private array $pinnedIds,
        private ?string $version,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'logo' => $this->url.'/assets/img/logo_ideal.jpeg',
            'home' => $this->url.'/principal/inicio',
            'module' => $this->module,
            'trail' => $this->menu->trail(),
            'menu' => $this->menu->items(),
            'entity' => ['name' => TopBar::entityName($this->entity['name']), 'detail' => 'NIT '.$this->entity['nit'], 'logo' => $this->entity['logo']],
            'user' => [
                'name' => TopBar::personName($this->user['name']),
                'detail' => TopBar::personName($this->user['role']),
                'photo' => $this->user['photo'],
                'note' => $this->user['since'] === null ? '' : 'Sesión iniciada: '.$this->user['since'],
            ],
            'options' => array_map(
                fn (array $option): array => [
                    'id' => $option['id'], 'label' => $option['name'], 'module' => $option['module'], 'href' => $option['url'],
                    'favorite' => in_array($option['id'], $this->pinnedIds, true),
                ],
                $this->options,
            ),
            'version' => $this->version ?? '',
        ];
    }
}
