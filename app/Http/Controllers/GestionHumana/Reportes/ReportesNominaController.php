<?php

namespace App\Http\Controllers\GestionHumana\Reportes;

use App\Http\Controllers\Controller;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Pagos\DocumentoPago;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Planillas\DocumentoPlanilla;
use DateTimeImmutable;
use DateTimeZone;

class ReportesNominaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/reportes/reportes-nomina');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function index()
    {
        if (checkPermiso("r", "gestion-humana/reportes/reportes-nomina")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/reportes/reportes-nomina"],
            ];
            $data['titulo_pagina'] = "Reporte de nómina";
            $data['js'] = "/GestionHumana/Reportes/reportes_nomina.js";
            $this->view->getView($this, "reporte-nomina", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /** El de un pago (POST tipo 1) o el de una planilla. */
    public function excel(string $id = '')
    {
        NominaController::descargar(
            $this->documento((int) $id)->excel((new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i')),
            ($this->esPago() ? 'liquidacion_' : 'planilla_').(int) $id.'.xlsx',
        );
    }

    /** El de un pago (POST tipo 1) o el de una planilla. */
    public function pdf(string $id = '')
    {
        $this->documento((int) $id)->pdf((string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        die();
    }

    /** Sin permiso, o si no existe, vuelve al inicio. */
    private function documento(int $id): DocumentoPago|DocumentoPlanilla
    {
        $documento = checkPermiso("r", "gestion-humana/reportes/reportes-nomina") ? ($this->esPago() ? DocumentoPago::de($id) : DocumentoPlanilla::de($id)) : null;
        if ($documento === null) {
            header("location: ".URL);
            die();
        }

        return $documento;
    }

    private function esPago(): bool
    {
        return intval($_POST['tipo'] ?? 0) === 1;
    }

    public function getBuscar()
    {
        if (checkPermiso("r", "gestion-humana/reportes/reportes-nomina")) {
            if ($_POST) {
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $request = $this->model->selectLiquidaciones($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strCodigo);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}
