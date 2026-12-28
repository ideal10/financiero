<?php

namespace App\Http\Controllers\Tesoreria\Recursos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tesoreria\ConsultaConceptoContable;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNota;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaCatalog;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaForm;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaRecorder;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaRepository;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaSpreadsheet;
use Modules\Tesoreria\CodigoNotaBancaria\InvalidCodigoNota;
use Modules\Tesoreria\NotaBancaria\LineaNotaBancaria;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;
use Modules\Tesoreria\RubroIngreso\BusquedaRubroIngreso;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recursos > Notas Bancarias: los códigos de lo que cobra o abona
 * el banco, con los que se hacen las Notas DB y CR. Buscar, crear, ver,
 * editar, activar y exportar. Reemplaza teso-notasBancarias*.php (estaba en
 * Parametrización) y teso-*gastosbancarios.php. La lógica está en
 * Modules\Tesoreria\CodigoNotaBancaria; ver
 * docs/es/tesoreria/codigos-notas-bancarias.md.
 */
class CodigosNotasBancariasController extends Controller
{
    use ConsultaConceptoContable;

    /** La opción de menú de la que toma los permisos. */
    private const string OPTION = 'tesoreria/recursos/notas-bancarias/buscar';

    /** Su ruta anterior, para las bases que no han sincronizado el menú. */
    private const string LEGACY_OPTION = 'teso-notasBancariasBuscar';

    private const string BASE_URL = '/tesoreria/recursos/notas-bancarias/';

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
    }

    /**
     * Si el usuario puede abrir un código desde otra pantalla. Va después de
     * checkPermiso(), que carga los permisos en la sesión.
     */
    public static function canOpen(): bool
    {
        return (bool) ($_SESSION['opciones_permisos'][self::option()]['r'] ?? false);
    }

    /**
     * GET idcta (opcional): el código que se marca al volver; filtro (opcional):
     * el texto con que empieza la búsqueda.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', 'Buscar', 3, ['marcado' => self::query('idcta'), 'filtro' => self::query('filtro'), 'botones' => [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => URL.self::BASE_URL.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['codigo' => '', 'botones' => [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => $this->can('r'), 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
        ]]);
    }

    /**
     * El código: con qué se contabiliza, a qué rubro va y dónde se ha usado.
     */
    public function ver(string $codigo): void
    {
        $this->requirePermission('r');

        $code = self::code($codigo);
        $this->render('ver', 'Ver', 2, ['codigo' => $code, 'consecutivo' => $code, 'editable' => $this->can('u'), 'botones' => [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => URL.self::BASE_URL.'crear'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$code],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar?idcta='.$code],
        ]]);
    }

    /**
     * Quien no puede editar va a Ver.
     */
    public function editar(string $codigo): void
    {
        $code = self::code($codigo);
        if (! $this->can('u') && $this->can('r')) {
            header('location: '.URL.self::BASE_URL.'ver/'.$code);
            die();
        }
        $this->requirePermission('u');

        $this->render('editar', 'Editar', 4, ['codigo' => $code, 'botones' => [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'editar/'.$code],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$code],
        ]]);
    }

    /**
     * POST: toda la lista, con lo que está mal en cada uno; la pantalla la filtra.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(), 'puede_escribir' => $this->can('u')]);
    }

    /**
     * Las listas del formulario, el código que tomará Crear, los años desde los
     * que puede regir y con qué sección, medio y vigencia queda el ingreso en
     * el presupuesto.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        try {
            $next = $this->repository()->nextCode();
        } catch (InvalidCodigoNota) {
            $next = '';
        }
        $this->respond([
            'status' => true,
            'conceptos' => $this->catalog()->concepts(),
            'programacion' => $this->programacionContable(['GB']),
            'clasificadores' => RetencionPagoCatalog::CLASSIFIERS,
            'siguiente' => $next,
            'vigencias' => CodigoNotaForm::years((int) self::now()->format('Y')),
            'vigencia' => self::now()->format('Y'),
            'presupuesto' => ['dependencia' => LineaNotaBancaria::BUDGET_SECTION, 'medio_pago' => LineaNotaBancaria::BUDGET_MEDIUM, 'vigencia_gasto' => LineaNotaBancaria::BUDGET_EXPENSE_VALIDITY],
        ]);
    }

    /**
     * POST codigo: el código con lo que rige hoy, su historia, su uso y sus vecinos.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $code = $repository->find(self::text('codigo'));
        if ($code === null) {
            $this->respond(['status' => false, 'msg' => 'El código no existe.']);
        }

        $catalog = $this->catalog();
        $accounts = $catalog->accountsOf($code->settings->concept ?? '', self::today());
        $this->respond([
            'status' => true,
            'codigo' => [
                'code' => $code->code,
                'name' => $code->name,
                'type' => $code->type->value,
                'type_label' => $code->type->label(),
                'active' => $code->isActive,
                'settings' => $code->settings === null ? null : $catalog->describe($code->settings),
                'used' => $repository->isUsed($code->code),
                'centers_without_account' => array_values(array_filter($catalog->costCenters(), static fn (array $center): bool => $accounts[$center['code']] === '')),
            ],
            'historia' => $repository->history($code),
            'usos' => $repository->uses($code->code),
            'vecinos' => $repository->neighbors($code->code),
            'advertencias' => $this->warnings($code),
        ]);
    }

    /**
     * POST texto, los filtros, page y con_filtros: los rubros de ingresos de la
     * vigencia (BusquedaRubroIngreso::buscar()).
     */
    public function getRubros(): void
    {
        $this->requireForm();

        $this->respond(['status' => true, ...(new BusquedaRubroIngreso(Database::connection(), self::now()->format('Y')))->buscar($_POST)]);
    }

    /**
     * POST codigo: la cuenta del rubro elegido, con su clasificador.
     */
    public function getCuenta(): void
    {
        $this->requireForm();

        $catalog = $this->catalog()->shared;
        $account = $catalog->incomeAccount(self::text('codigo'));
        if ($account === null || ! $account['selectable']) {
            $this->respond(['status' => false, 'msg' => 'La cuenta presupuestal no es una cuenta de ingresos seleccionada de detalle.']);
        }
        $this->respond(['status' => true, 'cuenta' => ['code' => $account['code'], 'name' => $account['name']], 'clasificador' => $catalog->classifierOf($account['code']) ?? '']);
    }

    /**
     * POST codigo: la fuente del rubro elegido.
     */
    public function getFuente(): void
    {
        $this->requireForm();

        $source = $this->catalog()->shared->source(self::text('codigo'));
        $this->respond($source === null ? ['status' => false, 'msg' => 'La fuente del rubro no existe en el catálogo de fuentes.'] : ['status' => true, 'fuente' => $source]);
    }

    /**
     * POST clasificador y buscar.
     */
    public function getClasificadoras(): void
    {
        $this->requireForm();

        $this->respond(['status' => true, 'data' => $this->catalog()->shared->classifierAccounts(self::text('clasificador'), self::text('buscar'))]);
    }

    /**
     * POST el formulario (ver CodigoNotaForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $code = $this->recorder()->create($this->form(), $this->audit());
        } catch (InvalidCodigoNota $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el código {$code}.", 'codigo' => $code]);
    }

    /**
     * POST codigo y el formulario.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $code = self::text('codigo');

        try {
            $this->recorder()->update($code, $this->form(), $this->audit());
        } catch (InvalidCodigoNota $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizado el código {$code}.", 'codigo' => $code]);
    }

    /**
     * POST codigo, estado (S o N).
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('u', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|string|max:4', 'estado' => 'required|in:S,N']);

        try {
            $this->recorder()->setActive((string) $input['codigo'], $input['estado'] === 'S', $this->audit());
        } catch (InvalidCodigoNota $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Estado actualizado.']);
    }

    /**
     * POST texto, situacion y anomalia (FiltroListado): lo que se ve en Buscar.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = FiltroListado::fromInput($_POST);
        $spreadsheet = (new CodigoNotaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            self::now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.CodigoNotaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @throws InvalidCodigoNota
     */
    private function form(): CodigoNotaForm
    {
        return CodigoNotaForm::fromInput($_POST, (int) self::now()->format('Y'));
    }

    /**
     * @return array{errores: list<string>, avisos: list<string>}
     */
    private function warnings(CodigoNota $code): array
    {
        $anomalias = $this->catalog()->diagnose($code, self::today());
        $messages = static fn (bool $isError): array => array_values(array_map(
            static fn (Anomalia $anomalia): string => $anomalia->mensaje,
            array_filter($anomalias, static fn (Anomalia $anomalia): bool => $anomalia->isError === $isError),
        ));

        return ['errores' => $messages(true), 'avisos' => $messages(false)];
    }

    /**
     * Quién actúa, desde dónde y cuándo, con la opción de menú de la pantalla.
     */
    private function audit(): AuditContext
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $this->view->getView($this, 'Tesoreria/Recursos/NotasBancarias/'.$view, [
            'titulo_pagina' => 'Notas bancarias',
            'nombre_tipo_pagina' => $pageName,
            'tipo_pagina' => $pageType,
            'modulo' => 'teso',
            'cargando' => true,
            'vue' => true,
            'js' => 'Tesoreria/Recursos/codigos_notas_bancarias.js',
        ] + $data, true);
    }

    private function recorder(): CodigoNotaRecorder
    {
        return new CodigoNotaRecorder(Database::connection(), $this->repository(), $this->catalog());
    }

    private function repository(): CodigoNotaRepository
    {
        return new CodigoNotaRepository(Database::connection(), $this->catalog(), self::today());
    }

    private function catalog(): CodigoNotaCatalog
    {
        return new CodigoNotaCatalog(Database::connection());
    }

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private static function today(): string
    {
        return self::now()->format('Y-m-d');
    }

    /**
     * Un código de la URL: hasta cuatro letras o cifras, lo que cabe en la columna.
     */
    private static function code(string $code): string
    {
        return preg_match('/^[A-Za-z0-9]{1,4}$/', $code) === 1 ? $code : '';
    }

    private static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private static function query(string $key): string
    {
        return is_scalar($_GET[$key] ?? null) ? mb_substr((string) $_GET[$key], 0, 200) : '';
    }

    private static function option(): string
    {
        return isset($_SESSION['opciones_permisos'][self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
    }

    private function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, self::option());
    }

    /**
     * Las búsquedas del formulario sirven a quien crea o a quien edita.
     */
    private function requireForm(): void
    {
        if (! $this->can('w')) {
            $this->requirePermission('u', json: true);
        }
    }

    private function requirePermission(string $permission, bool $json = false): void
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
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
