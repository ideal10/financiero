<?php
    date_default_timezone_set("America/Bogota");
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
        }
    }

    class Plantilla{
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "conceptos"=>$this->selectConceptos(),
                    "cuentas"=>$this->selectCuentas(),
                    "clasificadores"=>$this->selectClasificadores(),
                    "servicios"=>$this->selectServicios(),
                    "bienes"=>$this->selectBienes(),
                    "cuin"=>$this->selectCuin()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectConceptos(){
            $sql = "SELECT codigo,nombre,tipo FROM conceptoscontables WHERE modulo='4' AND (tipo = 'RE' OR tipo='SR' OR tipo ='RI' ) ORDER BY codigo";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);

            return $request;
        }
        public function selectCuentas(){
            $sql = "SELECT codigo, nombre, tipo, nivel FROM cuentasingresosccpetseleccionadas";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectClasificadores(){
            $sql = "SELECT clasificadores,cuenta FROM ccpetprogramarclasificadores";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectServicios(){
            $sql = "SELECT grupo as codigo, titulo as nombre FROM ccpetservicios
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5
                    ORDER BY grupo ASC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectBienes(){
            $sql = "SELECT grupo as codigo, titulo as nombre FROM ccpetbienestransportables
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7
                    ORDER BY grupo ASC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectCuin(){
            $sql = "SELECT nombre,codigo_cuin as codigo FROM ccpet_cuin WHERE version=(SELECT MAX(version) FROM ccpet_cuin) ORDER BY id";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
    }
?>
