<?php

namespace App\Http\Controllers\Tesoreria\Herramientas;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Search\SearchInput;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionDetail;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionPdf;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionRecorder;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionRepository;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionSearch;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionSpreadsheet;
use Modules\Tesoreria\CertificadoRetencion\ConsultaRetenciones;
use Modules\Tesoreria\CertificadoRetencion\InvalidCertificadoRetencion;
use Modules\Tesoreria\CertificadoRetencion\RetencionesReader;
use Modules\Tesoreria\CertificadoRetencion\RetencionesSpreadsheet;
use Modules\Tesoreria\DocumentoFirmado;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Tesorería > Herramientas > Certificados: consultar y generar, buscar y ver
 * (con Anular, el PDF y el Excel). La lógica está en
 * Modules\Tesoreria\CertificadoRetencion; aquí solo se lee la petición y se
 * responde. Guía: docs/es/tesoreria/certificados-retencion.md.
 */
class CertificadosRetencionController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/herramientas/certificados-retencion/crear';

    private const string BASE_URL = '/tesoreria/herramientas/certificados-retencion/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/herramientas/certificados-retencion/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * La abre el menú: quien solo puede consultar pasa a Buscar.
     */
    public function crear(): void
    {
        if (! checkPermiso('w', self::OPTION) && checkPermiso('r', self::OPTION)) {
            header('location: '.URL.self::BASE_URL.'buscar');
            die();
        }
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['retenciones' => $this->reader()->retentions(), 'botones' => [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'pdf' => ['mostrar' => true, 'funcion' => 'save()'],
            'excel' => ['mostrar' => true, 'funcion' => 'excelConsulta()'],
        ]]);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', 'Buscar', 3, ['botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    public function ver(string $consecutivo = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $certificate = $this->repository()->find($number);
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $certificate?->isActive() === true && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $certificate !== null, 'funcion' => 'pdf()'],
            'excel' => ['mostrar' => $certificate !== null, 'funcion' => 'excelCertificado()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST keyword y person: los terceros de la ventana.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $input = new SearchInput($_POST);
        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($input->text('keyword'), $input->text('person'))]);
    }

    /**
     * POST la consulta (ver ConsultaRetenciones::fromInput()): lo que se
     * certificaría y los certificados vigentes de esas fechas. No guarda nada.
     */
    public function consultar(): void
    {
        $this->requirePermission('w', json: true);

        $request = $this->request();
        $this->respond([
            'status' => true,
            'retenciones' => $this->reader()->read($request)->toArray(),
            'igual' => $this->recorder()->activeFor($request),
            'anteriores' => $this->repository()->overlapping($request),
        ]);
    }

    /**
     * POST la consulta y total_visto: expide el certificado. La pantalla abre
     * después su PDF.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $request = $this->request();
        try {
            $number = $this->recorder()->create(
                $request,
                (float) ((new SearchInput($_POST))->amount('total_visto') ?? 0),
                (string) ($_SESSION['cedulausu'] ?? ''),
                $this->audit(),
            );
        } catch (InvalidCertificadoRetencion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El certificado {$number} se generó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST certificado: lo anula.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->audit());
        } catch (InvalidCertificadoRetencion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El certificado se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver CertificadoRetencionSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = CertificadoRetencionSearch::fromInput($_POST);
        $repository = $this->repository();
        $found = $repository->search($search);
        $this->respond([
            'status' => true,
            'data' => $found['rows'],
            'total' => $found['total'],
            'estados' => $repository->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($found['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todos los encontrados, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = CertificadoRetencionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $this->download((new CertificadoRetencionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build(), CertificadoRetencionSpreadsheet::FILE_NAME);
    }

    /**
     * POST la consulta: sus documentos en Excel, sin generar el certificado.
     */
    public function excelConsulta(): void
    {
        $this->requirePermission('w');

        try {
            $request = ConsultaRetenciones::fromInput($_POST, $this->now()->format('Y-m-d'));
            $thirdParty = $this->reader()->thirdParty($request->thirdParty);
        } catch (InvalidCertificadoRetencion) {
            http_response_code(422);
            die();
        }
        $this->download((new RetencionesSpreadsheet(
            Issuer::current(Database::mysqli()),
            'Retenciones practicadas (consulta, no es un certificado)',
            $request->thirdParty.' '.$thirdParty->name,
            $request,
            $this->reader()->read($request),
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build(), 'retenciones_practicadas.xlsx');
    }

    /**
     * POST certificado: los documentos que certificó, en Excel.
     */
    public function excelCertificado(): void
    {
        $this->requirePermission('r');

        $certificate = $this->findOrFail();
        $this->download((new RetencionesSpreadsheet(
            Issuer::current(Database::mysqli()),
            "Certificado de retención {$certificate->number}".($certificate->isActive() ? '' : ' (ANULADO)'),
            $certificate->identification().' '.$certificate->thirdPartyName,
            $certificate->request,
            $certificate->withheld,
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build(), "certificado_de_retencion_{$certificate->number}.xlsx");
    }

    /**
     * POST certificado: lo expedido, si las retenciones de hoy ya no coinciden,
     * y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $certificate = $repository->find($number);
        if ($certificate === null) {
            $this->respond(['status' => false, 'msg' => "El certificado {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $certificate->toArray(),
            'desactualizado' => ! $this->reader()->read($certificate->request)->matches($certificate->withheld),
            'letras' => '',
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST certificado: su PDF, siempre de lo guardado.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $certificate = $this->findOrFail();
        date_default_timezone_set('America/Bogota');
        (new CertificadoRetencionPdf(
            Issuer::current(Database::mysqli()),
            $certificate,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::CertificadoRetencion, $certificate->number, $certificate->date),
        ))->render()->Output('certificado_de_retencion_'.$certificate->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Certificado de retención';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Herramientas/certificados_retencion.js';
        $this->view->getView($this, 'Tesoreria/Herramientas/CertificadosRetencion/'.$view, $data, true);
    }

    /** La consulta de la petición; si no es válida, responde por qué. */
    private function request(): ConsultaRetenciones
    {
        try {
            return ConsultaRetenciones::fromInput($_POST, $this->now()->format('Y-m-d'));
        } catch (InvalidCertificadoRetencion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
    }

    private function findOrFail(): CertificadoRetencionDetail
    {
        $certificate = $this->repository()->find($this->number());
        if ($certificate === null) {
            http_response_code(404);
            die();
        }

        return $certificate;
    }

    private function download(Spreadsheet $spreadsheet, string $fileName): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    /**
     * Quién actúa, desde dónde y cuándo, para la auditoría.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now()->format('Y-m-d H:i:s'),
        );
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['certificado' => 'required|integer|min:1'])['certificado'];
    }

    private function reader(): RetencionesReader
    {
        return new RetencionesReader(Database::mysqli());
    }

    private function recorder(): CertificadoRetencionRecorder
    {
        return new CertificadoRetencionRecorder(Database::mysqli(), $this->reader());
    }

    private function repository(): CertificadoRetencionRepository
    {
        return new CertificadoRetencionRepository(Database::connection(), Identity::users());
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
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
