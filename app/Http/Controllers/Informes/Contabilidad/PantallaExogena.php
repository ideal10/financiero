<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Informes\PantallaInforme;
use App\Stylebook\Toolbar;

/**
 * The menu option of the exogenous information screens and their page, on the
 * stylebook (docs/stylebook.md). Their scripts are in
 * assets/js/Informes/Contabilidad/Exogena/.
 */
trait PantallaExogena
{
    use PantallaInforme;

    private const string OPTION = 'informes/contabilidad/informacion-exogena';

    private const string LEGACY_OPTION = 'cont-parametrosexogena';

    private const string BASE_URL = '/informes/contabilidad/informacion-exogena';

    private const string MODULE_URL = URL.'/principal/modulo/informes';

    /**
     * @param  string  $script  under assets/js/Informes/Contabilidad/Exogena/
     * @param  array<string, mixed>  $screen  what only this screen needs
     */
    private function screen(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Informes/Contabilidad/Exogena/'.$script,
            'acciones' => $toolbar->toArray(),
            'menu_option' => self::option(),
            'pantalla' => ['titulo' => $title] + $screen,
        ], true);
    }

    /**
     * Buscar of a list under $path.
     *
     * @param  array<string, mixed>  $screen
     */
    private function searchScreen(string $path, string $plural, string $folder, array $screen = []): void
    {
        $toolbar = $this->toolbar()
            ->link('new', "/{$path}/crear", $this->can('w'))
            ->windows(self::MODULE_URL)
            ->link('back', '');

        $this->screen('Buscar '.$plural, $folder.'/buscar.js', $toolbar, self::listState() + $screen);
    }

    /**
     * Crear of a list under $path.
     *
     * @param  array<string, mixed>  $screen
     */
    private function createScreen(string $path, string $singular, string $folder, array $screen = []): void
    {
        $toolbar = $this->toolbar()
            ->link('new', "/{$path}/crear")
            ->action('save')
            ->link('search', "/{$path}/buscar", $this->can('r'))
            ->windows(self::MODULE_URL)
            ->link('back', "/{$path}/buscar");

        $this->screen('Crear '.$singular, $folder.'/crear.js', $toolbar, $screen);
    }

    /**
     * Ver of a record under $path; who may update edits it in place.
     *
     * @param  int|string  $id  a number whenever it is one: the card has arrows only for those
     * @param  bool  $hasStatus  whether it can be turned on and off
     * @param  array<string, mixed>  $screen
     */
    private function recordScreen(string $path, string $singular, string $folder, int|string $id, bool $hasStatus, array $screen = []): void
    {
        $canEdit = $this->can('u');
        $toolbar = $this->toolbar()
            ->link('new', "/{$path}/crear", $this->can('w'))
            ->action('save', $canEdit)
            ->custom('inactivar', 'Inactivar', 'power', $canEdit && $hasStatus)
            ->custom('reactivar', 'Reactivar', 'power', $canEdit && $hasStatus)
            ->link('search', "/{$path}/buscar")
            ->windows(self::MODULE_URL)
            ->link('back', "/{$path}/buscar?idcta=".rawurlencode((string) $id));

        $this->screen(($canEdit ? 'Editar ' : 'Ver ').$singular, $folder.'/ver.js', $toolbar, ['id' => $id] + $screen);
    }

    /** Its links start with a slash; an empty one goes to the index of the screens. */
    private function toolbar(): Toolbar
    {
        return new Toolbar(URL.self::BASE_URL);
    }
}
