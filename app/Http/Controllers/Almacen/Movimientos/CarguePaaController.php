<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Almacen\Adquisiciones\CarguePaaReader;
use Modules\Almacen\Adquisiciones\CarguePaaValidator;
use Modules\Almacen\Adquisiciones\InvalidCarguePaa;
use Modules\Almacen\Adquisiciones\LineaPaa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaRecorder;
use Modules\Almacen\Adquisiciones\PlantillaPaaSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Almacén > Movimientos > Plan anual de adquisiciones > Cargue masivo:
 * reads a plan file, lets the user correct its lines on the screen and
 * saves them. Replaces plan-carguePaa.php and plan-formatoPaa.php, which
 * were deleted. The logic lives in Modules\Almacen\Adquisiciones; this
 * controller only reads the request and answers.
 */
class CarguePaaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'almacen/movimientos/plan-adquisiciones/cargue';

    /**
     * The option the former screen was opened from: a role that was granted
     * it keeps its access until the new option is granted to it.
     */
    private const string LEGACY_OPTION = 'plan-menuPlanAnualAdquisiciones';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION['cedulausu'])) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.'/almacen/movimientos/plan-adquisiciones/buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/inve-principal'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            'atras' => ['mostrar' => true, 'url' => URL.'/'.self::LEGACY_OPTION],
        ];
        $data['titulo_pagina'] = 'Cargue masivo del plan anual de adquisiciones';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['modulo'] = 'inve';
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Almacen/Movimientos/cargue_paa.js';
        $this->view->getView($this, 'Almacen/Movimientos/PlanAdquisiciones/cargue', $data, true);
    }

    /**
     * The open years and the catalogs the lines are corrected with.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'fecha' => $this->now()->format('Y-m-d'),
            'vigencias' => $catalog->fiscalYears(),
            'modalidades' => $catalog->methods(),
            'fuentes' => $catalog->sources(),
            'estados' => LineaPaa::FUTURE_STATUSES,
        ]);
    }

    /**
     * An empty template: `oficial`, or the system's for anything else.
     */
    public function plantilla(string $tipo): void
    {
        $this->requirePermission('w');

        $template = new PlantillaPaaSpreadsheet($this->catalog()->methods(), $this->catalog()->sources());
        $isOfficial = $tipo === 'oficial';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.($isOfficial ? PlantillaPaaSpreadsheet::OFFICIAL_FILE : PlantillaPaaSpreadsheet::SYSTEM_FILE).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($isOfficial ? $template->official() : $template->system(), 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST vigencia and archivo: the file's lines, each with what is wrong
     * with it. Nothing is saved.
     */
    public function leer(): void
    {
        $this->requirePermission('w', json: true);

        $file = $_FILES['archivo'] ?? null;
        if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || ! in_array(strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)), ['xls', 'xlsx'], true)) {
            $this->respond(['status' => false, 'msg' => 'Suba el plan en un archivo de Excel (.xls o .xlsx).']);
        }

        $catalog = $this->catalog();
        try {
            $spreadsheet = IOFactory::load((string) $file['tmp_name'], 0, [IOFactory::READER_XLS, IOFactory::READER_XLSX]);
        } catch (Throwable) {
            $this->respond(['status' => false, 'msg' => 'No fue posible leer el archivo. Verifique que sea un libro de Excel y que no tenga contraseña.']);
        }
        try {
            $result = (new CarguePaaReader($catalog->methods(), $catalog->sources()))->read($spreadsheet);
        } catch (InvalidCarguePaa $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $validator = $catalog->validator($result['lines'], $this->text('vigencia'));
        $this->respond([
            'status' => true,
            'lineas' => array_map(fn (LineaPaa $line): array => [
                ...$line->toArray(),
                'excluded' => $validator->existingNumber($line) !== null,
                ...$this->review($validator, $line),
            ], $result['lines']),
            'necesidades' => $result['additionalNeeds'],
        ]);
    }

    /**
     * POST vigencia and lineas (JSON): what is wrong with each corrected
     * line, by its row, and its codes without the repeated ones.
     */
    public function validar(): void
    {
        $this->requirePermission('w', json: true);

        $lines = $this->lines();
        $validator = $this->catalog()->validator($lines, $this->text('vigencia'));
        $this->respond([
            'status' => true,
            'lineas' => array_map(fn (LineaPaa $line): array => ['row' => $line->row, 'codes' => $line->toArray()['codes'], ...$this->review($validator, $line)], $lines),
        ]);
    }

    /**
     * POST vigencia, fecha, archivo (its name) and lineas (JSON, every line
     * of the file).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $saved = (new PaaRecorder($connection, new PaaCatalog($connection)))->create(
                $this->lines(),
                $this->text('vigencia'),
                $this->text('fecha'),
                $this->text('archivo'),
                (string) $_SESSION['cedulausu'],
                $this->audit(),
            );
        } catch (InvalidCarguePaa $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond([
            'status' => true,
            'msg' => $saved['count'] === 1 ? "Se cargó el PAA {$saved['first']}." : "Se cargaron {$saved['count']} líneas, del PAA {$saved['first']} al {$saved['last']}.",
        ]);
    }

    /**
     * @return array{errors: object, warning: string, existing_number: string}
     */
    private function review(CarguePaaValidator $validator, LineaPaa $line): array
    {
        return [
            'errors' => (object) $validator->errors($line),
            'warning' => $validator->warning($line),
            'existing_number' => (string) $validator->existingNumber($line),
        ];
    }

    /**
     * @return list<LineaPaa>
     */
    private function lines(): array
    {
        $rows = json_decode($this->text('lineas'), true);

        return array_map(LineaPaa::fromInput(...), array_slice(array_values(array_filter(is_array($rows) ? $rows : [], is_array(...))), 0, CarguePaaReader::MAX_LINES));
    }

    private function catalog(): PaaCatalog
    {
        return new PaaCatalog(Database::mysqli());
    }

    /**
     * Who acts, from where and when, under this screen's menu option.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now()->format('Y-m-d H:i:s'),
        );
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    /**
     * The option this screen's permissions are read from.
     */
    private function option(): string
    {
        $permissions = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return empty($permissions['r']) && empty($permissions['w']) ? self::LEGACY_OPTION : self::OPTION;
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->option())) {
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
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }
}
