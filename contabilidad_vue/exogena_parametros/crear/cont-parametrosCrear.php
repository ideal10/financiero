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
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="save"){
            $obj->save();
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
        public function getData(){
            if(!empty($_SESSION)){
                $request['formatos'] = $this->selectFormatos();
                $request['columnas'] = $this->selectColumnas();
                $request['conceptos'] = $this->selectConceptos();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){

            }
            die();
        }
        public function selectFormatos(){
            $sql = "SELECT * FROM contexogenaformatos ORDER BY id";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectColumnas(){
            $sql = "SELECT * FROM contexogenacolumnas ORDER BY id";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectConceptos(){
            $sql = "SELECT DISTINCT cab.formato,cab.id,cab.codigo,co.nombre
            FROM contexogenaconce_cab cab
            INNER JOIN contexogenaconceptos co
            ON cab.codigo = co.codigo";
            $arrConceptos = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $arrDetalle = [];
            if(!empty($arrConceptos)){
                $total = count($arrConceptos);
                for ($i=0; $i < $total ; $i++) {
                    $sql = "SELECT cuenta,nombre FROM contexogenaconce_det WHERE codigo = {$arrConceptos[$i]['id']}";
                    $det = mysqli_query($this->linkbd,$sql)->fetch_assoc();
                    $det['codigo_concepto'] = $arrConceptos[$i]['codigo'];
                    $det['nombre_concepto'] = $arrConceptos[$i]['nombre'];
                    $det['formato'] = $arrConceptos[$i]['formato'];
                    array_push($arrDetalle,$det);
                }
            }
            return $arrDetalle;
        }
    }
?>
