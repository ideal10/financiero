<?php

namespace App\Http\Controllers\Informes;

use App\Audit\AuditContext;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * What the controllers of the Informes screens share: a menu option whose
 * route is an index, and the screens under it, which run with its permissions.
 * The class (or its area's trait) brings:
 *
 * - OPTION: the menu option's route;
 * - LEGACY_OPTION: its former path, for the databases whose menu has not been
 *   synchronized;
 * - BASE_URL: the index, from the root.
 *
 * How they are drawn: PantallaInformeStylebook.
 */
trait PantallaInforme
{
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
        } catch (DomainException $e) {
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
