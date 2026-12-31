<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Controller;

/**
 * Informes > Contabilidad > Formatos Exógena Tesorería: the indexes of its
 * screens. Replaces teso-gestionexogena.php and teso-formatoexogena.php.
 */
class ExogenaTesoreriaController extends Controller
{
    use PantallaExogenaTesoreria;

    public function menu(): void
    {
        $this->requirePermission('r');

        $this->screen('Formatos exógena Tesorería', 'menu.js', $this->toolbar()->windows(self::MODULE_URL));
    }

    public function documentoOrigen(): void
    {
        $this->requirePermission('r');

        $this->screen('Documento origen', 'documento_origen.js', $this->toolbar()->windows(self::MODULE_URL)->link('back', ''), ['puedeCrear' => $this->can('w')]);
    }
}
