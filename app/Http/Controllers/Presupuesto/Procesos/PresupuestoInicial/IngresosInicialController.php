<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial;

use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;

/**
 * Inicial de ingresos: la captura común (CapturaInicialController) más los
 * atributos CUIPO de cada cuenta y fuente y el buscador de terceros
 * oficiales.
 */
final class IngresosInicialController extends CapturaInicialController
{
    protected function catalogo(): CatalogoPresupuestal
    {
        return CatalogoPresupuestal::Ingresos;
    }

    /**
     * POST dependencia, cuenta y fuente: los atributos CUIPO guardados.
     */
    public function getAtributos(): void
    {
        $this->requirePermission('r', json: true);
        $atributos = $this->query()->atributos($this->texto('dependencia', 5), $this->texto('cuenta', 45), $this->texto('fuente', 45));

        $this->respond([
            'status' => true,
            'atributos' => $atributos['atributos']->toArray(),
            'guardados' => $atributos['guardados'],
            'tercero' => $atributos['tercero'],
        ]);
    }

    /**
     * POST buscar y pagina: una página de los terceros oficiales (CUIN).
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...$this->query()->terceros($this->texto('buscar', 100), (int) ($_POST['pagina'] ?? 1), 20)]);
    }
}
