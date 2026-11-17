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
                $formato = $this->selectFormato($id);
                $max = $this->selectMax();
                if(!empty($formato)){
                    $request['formato'] = $formato;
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
                if(empty($_POST['nombre']) || empty($_POST['codigo'])){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }else{
                    $request = $this->insertData($_POST['id'],$_POST['codigo'],$_POST['nombre']);
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = ["status"=>true,"msg"=>"Datos guardados."];
                    }else if($request =="existe"){
                        $arrResponse = ["status"=>false,"msg"=>"El formato ya existe, pruebe con otro."];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Error"];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectFormato($id){
            $sql = "SELECT * FROM contexogenaformatos WHERE id = $id";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
            return $request;
        }
        public function selectMax(){
            $sql = "SELECT MAX(id) as max FROM contexogenaformatos";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['max'];
            return $request;
        }
        public function insertData($id,$formato,$nombre){
            $sql = "SELECT * FROM contexogenaformatos WHERE formato = '$formato' AND id!=$id";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            if(empty($request)){
                $sql ="UPDATE contexogenaformatos SET formato='$formato',nombre='$nombre'
                WHERE id = $id";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }else{
                $request = "existe";
            }
            return $request;
        }
    }
?>
