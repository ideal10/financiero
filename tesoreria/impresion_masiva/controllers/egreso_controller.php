<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/egreso_model.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    class egresoController extends egresoModel {
        /* crear */
        public function get() {
            if (!empty($_SESSION)) {
                $params = [
                    "consecutivoIni" => $_POST["consecutivoIni"],
                    "consecutivoFin" => $_POST["consecutivoFinal"],
                    "fechaIni" => $_POST["fechaInicial"],
                    "fechaFin" => $_POST["fechaFinal"],
                    "beneficiario" => $_POST["beneficiario"]
                ];
                $data = $this->get_egresos($params);
                $arrResponse = [
                   "egresos" => $data
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }
    }

    if($_POST){
        $obj = new egresoController();
        $accion = $_POST["action"];
        
        if ($accion == "get") {
            $obj->get();
        } 
    }
?>