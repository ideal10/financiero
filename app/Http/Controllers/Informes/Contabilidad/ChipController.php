<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Controller;

/**
 * Informes > Contabilidad > Saldos y movimientos CHIP: the index of its
 * screens. Replaces cont-gestioninformecgr.php.
 */
class ChipController extends Controller
{
    use PantallaChip;

    public function menu(): void
    {
        $this->requirePermission('r');

        $this->render('menu', 'Informes contables CGN', 'Menú', 1, ['js' => 'menu.js', 'vue' => false, 'cargando' => false, 'botones' => [
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
        ]]);
    }
}
