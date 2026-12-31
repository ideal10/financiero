<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use App\Http\Controllers\Parametrizacion\Nomina\PantallaNominaController;
use Modules\Contabilidad\CuentaSearch;

/**
 * Las pantallas de Parametrización > Contabilidad: las de Nómina, con sus
 * archivos en assets/js/Parametrizacion/Contabilidad/ y las cuentas del plan
 * para escoger.
 */
abstract class ParametroContableController extends PantallaNominaController
{
    protected const string CARPETA = 'Contabilidad';

    private const int LIMITE_CUENTAS = 200;

    /**
     * Responde POST buscar: las cuentas activas que lo tienen.
     *
     * @param  string  $clase  su primera cifra; vacía para todas
     */
    protected function buscarCuentas(bool $soloAuxiliares, string $clase = ''): never
    {
        $this->responderCuentas(array_values(array_filter(
            (new CuentaSearch(Database::connection()))->search($this->texto('buscar'), $soloAuxiliares),
            static fn (array $cuenta): bool => str_starts_with($cuenta['code'], $clase),
        )));
    }

    /**
     * @param  list<array{code: string, name: string, type: string}>  $cuentas
     */
    protected function responderCuentas(array $cuentas): never
    {
        $this->respond(['status' => true, 'data' => array_slice($cuentas, 0, self::LIMITE_CUENTAS), 'total' => count($cuentas)]);
    }
}
