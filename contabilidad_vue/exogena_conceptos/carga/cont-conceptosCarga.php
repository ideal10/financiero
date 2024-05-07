<?php
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="upload"){
            $obj->upload();
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function upload(){
            if(!empty($_SESSION)){
                $tmpfname = $_FILES['file']['tmp_name'];
                $excelReader = PHPExcel_IOFactory::createReaderForFile($tmpfname);
                $excelObj = $excelReader->load($tmpfname);
                $worksheet = $excelObj->getSheet(0);
                $lastRow = $worksheet->getHighestRow();
                for ($i=4; $i <= $lastRow ; $i++) {
                    $codigo = $worksheet->getCell("A$i")->getValue();
                    $concepto = $worksheet->getCell("B$i")->getValue();
                    $formato = $worksheet->getCell("C$i")->getValue();
                    $request = $this->insertConceptoExogena($codigo,$formato,$concepto);
                }
                $arrResponse = array("status"=>true,"msg"=>"Los conceptos han sido cargados correctamente.");
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function insertConceptoExogena($codigo,$formato,$concepto){
            $año = date('Y');
            $sql = "SELECT * FROM contexogenaconceptos WHERE codigo = '$codigo'
            AND formato = '$formato' AND vigencia = '$año'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            if(empty($request)){
                $sql = "INSERT INTO contexogenaconceptos(nombre,estado,vigencia,formato,codigo)
                VALUES('$concepto','S','$año','$formato','$codigo')";
                $request = mysqli_query($this->linkbd,$sql);
            }
            return $request;
        }

    }
?>
