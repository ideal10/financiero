<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\ProgramacionContable\CuentasSector;
use Modules\Contabilidad\ProgramacionContable\MenuProgramacion;

/**
 * Programación contable > Cuentas de los sectores: una sola lista. La lógica está
 * en Modules\Contabilidad\ProgramacionContable\CuentasSector
 * (docs/es/contabilidad/programacion-contable.md).
 * Permisos, los del menú: r para ver, u para guardar.
 */
final class CuentasSectorController extends ParametroUnicoController
{
    protected const string RUTA = MenuProgramacion::RUTA.'/sectores';

    protected const string TITULO = 'Cuentas de los sectores';

    protected const string SCRIPT = 'CuentasSector';

    protected const string ATRAS = '../menu';

    protected function opcion(): string
    {
        return MenuProgramacion::RUTA.'/menu';
    }

    protected function registro(): array
    {
        return ['sectores' => $this->cuentasSector()->sectores()];
    }

    protected function opciones(): array
    {
        return ['cuentas' => $this->cuentasSector()->cuentas()];
    }

    /** POST filas: CuentasSector::guardar(). */
    protected function guardarCambios(): bool
    {
        return $this->cuentasSector()->guardar($_POST, $this->audit());
    }

    private function cuentasSector(): CuentasSector
    {
        return new CuentasSector(Database::connection());
    }
}
