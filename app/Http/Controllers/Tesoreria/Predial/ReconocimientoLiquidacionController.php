<?php

namespace App\Http\Controllers\Tesoreria\Predial;

use App\Http\Controllers\Controller;
use Exception;

class ReconocimientoLiquidacionController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/predial/reconocimiento');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }


    public function reconocimiento()
    {
        if (checkPermiso("r", "tesoreria/predial/reconocimiento")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => checkPermiso("w", "tesoreria/predial/reconocimiento"),"funcion" => "save()"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/predial/reconocimiento"],
            ];

            $data['titulo_pagina'] = "Reconocimiento de liquidaciones predial";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Predial/reconocimiento.js";
            $this->view->getView($this, "Tesoreria/Predial/reconocimiento-liquidacion", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function generar()
    {
        if (checkPermiso("r", "tesoreria/predial/reconocimiento")) {
            if ($_POST) {
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $filtros = [
                    "fecha_inicial" => $strFechaInicial,
                    "fecha_final" => $strFechaFinal,
                ];

                $request = $this->model->selectData($filtros);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function restaurar()
    {
        if (checkPermiso("w", "tesoreria/predial/reconocimiento")) {
            if ($_POST) {
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $filtros = [
                    "fecha_inicial" => $strFechaInicial,
                    "fecha_final" => $strFechaFinal,
                ];

                try {
                    $this->model->beginTransaction();

                    $this->model->deleteDatos([
                        "fecha_inicial" => $strFechaInicial,
                        "fecha_final" => $strFechaFinal,
                    ], (string) $_SESSION['cedulausu']);

                    $arrResponse = ["status" => true,"msg" => "Datos restaurados correctamente."];

                    $this->model->commit();
                } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                    $this->model->rollback();
                    $arrResponse = ["status" => false,"msg" => "No se restauró el reconocimiento: ".$e->getMessage()];
                } catch (Exception $e) {
                    $this->model->rollback();
                    $arrResponse = ["status" => false,"msg" => "No se ha podido restaurar, intente de nuevo.","error" => $e->getMessage()];
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function guardar()
    {
        if (checkPermiso("w", "tesoreria/predial/reconocimiento")) {
            if ($_POST) {
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);

                try {
                    $this->model->beginTransaction();

                    $this->model->insertDatos([
                        "fecha_inicial" => $strFechaInicial,
                        "fecha_final" => $strFechaFinal,
                    ], (string) $_SESSION['cedulausu']);

                    $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente."];

                    $this->model->commit();
                } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                    $this->model->rollback();
                    $arrResponse = ["status" => false,"msg" => "No se guardó el reconocimiento: ".$e->getMessage()];
                } catch (Exception $e) {
                    $this->model->rollback();
                    $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo.","error" => $e->getMessage()];
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

}
