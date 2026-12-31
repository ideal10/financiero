<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\ParametrosCierre\CuentaCierre;
use Modules\Contabilidad\ParametrosCierre\CuentasCierre;

/**
 * Parametrización > Contabilidad > Parametros Cierre: una sola pantalla. La
 * lógica está en Modules\Contabilidad\ParametrosCierre
 * (docs/es/contabilidad/parametros-cierre.md).
 * Permisos: r para ver, u para guardar.
 */
final class ParametrosCierreController extends ParametroUnicoController
{
    protected const string RUTA = 'parametrizacion/contabilidad/parametros-cierre';

    protected const string TITULO = 'Parámetros de cierre';

    protected const string SCRIPT = 'ParametrosCierre';

    /** POST buscar: las cuentas auxiliares. */
    public function cuentas(): void
    {
        $this->requireAction('r');

        $this->buscarCuentas(true);
    }

    protected function registro(): array
    {
        return $this->cierre()->formulario();
    }

    protected function opciones(): array
    {
        return ['grupos' => CuentaCierre::formulario()];
    }

    /** POST una cuenta por cada CuentaCierre. */
    protected function guardarCambios(): bool
    {
        return $this->cierre()->guardar($_POST, $this->audit());
    }

    private function cierre(): CuentasCierre
    {
        return new CuentasCierre(Database::connection());
    }
}
