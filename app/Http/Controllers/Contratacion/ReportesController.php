<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contratacion;

use App\Stylebook\Toolbar;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\Seguimiento\TipoReporte;

/** Contratación > Reportes: los del seguimiento, en pantalla, PDF y Excel. */
final class ReportesController extends ContratacionController
{
    protected const string OPCION = 'contratacion/reportes';

    public function ver(): void
    {
        $this->exigir();
        $this->pagina('Reportes de contratación', 'Reportes/reportes.js', (new Toolbar(URL.'/contratacion/'))->windows(URL.self::MODULO)->menu('export', ['pdf', 'excel'])->toArray(), [
            'reportes' => TipoReporte::opciones(),
            'listas' => $this->listas(),
            'clases' => FiltrosReporteContratos::CLASES,
            'expedientes' => (bool) checkPermiso('r', 'contratacion/contratos/buscar'),
        ]);
    }

    /** POST reporte y los filtros (ContratosSearch::fromInput()). */
    public function datos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $reporte = $this->reporte($this->tipo());

            return ['columnas' => $reporte->columnas, 'filas' => $reporte->filas, 'totales' => $reporte->totales(), 'filtros' => $reporte->filtros];
        }, 'No se pudo leer el reporte, inténtelo de nuevo.');
    }

    public function pdf(): void
    {
        $this->exigir();
        $this->mostrarPdf($this->reporte($this->tipo()));
    }

    public function excel(): void
    {
        $this->exigir();
        $this->descargarExcel($this->reporte($this->tipo()));
    }

    private function tipo(): TipoReporte
    {
        return TipoReporte::tryFrom(self::texto('reporte')) ?? TipoReporte::Vencimientos;
    }
}
