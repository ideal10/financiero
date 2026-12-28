<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Audit\AuditContext;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Exogena\InvalidExogena;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * What the controllers of the exogenous information share: they all run under
 * the permissions of its one menu option.
 */
trait PantallaExogena
{
    /** The menu option, which is also the index of the screens. */
    private const string OPTION = 'informes/contabilidad/informacion-exogena';

    /** Its former path, for the databases whose menu has not been synchronized. */
    private const string LEGACY_OPTION = 'cont-parametrosexogena';

    private const string BASE_URL = '/informes/contabilidad/informacion-exogena';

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
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $title, string $pageName, int $pageType, array $data): void
    {
        $data['botones'] += ['ventana' => ['mostrar' => true, 'url' => URL.'/info-principal.php']];
        $this->view->getView($this, 'Informes/Contabilidad/Exogena/'.$view, $data + [
            'titulo_pagina' => $title,
            'nombre_tipo_pagina' => $pageName,
            'tipo_pagina' => $pageType,
            'modulo' => 'info',
            'cargando' => true,
            'vue' => true,
        ], true);
    }

    /**
     * The buttons of Buscar, Crear and Ver of a list under $path.
     *
     * @return array<string, array<string, mixed>>
     */
    private function buttons(string $path, string $page, string $id = ''): array
    {
        $url = URL.self::BASE_URL."/{$path}/";
        $shown = static fn (string $target): array => ['mostrar' => true, 'url' => $target];

        return [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => $url.'crear'],
            'guardar' => ['mostrar' => $page === 'crear' || ($page === 'ver' && $this->can('u')), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => $page !== 'buscar' && $this->can('r'), 'url' => $url.'buscar'],
            'duplicar_ventana' => $shown($url.$page.($id === '' ? '' : '/'.rawurlencode($id))),
            'atras' => $shown($page === 'buscar' ? URL.self::BASE_URL : $url.'buscar'.($id === '' ? '' : '?idcta='.rawurlencode($id))),
        ];
    }

    /**
     * What Buscar needs to mark the record one comes back from.
     *
     * @return array{marcado: string, filtro: string}
     */
    private static function listState(): array
    {
        $query = static fn (string $key): string => is_scalar($_GET[$key] ?? null) ? mb_substr((string) $_GET[$key], 0, 200) : '';

        return ['marcado' => $query('idcta'), 'filtro' => $query('filtro')];
    }

    /**
     * Runs a save and answers with its message, or with why it was refused.
     *
     * @param  callable(): array<string, mixed>  $save  returns the answer
     */
    private function save(callable $save): never
    {
        try {
            $response = $save();
        } catch (InvalidExogena $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true] + $response);
    }

    /**
     * Who acts, from where and when, with the screens' menu option.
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

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function download(Spreadsheet $spreadsheet, string $fileName): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private static function option(): string
    {
        return isset($_SESSION['opciones_permisos'][self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
    }

    private function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, self::option());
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
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }
}
