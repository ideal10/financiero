<?php

namespace App\Http\Controllers\Tesoreria\Herramientas;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\FuenteBanco\CambioRelacion;
use Modules\Tesoreria\FuenteBanco\FuenteBancoRecorder;
use Modules\Tesoreria\FuenteBanco\FuenteBancoRepository;
use Modules\Tesoreria\FuenteBanco\FuenteBancoSpreadsheet;
use Modules\Tesoreria\FuenteBanco\InvalidFuenteBanco;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Herramientas > Relación Fuente - Banco: desde qué cuentas
 * bancarias se gira cada fuente. La lógica está en
 * Modules\Tesoreria\FuenteBanco; aquí solo se lee la petición y se responde.
 * Guía: docs/es/tesoreria/relacion-fuente-banco.md.
 */
class FuentesBancosController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/herramientas/fuentes-bancos';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/herramientas/fuentes-bancos');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function index(): void
    {
        $this->requirePermission('r');

        $this->view->getView($this, 'Tesoreria/Herramientas/FuentesBancos/relacion', [
            'titulo_pagina' => 'Relación fuente - banco',
            'nombre_tipo_pagina' => 'Parametrizar',
            'tipo_pagina' => 3,
            'vue' => true,
            'cargando' => true,
            'js' => 'Tesoreria/Herramientas/fuentes_bancos.js',
            'puede_agregar' => (bool) checkPermiso('w', self::OPTION),
            'puede_quitar' => (bool) checkPermiso('d', self::OPTION),
            'botones' => [
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
                'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            ],
        ], true);
    }

    /**
     * POST: las fuentes, las cuentas, la relación y los giros del año.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $year = (int) $this->now()->format('Y');
        $repository = $this->repository();
        $this->respond([
            'status' => true,
            'fuentes' => $repository->sources(),
            'cuentas' => $repository->accounts(),
            'relacion' => $repository->pairs(),
            'giros' => $repository->transfers($year),
            'vigencia' => $year,
        ]);
    }

    /**
     * POST el cambio (ver CambioRelacion::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('r', json: true);

        try {
            $saved = (new FuenteBancoRecorder(Database::mysqli()))->save(
                CambioRelacion::fromInput($_POST),
                (bool) checkPermiso('w', self::OPTION),
                (bool) checkPermiso('d', self::OPTION),
                $this->audit(),
            );
        } catch (InvalidFuenteBanco $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La relación se guardó: {$saved['added']} agregadas y {$saved['removed']} quitadas."]);
    }

    /**
     * POST: toda la relación, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $spreadsheet = (new FuenteBancoSpreadsheet(Issuer::current(Database::mysqli()), $this->repository(), $this->now()->format('d/m/Y H:i'), (string) Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.FuenteBancoSpreadsheet::FILE_NAME.'"');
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

    private function repository(): FuenteBancoRepository
    {
        return new FuenteBancoRepository(Database::connection());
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
