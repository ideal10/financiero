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

        public function save() {
            if (!empty($_SESSION)) {
                $fecha = $_POST["fecha"] != "" ? $_POST["fecha"] : date("Y-m-d");
                $codObligacion = $_POST["codObligacion"] != "" ? $_POST["codObligacion"] : "";
                $valorObligacion = $_POST["valorObligacion"] != "" ? $_POST["valorObligacion"] : 0;
                $detale = $_POST["detalle"] != "" ? $_POST["detalle"] : "";
                $valorLegalizacion = $_POST["valorLegalizacion"] != "" ? $_POST["valorLegalizacion"] : 0;
                $docBeneficiario = $_POST["docBeneficiario"] != "" ? $_POST["docBeneficiario"] : "";
                $codRP = $_POST["codRp"] != "" ? $_POST["codRp"] : "";
                $vigencia = $_POST["vigencia"] != "" ? $_POST["vigencia"] : date("Y");
                $items = json_decode($_POST["items"], true);

                $form = array(
                    "fecha" => $fecha,
                    "codObligacion" => $codObligacion,
                    "valorObligacion" => $valorObligacion,
                    "detalle" => $detale,
                    "valorLegalizacion" => $valorLegalizacion
                );

                $result = $this->insert_cab($form);
                if ($result["id"] > 0) {
                    $this->insert_det($items, $result["consecutivo"], $codRP, $vigencia, $docBeneficiario);
                    $arrResponse = array(
                        "id" => $result["id"],
                        "status" => true,
                        "msg" => "Guardado existoso con el consecutivo $result[consecutivo]",
                    );
                }
                else {
                    $arrResponse = array(
                        "status" => false,
                        "msg" => "Error al guardar!",
                    );
                }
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
        } else if ($accion == "save") {
            $obj->save();
        }
    }
?>