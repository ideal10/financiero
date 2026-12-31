<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use App\Stylebook\Toolbar;
use Modules\Contabilidad\ProgramacionContable\MenuProgramacion;

/**
 * Parametrización > Contabilidad > Programación contable: el menú, que lleva los
 * permisos de todas sus pantallas (docs/es/contabilidad/programacion-contable.md).
 */
final class ProgramacionContableController extends ParametroUnicoController
{
    protected const string RUTA = MenuProgramacion::RUTA;

    protected const string TITULO = 'Programación contable';

    protected const string SCRIPT = 'ProgramacionContable';

    public function menu(): void
    {
        $this->requirePage('r');

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => self::TITULO,
            'js' => 'Parametrizacion/Contabilidad/ProgramacionContable/menu.js',
            'acciones' => (new Toolbar($this->base().'/'))->windows(self::MODULO)->toArray(),
            'menu_option' => $this->opcion(),
            'pantalla' => ['titulo' => self::TITULO, 'grupos' => MenuProgramacion::grupos((bool) checkPermiso('r', MenuProgramacion::DESCUENTOS_NOMINA), $this->usaServiciosPublicos())],
        ], true);
    }

    protected function opcion(): string
    {
        return self::RUTA.'/menu';
    }

    protected function registro(): array
    {
        return [];
    }

    protected function guardarCambios(): bool
    {
        return false;
    }

    /** `opcion_menu` dice qué grupos usa cada entidad; aquí solo importa el de Servicios públicos, que sigue en sus páginas anteriores. */
    private function usaServiciosPublicos(): bool
    {
        return Database::connection()->table('opcion_menu')->where('ruta', 'like', 'serv-concecontables%')->exists();
    }
}
