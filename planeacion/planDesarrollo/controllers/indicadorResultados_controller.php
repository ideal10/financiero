<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/indicadorResultados_model.php';
    session_start();
    header('Content-Type: application/json');

    class resultadoController extends resultadoModel {
        /* crear */
        public function get() {
            if (!empty($_SESSION)) {
                
                $arrResponse = array("status" => true, "indicadores" => $this->getIndicadoresResultado(), "ejes" => $this->getEjesEstrategicos());
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if (!empty($_SESSION)) {
                $ejes = json_decode($_POST['ejes'],true);
                $indicadorId = $_POST["indicadorId"];
                $cuatrienio = $_POST["metaCuatrienio"];

                $result = $this->insertIndicador($indicadorId, $cuatrienio);
                if ($result > 0) {
                    $this->insertIndicadorEjes($result, $ejes);
                    $arrResponse = array("status" => true, "msg" => "Indicador de resultado fue creado", "id" => $result);    
                }
                else {
                    $arrResponse = array("status" => false, "msg" => "Error en guardado, vuelva a intentar");    
                }
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /* buscar */

        /* editar */
    }

    if($_POST){
        $obj = new resultadoController();
        $accion = $_POST["action"];
        
        if ($accion == "get") {
            $obj->get();
        } else if ($accion == 'save') { 
            $obj->save();
        }
    }
?>