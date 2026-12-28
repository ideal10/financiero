<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use Modules\Tesoreria\Informe\InformeTesoreria;

/**
 * Tesorería > Informes > Informes de Tesorería. Guía:
 * docs/es/tesoreria/informes-tesoreria.md.
 */
class InformesTesoreriaController extends InformesController
{
    protected const string OPTION = 'tesoreria/informes/tesoreria';

    protected const string BASE_URL = '/tesoreria/informes/tesoreria';

    protected const string TITLE = 'Informes de Tesorería';

    protected const string MENU_VIEW = 'Tesoreria/Informes/InformesTesoreria/menu';

    public function informe(string $informe): void
    {
        $this->show(InformeTesoreria::from($informe));
    }

    protected function reports(): array
    {
        return InformeTesoreria::tesoreria();
    }
}
