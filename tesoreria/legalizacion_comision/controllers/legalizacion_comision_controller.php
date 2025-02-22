<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/legalizacion_comision_model.php';
    session_start();
    header('Content-Type: application/json');
    class legalizacionController extends legalizacionModel {
        /* crear */
        public function get() {
            if (!empty($_SESSION)) {
                $arrResponse = array(
                   "terceros" => getTerceros(),
                   "obligaciones" => $this->get_obligaciones(),
                   "conceptos" => $this->get_conceptos_contables()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function getCuentaContable() {
            if (!empty($_SESSION)) {
                $arrResponse = array(
                   "cuenta" => $this->get_cuenta_contable($_POST["codigo"]),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }
    }

    if($_POST){
        $obj = new legalizacionController();
        $accion = $_POST["action"];
        
        if ($accion == "get") {
            $obj->get();
        } else if ($accion == "cuentaContable") {
            $obj->getCuentaContable();
        }
    }
?>