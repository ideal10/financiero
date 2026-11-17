<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        /*ini_set('display_errors', '1');
          ini_set('display_startup_errors', '1');
          error_reporting(E_ALL);*/
        session_start();
    }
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
                $id = intval($_POST['codigo']);
                $data = $this->selectColumna($id);
                $max = $this->selectMax();
                if(!empty($data)){
                    $request['columna'] = $data;
                    $request['consecutivo'] = $id;
                    $request['max'] = $max;
                    $arrResponse = ["status"=>true,"data"=>$request];
                }else{
                    $arrResponse = ["status"=>false,"max"=>$max];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['nombre'])){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }else{
                    $request = $this->insertData($_POST['id'],ucwords($_POST['nombre']));
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = ["status"=>true,"msg"=>"Datos guardados."];
                    }else if($request =="existe"){
                        $arrResponse = ["status"=>false,"msg"=>"La columna ya existe, pruebe con otro."];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Error"];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectColumna($id){
            $sql = "SELECT * FROM contexogenacolumnas WHERE id = $id";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
            return $request;
        }
        public function selectMax(){
            $sql = "SELECT MAX(id) as max FROM contexogenacolumnas";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['max'];
            return $request;
        }
        public function insertData($id,$nombre){
            $sql = "SELECT * FROM contexogenacolumnas WHERE nombre = '$nombre' AND id != $id";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            if(empty($request)){
                $sql ="UPDATE contexogenacolumnas SET nombre='$nombre' WHERE id =$id";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }else{
                $request = "existe";
            }
            return $request;
        }
    }
?>
