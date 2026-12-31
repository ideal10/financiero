<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\CentroCostoSeccion\Uniones;
use Modules\Contabilidad\CentroCostoSeccion\UnionRecorder;

/**
 * Parametrización > Contabilidad > Union Centro Costos y Presupuesto: una sola
 * pantalla. La lógica está en Modules\Contabilidad\CentroCostoSeccion
 * (docs/es/contabilidad/parametros-union-centro-costo.md).
 * Permisos: r para ver, u para guardar.
 */
final class UnionCentroCostoController extends ParametroUnicoController
{
    protected const string RUTA = 'parametrizacion/contabilidad/union-centro-costo';

    protected const string TITULO = 'Unión de centros de costo y presupuesto';

    protected const string SCRIPT = 'UnionCentroCosto';

    protected function registro(): array
    {
        return ['uniones' => $this->uniones()->todas()];
    }

    protected function opciones(): array
    {
        return ['secciones' => $this->uniones()->secciones(), 'centros' => $this->uniones()->centros()];
    }

    /** POST uniones: UnionRecorder::guardar(). */
    protected function guardarCambios(): bool
    {
        return (new UnionRecorder(Database::connection()))->guardar($_POST, $this->audit());
    }

    private function uniones(): Uniones
    {
        return new Uniones(Database::connection());
    }
}
