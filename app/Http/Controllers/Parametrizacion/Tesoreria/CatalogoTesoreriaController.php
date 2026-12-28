<?php

namespace App\Http\Controllers\Parametrizacion\Tesoreria;

use App\Audit\AuditContext;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Lo que comparten Medios de Pago y Cuentas Bancarias (Parametrización >
 * Tesorería): permisos, botones de cada página, respuestas y auditoría.
 */
abstract class CatalogoTesoreriaController extends Controller
{
    /** La opción de menú de la que toma los permisos. */
    protected const string OPTION = '';

    /** Su ruta anterior, para las bases que no han sincronizado el menú. */
    protected const string LEGACY_OPTION = '';

    protected const string BASE_URL = '';

    protected const string TITLE = '';

    /** La carpeta de las vistas, dentro de Vistas/Parametrizacion/Tesoreria/. */
    protected const string VIEWS = '';

    /** El archivo de Vue, dentro de assets/js/Parametrizacion/Tesoreria/. */
    protected const string SCRIPT = '';

    /** Tipos de página que lee el Vue (assets/js/Tesoreria/pantalla_comun.js). */
    private const array PAGES = ['crear' => 1, 'ver' => 2, 'buscar' => 3, 'editar' => 4];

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
     * GET idcta (opcional): el que se marca al volver; filtro (opcional): el
     * texto con que empieza la búsqueda.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', ['marcado' => self::query('idcta'), 'filtro' => self::query('filtro'), 'botones' => [
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $this->render('crear', ['codigo' => '', 'botones' => [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => $this->can('r'), 'url' => URL.static::BASE_URL.'buscar'],
            'atras' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
        ]]);
    }

    public function ver(string $codigo): void
    {
        $this->requirePermission('r');

        $code = self::code($codigo);
        $this->render('ver', ['codigo' => $code, 'consecutivo' => $code, 'editable' => $this->can('u'), 'eliminable' => $this->can('d'), 'botones' => [
            'buscar' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'atras' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar?idcta='.$code],
        ]]);
    }

    /**
     * Quien no puede editar va a Ver.
     */
    public function editar(string $codigo): void
    {
        $code = self::code($codigo);
        if (! $this->can('u') && $this->can('r')) {
            header('location: '.URL.static::BASE_URL.'ver/'.$code);
            die();
        }
        $this->requirePermission('u');

        $this->render('editar', ['codigo' => $code, 'botones' => [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'atras' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'ver/'.$code],
        ]]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $page, array $data): void
    {
        $data['botones'] += [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => URL.static::BASE_URL.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/para-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.$page.(($data['codigo'] ?? '') === '' ? '' : '/'.$data['codigo'])],
        ];
        $this->view->getView($this, 'Parametrizacion/Tesoreria/'.static::VIEWS.'/'.$page, [
            'titulo_pagina' => static::TITLE,
            'nombre_tipo_pagina' => ucfirst($page),
            'tipo_pagina' => self::PAGES[$page],
            'modulo' => 'para',
            'cargando' => true,
            'vue' => true,
            'js' => 'Parametrizacion/Tesoreria/'.static::SCRIPT,
        ] + $data, true);
    }

    /**
     * @param  list<Anomalia>  $anomalias
     * @return array{errores: list<string>, avisos: list<string>}
     */
    protected static function warnings(array $anomalias): array
    {
        $messages = static fn (bool $isError): array => array_values(array_map(
            static fn (Anomalia $anomalia): string => $anomalia->mensaje,
            array_filter($anomalias, static fn (Anomalia $anomalia): bool => $anomalia->isError === $isError),
        ));

        return ['errores' => $messages(true), 'avisos' => $messages(false)];
    }

    protected function download(Spreadsheet $spreadsheet, string $fileName): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * Quién actúa, desde dónde y cuándo, con la opción de menú de la pantalla.
     */
    protected function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::option()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            self::now()->format('Y-m-d H:i:s'),
        );
    }

    protected static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    /**
     * Un código de la URL: letras y cifras, hasta lo que cabe en `tesobancosctas.cuenta`.
     */
    private static function code(string $code): string
    {
        return preg_match('/^[A-Za-z0-9]{1,20}$/D', $code) === 1 ? $code : '';
    }

    protected static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private static function query(string $key): string
    {
        return is_scalar($_GET[$key] ?? null) ? mb_substr((string) $_GET[$key], 0, 200) : '';
    }

    private static function option(): string
    {
        return isset($_SESSION['opciones_permisos'][static::OPTION]) ? static::OPTION : static::LEGACY_OPTION;
    }

    protected function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, self::option());
    }

    /**
     * Las búsquedas del formulario sirven a quien crea o a quien edita.
     */
    protected function requireForm(): void
    {
        if (! $this->can('w')) {
            $this->requirePermission('u', json: true);
        }
    }

    protected function requirePermission(string $permission, bool $json = false): void
    {
        if ($this->can($permission)) {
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
