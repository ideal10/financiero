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

        $this->screen('Informes contables CGN', 'menu.js', $this->toolbar()->windows(self::MODULE_URL));
    }
}
