<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina;

use App\Audit\AuditContext;
use App\Http\Controllers\Controller;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\GestionHumana\Descuento\InvalidDescuento;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Novedad\InvalidNovedad;
use Modules\GestionHumana\Preliquidacion\InvalidPreliquidacion;
use Modules\GestionHumana\Retencion\InvalidRetencion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

/**
 * Lo común de las pantallas del menú de nómina hechas con el stylebook. Todas usan el permiso
 * del menú: r para buscar y ver, w para crear, u para editar, d para activar e inactivar.
 */
abstract class NominaController extends Controller
{
    /** La opción del menú, con sus permisos. */
    protected const string OPCION = 'gestion-humana/procesos/nomina/menu';

    protected const string MODULO = URL.'/principal/modulo/gestion-humana';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPCION);
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    /**
     * @param  string  $script  desde assets/js/GestionHumana/Procesos/Nomina/
     * @param  array<string, mixed>  $pantalla
     */
    protected function pagina(string $permiso, string $script, string $titulo, Toolbar $barra, array $pantalla = []): void
    {
        if (!checkPermiso($permiso, self::OPCION)) {
            header("location: ".URL);
            die();
        }
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $titulo,
            'js' => "GestionHumana/Procesos/Nomina/$script.js",
            'acciones' => $barra->toArray(),
            'menu_option' => self::OPCION,
            'pantalla' => $pantalla + ['titulo' => $titulo],
        ], true);
    }

    protected function barra(): Toolbar
    {
        return new Toolbar(URL.'/gestion-humana/procesos/nomina/');
    }

    /** @param  callable(): array<string, mixed>  $accion  lo que se responde si sale bien */
    protected function intentar(callable $accion): never
    {
        try {
            $respuesta = ["status" => true] + $accion();
        } catch (InvalidDescuento | InvalidLiquidacion | InvalidNovedad | InvalidPreliquidacion | InvalidRetencion $e) {
            $respuesta = ["status" => false,"msg" => $e->getMessage(),"campo" => $e->campo];
        } catch (SinVariablesGenerales $e) {
            $respuesta = ["status" => false,"msg" => $e->getMessage(),"campo" => "mes"];
        } catch (InvalidComprobanteWrite | InvalidRetencionPago $e) {
            $respuesta = ["status" => false,"msg" => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Nómina: '.$e->getMessage().' en '.$e->getFile().':'.$e->getLine());
            $respuesta = ["status" => false,"msg" => "Ha ocurrido un error y no se guardó nada. Inténtelo de nuevo."];
        }
        $this->responder($respuesta);
    }

    protected function exigirPermiso(string $permiso): void
    {
        if (!checkPermiso($permiso, self::OPCION)) {
            $this->responder(["status" => false,"msg" => "No tiene permiso para esta acción."]);
        }
    }

    protected function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** También la usa el Reporte de nómina. */
    public static function descargar(Spreadsheet $libro, string $nombre): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$nombre.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    protected function ahora(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    protected function entero(string $campo): int
    {
        return (int) $this->texto($campo);
    }

    protected function texto(string $campo): string
    {
        return is_scalar($_POST[$campo] ?? null) ? trim((string) $_POST[$campo]) : '';
    }

    protected function auditoria(): AuditContext
    {
        $opcion = $_SESSION['opciones_permisos'][self::OPCION] ?? [];

        return new AuditContext((int) ($opcion['modulo'] ?? 0), (int) ($opcion['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), $this->ahora()->format('Y-m-d H:i:s'));
    }
}
