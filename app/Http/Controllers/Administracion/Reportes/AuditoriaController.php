<?php

namespace App\Http\Controllers\Administracion\Reportes;

use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
use App\Pagination;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Administracion\Auditoria\AuditoriaPdf;
use Modules\Administracion\Auditoria\AuditoriaRepository;
use Modules\Administracion\Auditoria\AuditoriaSearch;
use Modules\Administracion\Auditoria\AuditoriaSpreadsheet;
use Modules\Administracion\Auditoria\GraficasAuditoria;
use Modules\Administracion\Auditoria\HistorialRegistro;
use Modules\Administracion\Auditoria\IndicadoresActividad;
use Modules\Administracion\Auditoria\OperacionRegistro;
use Modules\Administracion\Auditoria\RegistroAuditoria;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Administración > Reportes > Auditoría: las acciones registradas, su
 * detalle, y el PDF y el Excel, con las gráficas y los indicadores. La lógica
 * está en Modules\Administracion\Auditoria. Guía: docs/es/administracion/auditoria.md.
 */
class AuditoriaController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'administracion/reportes/auditoria';

    private const string TITLE = 'Reporte Auditoria';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:administracion/reportes/auditoria');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function index(): void
    {
        $this->requirePermission();

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => self::TITLE,
            'js' => 'Administracion/Reportes/auditoria.js',
            'acciones' => (new Toolbar(URL.'/'.self::OPTION))->action('duplicate')->menu('export', ['excel', 'pdf'])->toArray(),
            'pantalla' => ['titulo' => self::TITLE],
        ], true);
    }

    /**
     * POST: las listas de los filtros.
     */
    public function getOpciones(): void
    {
        $this->requirePermission(json: true);

        $repository = $this->repository();
        $this->respond([
            'status' => true,
            'modulos' => $repository->modules(),
            'acciones' => AuditoriaSearch::actions(),
            'funciones' => $repository->functions(null),
        ]);
    }


    public function getFunciones(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'funciones' => $this->repository()->functions(AuditoriaSearch::fromInput($_POST)->moduleId)]);
    }


    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $search = AuditoriaSearch::fromInput($_POST);
        $repository = $this->repository();
        $summary = $repository->summary($search);
        $this->respond([
            'status' => true,
            'resumen' => $summary->toArray(),
            'data' => array_map(static fn (RegistroAuditoria $record): array => $record->toArray(), $repository->search($search)),
            ...(new Pagination($summary->total, $search->page, $search->perPage))->toArray(),
        ]);
    }


    public function getGraficas(): void
    {
        $this->requirePermission(json: true);

        $search = AuditoriaSearch::fromInput($_POST);
        $repository = $this->repository();
        $this->respond([
            'status' => true,
            ...(new GraficasAuditoria($repository))->of($search),
            'indicadores' => (new IndicadoresActividad($repository))->of($search),
        ]);
    }

    public function getDetalle($id): void
    {
        $this->requirePermission(json: true);

        $found = $this->repository()->find((int) $id);
        if ($found === null) {
            $this->respond(['status' => false, 'msg' => 'El registro no existe.']);
        }
        $this->respond([
            'status' => true,
            'registro' => $found['registro']->toArray(),
            'detalle' => $found['detalle']->toArray(),
        ]);
    }

    public function getHistorial($id): void
    {
        $this->requirePermission(json: true);

        $operations = $this->repository()->sameReference((int) $id);
        $current = array_find($operations, static fn (OperacionRegistro $operation): bool => $operation->record->id === (int) $id);
        if ($current === null) {
            $this->respond(['status' => false, 'msg' => 'El registro no existe.']);
        }
        $this->respond(['status' => true, ...HistorialRegistro::of($current, $operations)->toArray()]);
    }


    public function pdf(): void
    {
        $this->requirePermission();

        $search = $this->wholeSearch();
        $repository = $this->repository();
        $summary = $repository->summary($search);

        date_default_timezone_set('America/Bogota');
        (new AuditoriaPdf(
            Issuer::current(Database::mysqli()),
            $this->label($search, $repository),
            $summary,
            (new GraficasAuditoria($repository))->of($search),
            (new IndicadoresActividad($repository))->of($search),
            $summary->total > AuditoriaPdf::MAX_RECORDS ? null : $repository->search($search),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now(),
        ))->render()->Output($this->fileName('pdf'), 'I');
        die();
    }

    public function excel(): void
    {
        $this->requirePermission();

        $search = $this->wholeSearch();
        $repository = $this->repository();
        $spreadsheet = (new AuditoriaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $this->label($search, $repository),
            $repository->summary($search),
            (new GraficasAuditoria($repository))->of($search),
            (new IndicadoresActividad($repository))->of($search),
            $repository->search($search),
            $this->now(),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$this->fileName('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->setIncludeCharts(true)->save('php://output');
        die();
    }

    private function label(AuditoriaSearch $search, AuditoriaRepository $repository): string
    {
        return $search->label($repository->moduleName($search->moduleId));
    }

    private function wholeSearch(): AuditoriaSearch
    {
        return AuditoriaSearch::fromInput([...$_POST, 'pagina' => '1', 'por_pagina' => '']);
    }

    private function repository(): AuditoriaRepository
    {
        return new AuditoriaRepository(Database::connection(), Identity::users());
    }


    private function fileName(string $extension): string
    {
        return 'reporte_auditoria_'.(int) (microtime(true) * 1000).'.'.$extension;
    }

    private function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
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
