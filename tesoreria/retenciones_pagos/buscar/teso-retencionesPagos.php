<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="change"){
            $obj->changeData();
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }

        public function getData(){
            if(!empty($_SESSION)){
                echo json_encode($this->selectData(),JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $estado = $_POST['estado'];
                $sql = "UPDATE tesoretenciones SET estado = '$estado' WHERE codigo = $id";
                $request = mysqli_query($this->linkbd,$sql);
                if($request == 1){
                    $arrResponse = array("status"=>true);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData(){
            $arrDestino = ['M'=>"Municipal","D"=>"Departamental","N"=>"Nacional",""=>"Otros"];
            $sql = "SELECT codigo,nombre,tipo,estado,destino FROM tesoretenciones ORDER BY codigo ASC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $codigo = $request[$i]['codigo'];
                $sqlDet = "SELECT cuentapres,cuenta_clasificadora
                FROM tesoretenciones_det_presu WHERE codigo = '$codigo' ORDER BY id DESC";
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                $request[$i]['tipo']= $request[$i]['tipo'] == "S" ? "Simple" :"Compuesto";
                $request[$i]['destino'] = $arrDestino[$request[$i]['destino']];
                $request[$i]['detalle'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sqlDet),MYSQLI_ASSOC);
            }
            return $request;
        }

    }
?>
