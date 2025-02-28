<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/RegistroAutomotorModel.php';

    session_start();
    class RegistroAutomotorController extends RegistroAutomotorModel{

        public function getInitialDataCreate(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "terceros" => getTerceros(),
                    "clases" => $this->getAllClases(),
                    "marcas" => $this->getAllMarcas(),
                    "combustibles" => $this->getAllCombustibles(),
                    "colores" => $this->getAllColores(),
                    "cilindrajes" => $this->getAllCilindrajes(),
                    "capacidades_carga" => $this->getAllCapacidadCargas(),
                    "ocupantes" => $this->getAllOcupantes(),
                    "potencias" => $this->getAllPotencias(),
                    "tipo_publicos" => $this->getAllTipoPublicos(),
                    "carrocerias" => $this->getAllCarrocerias(),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataLineas() {
            if(!empty($_SESSION)){
                $marcaId = $_POST["marcaId"];
                $arrResponse = array(
                    "lineas" => $this->getAllLineas($marcaId),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataSearch() {

        }

        public function getInitialDataEdit() {

        }
    }

    if($_POST){
        $obj = new RegistroAutomotorController();
        if($_POST['action'] == "getDataCreate"){
            $obj->getInitialDataCreate();
        } else if ($_POST["action"] == "getLineas") {
            $obj->getDataLineas();
        }
    }

?>
