<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Search\SearchInput;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\CuentaBancaria\VentanaCuentas;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\InformeTesoreria;
use Modules\Tesoreria\Informe\InvalidInforme;
use Modules\Tesoreria\Informe\ResultadoInforme;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Lo que comparten las opciones de informes de Tesorería: el menú, la pantalla,
 * los datos y el PDF y el Excel. Cada una pone su permiso, su dirección y sus
 * informes. La lógica está en Modules\Tesoreria\Informe; aquí solo se lee la
 * petición y se responde.
 */
abstract class InformesController extends Controller
{
    /** La opción del menú, que da los permisos. */
    protected const string OPTION = '';

    /** La dirección de sus informes. */
    protected const string BASE_URL = '';

    protected const string TITLE = '';

    /** La vista donde se escoge el informe; '' si la opción tiene uno solo. */
    protected const string MENU_VIEW = '';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.static::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * @return list<InformeTesoreria>
     */
    abstract protected function reports(): array;

    /**
     * @return array<string, array<string, mixed>>  los botones propios de la opción
     */
    protected function buttons(): array
    {
        return [];
    }

    public function menu(): void
    {
        $this->requirePermission();

        $this->view->getView($this, static::MENU_VIEW, [
            'titulo_pagina' => static::TITLE,
            'nombre_tipo_pagina' => 'Menú',
            'tipo_pagina' => 0,
            'menu_option' => static::OPTION,
            // Solo enlaces: no carga Vue.
            'cloak' => false,
            'cargando' => true,
            'botones' => ['duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.static::OPTION]],
        ], true);
    }

    protected function show(InformeTesoreria $report): void
    {
        $this->requirePermission();

        $sheet = $report->ficha();
        $person = (new SearchInput($_GET))->text('tercero');
        $this->view->getView($this, 'Tesoreria/Informes/InformesTesoreria/informe', [
            'titulo_pagina' => $sheet->label,
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'vue' => true,
            'cargando' => true,
            'menu_option' => static::OPTION,
            'js' => 'Tesoreria/Informes/informes_tesoreria.js',
            'informe' => $report,
            'informes' => $this->reports(),
            'direccion' => static::BASE_URL,
            'conceptos' => $report->concepts(Database::connection(), Database::mysqli()),
            'cuentas' => $sheet->hasAccount ? (new VentanaCuentas(Database::connection()))->all() : [],
            'tercero' => $person === '' ? '' : (new LegacyNames(Database::mysqli()))->thirdParty($person),
            'botones' => [
                ...$this->buttons(),
                // '#' es la dirección actual: lleva los filtros que se ven.
                'duplicar_ventana' => ['mostrar' => true, 'url' => '#'],
                'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
                'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
                'atras' => ['mostrar' => static::MENU_VIEW !== '', 'url' => URL.'/'.static::OPTION],
            ],
        ], true);
    }

    /**
     * POST informe y los filtros (ver ConsultaInforme::fromInput()): sus tablas.
     */
    public function getInforme(): void
    {
        $this->requirePermission(json: true);

        try {
            $report = $this->report();
            $result = ResultadoInforme::read(Database::connection(), Database::mysqli(), $report, ConsultaInforme::fromInput($report, $_POST));
        } catch (InvalidInforme $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $this->respond(['status' => true, ...$result->toArray()]);
    }

    /**
     * POST informe, los filtros, tabla (la pestaña abierta) y formato (pdf o
     * excel). Vuelve a calcular: no recibe valores de la pantalla.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $input = new SearchInput($_POST);
        $isExcel = $input->text('formato') === 'excel';
        try {
            $report = $this->report();
            $request = ConsultaInforme::fromInput($report, $_POST);
            $table = ResultadoInforme::read(Database::connection(), Database::mysqli(), $report, $request)->table($input->text('tabla'));
            if (! $isExcel && ! $table->hasPdf) {
                throw new InvalidInforme("«{$table->name}» no cabe en una hoja: expórtela a Excel.");
            }
            if (! $isExcel && $table->count() > ResultadoInforme::MAX_PDF_ROWS) {
                throw new InvalidInforme('El PDF tendría '.number_format($table->count()).' filas y el máximo es '.number_format(ResultadoInforme::MAX_PDF_ROWS).'. Use el Excel o escoja fechas más cercanas.');
            }
        } catch (InvalidInforme $e) {
            http_response_code(422);
            header('Content-Type: text/plain; charset=utf-8');
            echo $e->getMessage();
            die();
        }
        $issuer = Issuer::current(Database::mysqli());
        $heading = $request->heading($report);
        $now = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $fileName = str_replace('-', '_', basename(static::BASE_URL)."_{$report->value}_{$table->key}_{$request->until}");

        if ($isExcel) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="'.$fileName.'.xlsx"');
            header('Cache-Control: max-age=0');
            IOFactory::createWriter($table->spreadsheet($issuer, $heading, [], (string) Branding::logoPath(), $now), 'Xlsx')->save('php://output');
            die();
        }

        $table->pdf($issuer, $heading, Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $now)
            ->render()->Output($fileName.'.pdf', 'I');
        die();
    }

    /**
     * POST keyword y person: los terceros de la ventana.
     */
    public function getTerceros(): void
    {
        $this->requirePermission(json: true);

        $input = new SearchInput($_POST);
        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($input->text('keyword'), $input->text('person'))]);
    }

    /**
     * @throws InvalidInforme
     */
    private function report(): InformeTesoreria
    {
        $report = InformeTesoreria::tryFrom((new SearchInput($_POST))->text('informe'));

        // Los de la otra opción tienen otro permiso.
        return in_array($report, $this->reports(), true) ? $report : throw new InvalidInforme('Elija el informe.');
    }

    protected function requirePermission(bool $json = false): void
    {
        if (checkPermiso('r', static::OPTION)) {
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
    protected function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
