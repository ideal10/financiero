<?php

namespace App\Http\Controllers\Informes\Presupuesto;

use App\Http\Controllers\Controller;
use Exception;

class AsignacionParametrosIngresoController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-menucuipo');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }


    public function index()
    {
        if (checkPermiso("r", "ccp-menucuipo")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/informes/presupuesto/parametrizacion-de-ingresos-fondos-especiales"],
                "atras" => ["mostrar" => true,"url" => URL."/ccp-menucuipo"],
            ];
            $data['titulo_pagina'] = "Parametrizacion ingresos (Fondos especiales)";
            $data['vue'] = true;
            $data['js'] = "/Informes/Presupuesto/asignacion_parametros_ingreso.js";
            $this->view->getView($this, "Informes/Presupuesto/asignacion-parametros-ingreso", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getBuscar()
    {
        if (checkPermiso("r", "ccp-menucuipo")) {
            $strBuscar = replaceChar(strClean($_POST['buscar']));
            $request = $this->model->selectRubrosIngresos($strBuscar);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function guardar()
    {
        if (checkPermiso("r", "ccp-menucuipo")) {
            $data = json_decode(file_get_contents("php://input"), true);
            if (!empty($data)) {
                try {
                    $this->model->beginTransaction();

                    $this->model->insertDatos($data);
                    $arrResponse = ["status" => true,"msg" => "Datos guardados"];

                    $this->model->commit();
                } catch (Exception $e) {
                    $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo.","error" => $e->getMessage()];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}
