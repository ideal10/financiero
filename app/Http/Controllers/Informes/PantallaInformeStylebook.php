<?php

declare(strict_types=1);

namespace App\Http\Controllers\Informes;

use App\Stylebook\Toolbar;

/**
 * PantallaInforme for the screens on the stylebook (docs/stylebook.md), which
 * have no view. The area's trait brings SCRIPTS, the folder of its scripts
 * under assets/js/, ending in "/".
 */
trait PantallaInformeStylebook
{
    use PantallaInforme;

    private const string MODULE_URL = URL.'/principal/modulo/informes';

    /**
     * @param  string  $script  under SCRIPTS
     * @param  array<string, mixed>  $screen  what only this screen needs
     */
    private function screen(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => self::SCRIPTS.$script,
            'acciones' => $toolbar->toArray(),
            'menu_option' => self::option(),
            'pantalla' => ['titulo' => $title] + $screen,
        ], true);
    }

    /** Its links start with a slash; an empty one goes to the index of the screens. */
    private function toolbar(): Toolbar
    {
        return new Toolbar(URL.self::BASE_URL);
    }

    /**
     * An amount as the legacy screens printed it: rounded to cents by PHP,
     * which the browser's formatter does not do the same way, and without "-0".
     */
    private static function cents(mixed $value): mixed
    {
        return is_float($value) ? round($value, 2) + 0.0 : $value;
    }

    /**
     * Buscar of a list under $path.
     *
     * @param  array<string, mixed>  $screen
     * @param  string  $back  the page it goes back to, under the index
     * @param  list<string>  $exports  see exports()
     */
    private function searchScreen(string $path, string $plural, string $folder, array $screen = [], string $back = '', array $exports = []): void
    {
        $toolbar = $this->toolbar()
            ->link('new', "/{$path}/crear", $this->can('w'))
            ->windows(self::MODULE_URL);

        $this->screen('Buscar '.$plural, $folder.'/buscar.js', self::exports($toolbar, $exports)->link('back', $back), self::listState() + $screen);
    }

    /**
     * Crear of a list under $path.
     *
     * @param  array<string, mixed>  $screen
     * @param  list<string>  $exports  see exports()
     */
    private function createScreen(string $path, string $singular, string $folder, array $screen = [], array $exports = []): void
    {
        $toolbar = $this->toolbar()
            ->link('new', "/{$path}/crear")
            ->action('save')
            ->link('search', "/{$path}/buscar", $this->can('r'))
            ->windows(self::MODULE_URL);

        $this->screen('Crear '.$singular, $folder.'/crear.js', self::exports($toolbar, $exports)->link('back', "/{$path}/buscar"), $screen);
    }

    /**
     * Ver of a record under $path; who may update edits it in place.
     *
     * @param  int|string  $id  a number whenever it is one: the card has arrows only for those
     * @param  bool  $hasStatus  whether it can be turned on and off
     * @param  array<string, mixed>  $screen
     * @param  list<string>  $exports  see exports()
     * @param  bool  $isErasable  whether it can be deleted, by who may
     */
    private function recordScreen(string $path, string $singular, string $folder, int|string $id, bool $hasStatus, array $screen = [], array $exports = [], bool $isErasable = false): void
    {
        $canEdit = $this->can('u');
        $toolbar = $this->toolbar()
            ->link('new', "/{$path}/crear", $this->can('w'))
            ->action('save', $canEdit)
            ->custom('inactivar', 'Inactivar', 'power', $canEdit && $hasStatus)
            ->custom('reactivar', 'Reactivar', 'power', $canEdit && $hasStatus)
            ->action('delete', $isErasable && $this->can('d'))
            ->link('search', "/{$path}/buscar")
            ->windows(self::MODULE_URL);

        $this->screen(($canEdit ? 'Editar ' : 'Ver ').$singular, $folder.'/ver.js', self::exports($toolbar, $exports)->link('back', "/{$path}/buscar?idcta=".rawurlencode((string) $id)), ['id' => $id] + $screen);
    }

    /**
     * The files of a page: one alone is a button and several share a menu.
     *
     * @param  list<string|array{key: string, label: string, icon: string}>  $exports  as Toolbar::menu() takes them
     */
    private static function exports(Toolbar $toolbar, array $exports): Toolbar
    {
        return count($exports) === 1 && is_string($exports[0]) ? $toolbar->action($exports[0]) : $toolbar->menu('export', $exports, $exports !== []);
    }
}
