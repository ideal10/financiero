<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/KardexNoContableModel.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    class KardexNoContableController extends KardexNoContableModel{
        public function getInitialData() {
            if(!empty($_SESSION)){
                $arrResponse = [
                    "bodegas" => $this->getAllBodegas(),
                ];  
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearchArticulo() {
            if(!empty($_SESSION)){
                $cod_articulo = trim(strClean(replaceChar($_POST["cod_articulo"])));
                $request = $this->getNameArticulo($cod_articulo);
                
                if ($request["status"]) {
                    $arrResponse = [
                        "status" => true,
                        "nombre" => $request["nombre"]
                    ];  
                } else {
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Codigo de articulo no encontrado!"
                    ];  
                }
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function dataKardex() {
            if(!empty($_SESSION)) {
                $form = [
                    "bodega_id" => (string) $_POST["bodega_id"],
                    "fecha_ini" => $_POST["fecha_ini"] != "" ? trim(strClean(replaceChar($_POST["fecha_ini"]))) : "",
                    "fecha_fin" => $_POST["fecha_fin"] != "" ? trim(strClean(replaceChar($_POST["fecha_fin"]))) : "",
                    "cod_articulo" => $_POST["cod_articulo"] != "" ? trim(strClean(replaceChar($_POST["cod_articulo"]))) : "",
                ];

                $request = $this->getDataKardexNoContable($form);
                $arrResponse = [
                    "kardex" => $request
                ];  

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new KardexNoContableController();
        if ($_POST["action"] == "getDataCreate") {
            $obj->getInitialData();
        } else if ($_POST["action"] == "searchArticulo") {
            $obj->getSearchArticulo();
        } else if ($_POST["action"] == "getDataKardex") {
            $obj->dataKardex();
        }
    }

?>
