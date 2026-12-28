<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use Modules\Tesoreria\Informe\InformeTesoreria;

/**
 * Tesorería > Informes > Informes de Retenciones: el general y el detallado. Guía:
 * docs/es/tesoreria/informes-retenciones.md.
 */
class InformeRetencionesController extends InformesController
{
    protected const string OPTION = 'tesoreria/informes/retenciones/menu';

    protected const string BASE_URL = '/tesoreria/informes/retenciones';

    protected const string TITLE = 'Informes de Retenciones';

    protected const string MENU_VIEW = 'Tesoreria/Informes/InformeRetenciones/menu';

    public function general(): void
    {
        $this->show(InformeTesoreria::RetencionesGeneral);
    }

    public function detallado(): void
    {
        $this->show(InformeTesoreria::RetencionesDetallado);
    }

    protected function reports(): array
    {
        return InformeTesoreria::retenciones();
    }
}
