<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Informes\PantallaInformeStylebook;

/**
 * The menu option of the exogenous information built from the Treasury documents.
 */
trait PantallaExogenaTesoreria
{
    use PantallaInformeStylebook;

    private const string OPTION = 'informes/contabilidad/exogena-tesoreria';

    private const string LEGACY_OPTION = 'teso-gestionexogena';

    private const string BASE_URL = '/informes/contabilidad/exogena-tesoreria';

    private const string SCRIPTS = 'Informes/Contabilidad/ExogenaTesoreria/';

    /** The index of the screens, under BASE_URL. */
    private const string SOURCES = '/documento-origen';

    /**
     * A screen that only reads, under the index.
     *
     * @param  array<string, mixed>  $screen
     */
    private function readingScreen(string $title, string $path, string $script, string $export, array $screen): void
    {
        $toolbar = self::exports($this->toolbar()->link('new', '/'.$path)->windows(self::MODULE_URL), [$export])->link('back', self::SOURCES);

        $this->screen($title, $script, $toolbar, ['ruta' => $path] + $screen);
    }
}
