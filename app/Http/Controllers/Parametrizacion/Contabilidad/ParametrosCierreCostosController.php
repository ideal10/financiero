<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\CierreCostos\ParametrosCierreCostos;

/**
 * Parametrización > Contabilidad > Parametros Cierre Costos: una sola pantalla.
 * La lógica está en Modules\Contabilidad\CierreCostos\ParametrosCierreCostos
 * (docs/es/contabilidad/parametros-cierre-costos.md).
 * Permisos: r para ver, u para guardar.
 */
final class ParametrosCierreCostosController extends ParametroUnicoController
{
    protected const string RUTA = 'parametrizacion/contabilidad/parametros-cierre-costos';

    protected const string TITULO = 'Parámetros de cierre de costos';

    protected const string SCRIPT = 'ParametrosCierreCostos';

    /** POST buscar y columna: las que se cierran son de cualquier nivel; las otras dos, auxiliares. */
    public function cuentas(): void
    {
        $this->requireAction('r');

        $this->buscarCuentas($this->texto('columna') !== 'cerrar', $this->texto('columna') === 'traslado' ? '6' : '7');
    }

    protected function registro(): array
    {
        return ['filas' => $this->parametros()->formulario()];
    }

    /** POST filas: ParametrosCierreCostos::guardar(). */
    protected function guardarCambios(): bool
    {
        return $this->parametros()->guardar($_POST, $this->audit());
    }

    private function parametros(): ParametrosCierreCostos
    {
        return new ParametrosCierreCostos(Database::connection());
    }
}
