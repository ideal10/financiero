<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData($_POST['codigo']);
        }else if($_POST['action'] == "save"){
            $obj->save($_POST['codigo'],$_POST['nombre']);
        }
    }

    class Plantilla{
        private $linkbd;
        private $strNombre;
        private $strCodigo;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData($codigo){
            if(!empty($_SESSION)){
                $request = $this->selectData($codigo);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request);
                }else{
                    $arrResponse = array("status"=>false);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save($codigo,$nombre){
            if(!empty($_SESSION)){
                //dep($arrData);exit;
                if(empty($nombre)){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $nombre = ucwords($nombre);
                    $request = $this->updateData($codigo,$nombre);
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
                    }else if($request=="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"El nombre ya existe, intente con otro.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, no se ha podido guardar.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function updateData(string $codigo,string $nombre){
            $this->strCodigo = $codigo;
            $this->strNombre = $nombre;
            $sql = "SELECT * FROM ccpet_catalogocomp_ingresos  WHERE nombre = '$this->strNombre' AND codigo!='$this->strCodigo'";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            if(empty($request)){
                $sql = "UPDATE ccpet_catalogocomp_ingresos SET nombre='$this->strNombre' WHERE codigo='$this->strCodigo'";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }else{
                $request = "existe";
            }

            return $request;
        }
        public function selectData(string $codigo){
            $this->strCodigo = $codigo;
            $sql = "SELECT codigo,nombre FROM ccpet_catalogocomp_ingresos  WHERE codigo ='$this->strCodigo'";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
            return $request;
        }
    }
?>
