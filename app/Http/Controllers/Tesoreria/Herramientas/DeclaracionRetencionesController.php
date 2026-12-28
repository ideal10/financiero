<?php

namespace App\Http\Controllers\Tesoreria\Herramientas;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Search\SearchInput;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\DeclaracionRetenciones\ConceptoDeclarado;
use Modules\Tesoreria\DeclaracionRetenciones\ConsultaDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\DeclaracionCatalog;
use Modules\Tesoreria\DeclaracionRetenciones\InformeDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\InvalidDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\TipoInforme;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Herramientas > Declaración de retenciones: sus tres informes (por
 * documento, por banco y los pagos realizados) en una sola pantalla. La lógica
 * está en Modules\Tesoreria\DeclaracionRetenciones; aquí solo se lee la
 * petición y se responde. Guía: docs/es/tesoreria/declaracion-retenciones.md.
 */
class DeclaracionRetencionesController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/herramientas/declaracion-retenciones/menu';

    private const string BASE_URL = '/tesoreria/herramientas/declaracion-retenciones/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/herramientas/declaracion-retenciones/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * La abre el menú: pasa al primer informe. Los otros se escogen en la misma
     * pantalla.
     */
    public function menu(): void
    {
        header('location: '.URL.self::BASE_URL.TipoInforme::Documento->value);
        die();
    }

    public function documento(): void
    {
        $this->render(TipoInforme::Documento);
    }

    public function banco(): void
    {
        $this->render(TipoInforme::Banco);
    }

    public function pagos(): void
    {
        $this->render(TipoInforme::Pagos);
    }

    /**
     * POST informe y los filtros (ver ConsultaDeclaracion::fromInput()): sus tablas.
     */
    public function getInforme(): void
    {
        $this->requirePermission(json: true);

        try {
            $report = InformeDeclaracion::read(Database::mysqli(), $this->type(), ConsultaDeclaracion::fromInput($_POST));
        } catch (InvalidDeclaracion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $this->respond(['status' => true, ...$report->toArray(), 'letras' => $this->words($report->found->value())]);
    }

    /**
     * POST informe, los filtros, tabla (la pestaña abierta) y formato (pdf o
     * excel). Vuelve a calcular: no recibe valores de la pantalla.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $type = $this->type();
            $request = ConsultaDeclaracion::fromInput($_POST);
            $report = InformeDeclaracion::read(Database::mysqli(), $type, $request);
        } catch (InvalidDeclaracion $e) {
            http_response_code(422);
            header('Content-Type: text/plain; charset=utf-8');
            echo $e->getMessage();
            die();
        }
        $input = new SearchInput($_POST);
        $table = $report->table($input->text('tabla'));
        $issuer = Issuer::current(Database::mysqli());
        $heading = $request->heading($type, $this->words($report->found->value()));
        $now = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $fileName = 'declaracion_retenciones_'.str_replace('-', '_', $type->value).'_'.$table->key;

        if ($input->text('formato') === 'excel') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="'.$fileName.'.xlsx"');
            header('Cache-Control: max-age=0');
            IOFactory::createWriter($table->spreadsheet($issuer, $heading, $report->found->notices, (string) Branding::logoPath(), $now), 'Xlsx')->save('php://output');
            die();
        }

        $table->pdf($issuer, $heading, Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $now)
            ->render()->Output($fileName.'.pdf', 'I');
        die();
    }

    private function render(TipoInforme $type): void
    {
        $this->requirePermission();

        $data = [
            'titulo_pagina' => 'Declaración de retenciones',
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'vue' => true,
            'cargando' => true,
            'menu_option' => self::OPTION,
            'js' => 'Tesoreria/Herramientas/declaracion_retenciones.js',
            'informe' => $type->value,
            'informes' => TipoInforme::options(),
            'destinos' => ConceptoDeclarado::DESTINATIONS,
            'clases' => ConceptoDeclarado::KINDS,
            'conceptos' => array_map(static fn (ConceptoDeclarado $concept): array => $concept->toArray(), (new DeclaracionCatalog(Database::mysqli()))->concepts()),
            'botones' => [
                // '#' es la dirección actual: lleva el informe y los filtros que se ven.
                'duplicar_ventana' => ['mostrar' => true, 'url' => '#'],
                'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
                'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            ],
        ];
        $this->view->getView($this, 'Tesoreria/Herramientas/DeclaracionRetenciones/informe', $data, true);
    }

    /**
     * @throws InvalidDeclaracion
     */
    private function type(): TipoInforme
    {
        return TipoInforme::tryFrom((new SearchInput($_POST))->text('informe')) ?? throw new InvalidDeclaracion('Elija el informe.');
    }

    private function words(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    private function requirePermission(bool $json = false): void
    {
        if (checkPermiso('r', self::OPTION)) {
            return;
        }

        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
