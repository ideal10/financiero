<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/ReciboImpuestoModel.php';

    session_start();
    class ReciboImpuestoController extends ReciboImpuestoModel{

        public function getInitialDataCreate(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "cuentas_bancarias" => $this->getCuentasBancoTransito(),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataLiquidaciones() {
            if(!empty($_SESSION)){
                $txt_search = $_POST["txt_search"];
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $request = $this->getAllLiquidacionImpuestos($txt_search, $pagina_actual, $limite_pagina);
                $total_paginas = $request['total'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                $arrResponse = array(
                    "liquidaciones" => $request["liquidaciones"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataSearch() {
            if(!empty($_SESSION)){
                
                $arrResponse = array(
                    
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataEdit() {
            if(!empty($_SESSION)){
                $id = $_POST["id"];
                $arrResponse = array(
                    
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new ReciboImpuestoController();
        if($_POST['action'] == "getDataCreate"){
            $obj->getInitialDataCreate();
        } else if ($_POST["action"] == "getDataSearch") {
            $obj->getInitialDataSearch();
        } else if ($_POST["action"] == "getDataEdit") {
            $obj->getInitialDataEdit();
        } else if ($_POST["action"] == "getDataLiquidaciones") {
            $obj->getDataLiquidaciones();
        }
    }

?>
