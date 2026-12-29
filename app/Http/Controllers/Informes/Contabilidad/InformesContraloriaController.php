<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Controller;

/**
 * Informes > Contabilidad > Informes Contraloría Departamental: the index of
 * its reports. Replaces cont-contraloriadpto.php. See
 * docs/es/contabilidad/informes-contraloria.md.
 */
class InformesContraloriaController extends Controller
{
    use PantallaContraloria;

    public function menu(): void
    {
        $this->requirePermission('r');

        $this->render('menu', 'Informes Contraloría Departamental', 'Menú', 1, ['js' => 'menu.js', 'vue' => false, 'cargando' => false, 'botones' => [
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
        ]]);
    }
}
