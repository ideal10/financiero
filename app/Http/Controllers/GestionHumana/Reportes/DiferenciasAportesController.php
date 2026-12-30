<?php

namespace App\Http\Controllers\GestionHumana\Reportes;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use CalculosNovedadModel;
use DateTimeImmutable;
use DateTimeZone;
use HelperVarios;
use Modules\Contabilidad\MesRepository;
use Modules\GestionHumana\DiferenciasAportes\Aporte;
use Modules\GestionHumana\DiferenciasAportes\ComparacionAportes;
use Modules\GestionHumana\DiferenciasAportes\Diferencia;
use Modules\GestionHumana\DiferenciasAportes\DiferenciasAportesSpreadsheet;
use Modules\GestionHumana\DiferenciasAportes\LiquidadoRepository;
use Modules\GestionHumana\Liquidacion\Planilla;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use NovedadModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/NovedadModel");
HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/CalculosNovedadModel");

/**
 * Gestión Humana > Informes > Diferencias en aportes: lo liquidado frente al
 * cálculo de hoy. Solo lee.
 */
class DiferenciasAportesController extends Controller
{
    private const string OPTION = 'gestion-humana/reportes/diferencias-aportes';

    private LiquidadoRepository $liquidado;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
        $this->liquidado = new LiquidadoRepository(Database::connection());
    }

    public function reporte(): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            header('location: '.URL);
            die();
        }

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
        ];
        $data['titulo_pagina'] = 'Diferencias en aportes';
        $data['nombre_tipo_pagina'] = 'Informe';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'GestionHumana/Reportes/diferencias_aportes.js';
        $this->view->getView($this, 'GestionHumana/Reportes/DiferenciasAportes/reporte', $data, true);
    }

    /** Los periodos con pagos, los meses y las normas. */
    public function getDatos(): void
    {
        $this->requirePermission();
        $periodos = [];
        foreach ($this->liquidado->periodos() as $vigencia => $meses) {
            $periodos[] = ['vigencia' => $vigencia, 'meses' => $meses];
        }
        $this->respond([
            'status' => true,
            'periodos' => $periodos,
            'meses' => $this->meses(),
            'normas' => (new NormaRepository(Database::connection()))->catalogo(
                ConceptoNorma::BaseCotizacion,
                ConceptoNorma::Salud,
                ConceptoNorma::Pension,
                ConceptoNorma::FondoSolidaridad,
                ConceptoNorma::Arl,
                ConceptoNorma::Parafiscales,
                ConceptoNorma::RedondeoAportes,
            ),
        ]);
    }

    /** POST vigencia, mes (0, todos), paga (empleado, entidad o vacío) y redondeo (1 para incluirlo). */
    public function getReporte(): void
    {
        $this->requirePermission();
        try {
            $diferencias = $this->diferencias();
        } catch (SinVariablesGenerales $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage()]);
        }
        $this->respond([
            'status' => true,
            'data' => array_map(static fn (Diferencia $d): array => [
                'mes' => $d->mes,
                'documento' => $d->documento,
                'nombre' => $d->nombre,
                'aporte' => $d->aporte->titulo(),
                'paga' => $d->aporte->loPagaElEmpleado() ? 'Empleado' : 'Entidad',
                'liquidado' => $d->liquidado,
                'recalculado' => $d->recalculado,
                'diferencia' => $d->valor(),
            ], $diferencias),
        ]);
    }

    /** POST los filtros de getReporte(): el informe en Excel. */
    public function exportar(): void
    {
        $this->requirePermission();
        try {
            $diferencias = $this->diferencias();
        } catch (SinVariablesGenerales $error) {
            http_response_code(422);
            echo htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
        $meses = $this->meses();
        $paga = ['empleado' => 'Aportes del empleado', 'entidad' => 'Aportes de la entidad'][$_POST['paga'] ?? ''] ?? 'Aportes del empleado y de la entidad';
        $subtitulo = ($meses[(int) ($_POST['mes'] ?? 0)] ?? 'Todos los meses').' de '.(int) $_POST['vigencia'].'   ·   '.$paga;
        $excel = (new DiferenciasAportesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $diferencias,
            $meses,
            $subtitulo.(($_POST['redondeo'] ?? '') === '1' ? '   ·   Con las de redondeo' : ''),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.DiferenciasAportesSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($excel, 'Xlsx')->save('php://output');
        die();
    }

    /** @return list<Diferencia> */
    private function diferencias(): array
    {
        $vigencia = (int) ($_POST['vigencia'] ?? 0);
        $mes = (int) ($_POST['mes'] ?? 0);
        $paga = (string) ($_POST['paga'] ?? '');
        $novedad = new NovedadModel();
        $calculo = new CalculosNovedadModel();

        $diferencias = [];
        foreach ($this->liquidado->periodos()[$vigencia] ?? [] as $delMes) {
            if ($mes === 0 || $mes === $delMes) {
                $diferencias = [...$diferencias, ...$this->delMes($vigencia, $delMes, $paga, $novedad, $calculo)];
            }
        }

        return $diferencias;
    }

    /**
     * El empleado se recalcula sobre todos sus pagos del mes; la entidad, por
     * planilla, como se liquida.
     *
     * @return list<Diferencia>
     */
    private function delMes(int $vigencia, int $mes, string $paga, NovedadModel $novedad, CalculosNovedadModel $calculo): array
    {
        $pagos = $this->liquidado->delMes($vigencia, $mes);
        $personas = array_map(static fn (array $pago): array => $novedad->selectNovedad($pago['novedad'], 0), $pagos);
        $recalcular = static fn (array $personas): array => array_values(array_filter(
            $calculo->getOrdenar($calculo->getNovedadesCalculadas(Planilla::unir($personas)))['liquidacion'],
            static fn (array $renglon): bool => $renglon['type'] !== 'total',
        ));

        $liquidado = $recalculado = [];
        if ($paga !== 'entidad') {
            $aportes = Aporte::deQuien(empleado: true);
            $liquidado = $this->liquidado->sumas(array_keys($pagos), $aportes);
            $recalculado = ComparacionAportes::sumar($recalcular($personas), $aportes);
        }
        if ($paga !== 'empleado') {
            $aportes = Aporte::deQuien(empleado: false);
            $planillas = [];
            foreach (array_filter($pagos, static fn (array $pago): bool => $pago['planilla'] > 0) as $numero => $pago) {
                $planillas[$pago['planilla']][$numero] = $personas[$numero];
            }
            $renglones = [];
            foreach ($planillas as $deLaPlanilla) {
                $renglones = [...$renglones, ...Planilla::filas($recalcular($deLaPlanilla), static fn (array $renglon): array => [
                    'salud' => (float) $renglon['valor_salud_empleado'],
                    'pension' => (float) $renglon['valor_pension_empleado'],
                    'fondo' => (float) $renglon['valor_fondo'],
                ])];
            }
            $liquidado = array_merge_recursive($liquidado, $this->liquidado->sumas(array_keys($planillas), $aportes));
            $recalculado = array_merge_recursive($recalculado, ComparacionAportes::sumar($renglones, $aportes));
        }

        return ComparacionAportes::comparar($mes, $liquidado, $recalculado, $this->liquidado->nombres(array_keys($liquidado + $recalculado)), ($_POST['redondeo'] ?? '') === '1');
    }

    /** @return array<int, string> */
    private function meses(): array
    {
        return array_map(static fn (string $nombre): string => mb_convert_case($nombre, MB_CASE_TITLE), array_column((new MesRepository(Database::connection()))->active(), 'name', 'number'));
    }

    private function requirePermission(): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
    }

    /** @param  array<string, mixed>  $response */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
