<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contratacion;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Storage\Branding;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contratacion\ReporteContratos\InvalidReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratosQuery;
use Modules\Contratacion\Seguimiento\ContratoSeguido;
use Modules\Contratacion\Seguimiento\ContratosSearch;
use Modules\Contratacion\Seguimiento\InvalidNovedad;
use Modules\Contratacion\Seguimiento\ReporteSeguimiento;
use Modules\Contratacion\Seguimiento\ReporteSeguimientoPdf;
use Modules\Contratacion\Seguimiento\ReporteSeguimientoSpreadsheet;
use Modules\Contratacion\Seguimiento\ReportesQuery;
use Modules\Contratacion\Seguimiento\TipoReporte;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

/**
 * Lo que comparten las pantallas del módulo Contratación: la sesión, los
 * permisos, las listas de los filtros, los archivos y las respuestas. La
 * lógica está en Modules\Contratacion\Seguimiento (docs/es/contratacion/seguimiento.md).
 */
abstract class ContratacionController extends Controller
{
    /** La opción del menú, que lleva los permisos. */
    protected const string OPCION = '';

    protected const string MODULO = '/principal/modulo/contratacion';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.static::OPCION);
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $acciones
     * @param  array<string, mixed>  $pantalla
     */
    protected function pagina(string $titulo, string $js, array $acciones, array $pantalla): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $titulo,
            'js' => 'Contratacion/'.$js,
            'acciones' => $acciones,
            'menu_option' => static::OPCION,
            'pantalla' => $pantalla,
        ], true);
    }

    /**
     * Las listas de los filtros: las del Reporte de contratos y las alertas del seguimiento.
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    protected function listas(): array
    {
        $opciones = array_intersect_key((new ReporteContratosQuery(Database::connection()))->opciones(), array_flip(['tipo', 'modalidad', 'supervisor', 'dependencia']));

        return array_map(static fn (array $lista): array => array_map(static fn (array $opcion): array => ['value' => $opcion['codigo'], 'label' => $opcion['nombre']], $lista), $opciones)
            + ['alerta' => array_map(static fn (string $nombre): array => ['value' => $nombre, 'label' => $nombre], ContratoSeguido::nombresAlertas())];
    }

    /**
     * El reporte que piden los filtros enviados.
     */
    protected function reporte(TipoReporte $tipo): ReporteSeguimiento
    {
        $nombres = array_map(static fn (array $lista): array => array_column($lista, 'label', 'value'), $this->listas());

        return (new ReportesQuery(Database::connection()))->reporte($tipo, ContratosSearch::fromInput($_POST), $this->ahora('Y-m-d'), $nombres);
    }

    protected function mostrarPdf(ReporteSeguimiento $reporte): never
    {
        date_default_timezone_set('America/Bogota');
        $this->enviarPdf(
            (new ReporteSeguimientoPdf(Issuer::current(Database::mysqli()), $reporte, Branding::logoPath(), $this->usuario(), (string) getRealIP(), $this->ahora('d/m/Y H:i')))->build(),
            $reporte->nombreArchivo('pdf'),
        );
    }

    protected function enviarPdf(ListingPdf $pdf, string $nombre): never
    {
        $pdf->render()->Output($nombre, 'I');
        die();
    }

    protected function descargarExcel(ReporteSeguimiento $reporte): never
    {
        $this->enviarExcel((new ReporteSeguimientoSpreadsheet(Issuer::current(Database::mysqli()), $reporte, $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build(), $reporte->nombreArchivo('xlsx'));
    }

    protected function enviarExcel(Spreadsheet $libro, string $nombre): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$nombre.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @param  Closure(): array<string, mixed>  $accion
     */
    protected function responderCon(Closure $accion, string $fallo): never
    {
        try {
            $respuesta = ['status' => true, ...$accion()];
        } catch (InvalidNovedad $error) {
            $respuesta = ['status' => false, 'msg' => $error->getMessage(), 'campo' => $error->campo];
        } catch (InvalidReporteContratos $error) {
            $respuesta = ['status' => false, 'msg' => $error->detalle()];
        } catch (Throwable $error) {
            error_log('Contratación: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => $fallo];
        }
        $this->responder($respuesta);
    }

    /**
     * @param  array<string, mixed>  $respuesta
     */
    protected function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }

    protected function puede(string $permiso): bool
    {
        return (bool) checkPermiso($permiso, static::OPCION);
    }

    protected function exigir(string $permiso = 'r', bool $json = false): void
    {
        if ($this->puede($permiso)) {
            return;
        }
        if ($json) {
            $this->responder(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    protected function auditoria(): AuditContext
    {
        $opcion = $_SESSION['opciones_permisos'][static::OPCION] ?? [];

        return new AuditContext((int) ($opcion['modulo'] ?? 0), (int) ($opcion['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), $this->ahora('Y-m-d H:i:s'));
    }

    protected function usuario(): string
    {
        return (string) ($_SESSION['nickusu'] ?? '');
    }

    protected function ahora(string $formato): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($formato);
    }

    protected static function texto(string $campo): string
    {
        return is_scalar($_POST[$campo] ?? null) ? trim((string) $_POST[$campo]) : '';
    }
}
