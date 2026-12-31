<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Chip\ValidarCuentas\ValidacionCuentas;

/**
 * Informes > Contabilidad > CHIP > Validar cuentas CGN. Replaces
 * cont-validarcuentaschip.php; it writes nothing.
 */
class ValidarCuentasChipController extends Controller
{
    use PeriodoReporteChip;

    public function index(): void
    {
        $this->reportScreen('Validar cuentas CGN', 'validar-cuentas', 'validar_cuentas.js');
    }

    /**
     * POST vigencia, periodo (id of chip_periodos).
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $range = $this->range();
            $result = (new ValidacionCuentas(Database::connection()))->of($range->year, $range->period);
            $cents = static fn (array $row): array => array_map(self::cents(...), $row);

            return ['lines' => array_map($cents, $result['lines']), 'totals' => $cents($result['totals']), 'missing' => $result['missing']];
        });
    }
}
