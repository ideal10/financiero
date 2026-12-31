<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contratacion;

use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\EstadoContrato;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\InvalidReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratosPdf;
use Modules\Contratacion\ReporteContratos\ReporteContratosQuery;
use Modules\Contratacion\ReporteContratos\ReporteContratosSgp;
use Modules\Contratacion\ReporteContratos\ReporteContratosSgpPdf;
use Modules\Contratacion\ReporteContratos\ReporteContratosSgpSpreadsheet;
use Modules\Contratacion\ReporteContratos\ReporteContratosSpreadsheet;

/**
 * Contratación > Reportes > Reporte Contratos: cada contrato con sus
 * adiciones, su ejecución, su estado y lo que conviene revisar, y los que se
 * pagan con el SGP (ver docs/es/contratacion/reporte-contratos.md).
 */
final class ReporteContratosController extends ContratacionController
{
    protected const string OPCION = 'contratacion/reportes/contratos/buscar';

    /** La sección que pide los archivos del SGP; cualquier otra, los del reporte. */
    private const string SGP = 'sgp';

    /**
     * GET: la pantalla, con las listas de los filtros y las fechas por
     * defecto, del 1 de enero a hoy.
     */
    public function buscar(): void
    {
        $this->exigir();
        $hoy = $this->ahora('Y-m-d');
        $this->pagina(ReporteContratos::TITULO, 'ReporteContratos/reporte_contratos.js', (new Toolbar(URL.'/contratacion/'))->windows(URL.self::MODULO)->menu('export', ['pdf', 'excel'])->toArray(), [
            'listas' => array_diff_key($this->listas(), ['alerta' => true])
                + array_map(static fn (array $nombres): array => array_map(static fn (string $value, string $label): array => ['value' => $value, 'label' => $label], array_keys($nombres), $nombres), ReporteContratosSgp::opciones()),
            'clases' => FiltrosReporteContratos::CLASES,
            'situaciones' => EstadoContrato::opciones(),
            'cifras' => ReporteContratos::CIFRAS,
            'cifras_sgp' => ReporteContratosSgp::CIFRAS,
            'fecha_inicial' => substr($hoy, 0, 4).'-01-01',
            'fecha_final' => $hoy,
            'expedientes' => (bool) checkPermiso('r', 'contratacion/contratos/buscar'),
        ]);
    }

    /**
     * POST los filtros (FiltrosReporteContratos::desde()): los contratos, los
     * totales, los contratistas, los conteos, las gráficas y la sección SGP.
     */
    public function datos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $reporte = $this->reporteContratos();

            return [
                'contratos' => array_map(static fn (ContratoReportado $contrato): array => $contrato->toArray(), $reporte->contratos),
                'totales' => $reporte->totales(),
                'contratistas' => $reporte->contratistas(),
                'conteos' => $reporte->conteos(),
                'graficas' => $reporte->graficas(),
                'sgp' => $this->query()->sgp($reporte)->toArray(),
            ];
        }, 'No se pudo leer el reporte, inténtelo de nuevo.');
    }

    /**
     * POST rps[] ("vigencia|número") y fecha_final: las órdenes de pago y los
     * egresos de un contrato.
     */
    public function movimientos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $rps = array_values(array_filter((array) ($_POST['rps'] ?? []), is_string(...)));

            return ['movimientos' => $this->query()->movimientos($rps, self::texto('fecha_final'))];
        }, 'No se pudieron leer los pagos, inténtelo de nuevo.');
    }

    /** POST los filtros y `seccion`. */
    public function pdf(): void
    {
        $this->exigir();
        date_default_timezone_set('America/Bogota');
        $reporte = $this->pedido();
        $datos = [Issuer::current(Database::mysqli()), $reporte, Branding::logoPath(), $this->usuario(), (string) getRealIP(), $this->ahora('d/m/Y H:i')];
        $pdf = $reporte instanceof ReporteContratosSgp ? new ReporteContratosSgpPdf(...$datos) : new ReporteContratosPdf(...$datos);
        $this->enviarPdf($pdf->build(), $reporte->nombreArchivo('pdf'));
    }

    /** POST los filtros y `seccion`. */
    public function excel(): void
    {
        $this->exigir();
        $reporte = $this->pedido();
        $datos = [Issuer::current(Database::mysqli()), $reporte, $this->ahora('d/m/Y H:i'), Branding::logoPath()];
        $excel = $reporte instanceof ReporteContratosSgp ? new ReporteContratosSgpSpreadsheet(...$datos) : new ReporteContratosSpreadsheet(...$datos);
        $this->enviarExcel($excel->build(), $reporte->nombreArchivo('xlsx'));
    }

    /** El reporte de la sección que se exporta. */
    private function pedido(): ReporteContratos|ReporteContratosSgp
    {
        try {
            $reporte = $this->reporteContratos();
        } catch (InvalidReporteContratos $error) {
            http_response_code(422);
            die(htmlspecialchars($error->detalle(), ENT_QUOTES, 'UTF-8'));
        }

        return self::texto('seccion') === self::SGP ? $this->query()->sgp($reporte) : $reporte;
    }

    private function reporteContratos(): ReporteContratos
    {
        return $this->query()->reporte(FiltrosReporteContratos::desde($_POST));
    }

    private function query(): ReporteContratosQuery
    {
        return new ReporteContratosQuery(Database::connection());
    }
}
