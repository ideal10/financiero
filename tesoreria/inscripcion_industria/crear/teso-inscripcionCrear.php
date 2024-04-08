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
        if($_POST['action']=="search"){
            $obj->search($_POST['search']);
        }else if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] =="clasificador"){
            $obj->selectClasificador($_POST['cuenta']);
        }else if($_POST['action'] == "save"){
            $obj->save($_POST['data']);
        }
    }

    class Plantilla{
        private $linkbd;
        private $strCodigoArticulo;
        private $strCodigoGrupo;
        private $strCodigoCentro;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }
        public function search(string $search){
            if(!empty($_SESSION)){
                $request['codigos'] = $this->selectCodigos($search);
                $request['terceros'] = $this->selectTerceros($search);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request['consecutivo'] = $this->selectConsecutivo();
                $request['codigos'] = $this->selectCodigos();
                $request['terceros'] = $this->selectTerceros();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save($data){
            if(!empty($_SESSION)){
                $arrData = json_decode($data,true);
                //dep($arrData);exit;
                if(empty($arrData['cabecera']) || empty($arrData['detalle'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrCabecera = $arrData['cabecera'];
                    $arrDetalle = $arrData['detalle'];
                    $request = $this->insertTesoIngreso($arrCabecera);
                    if(is_numeric($request) && $request > 0){
                        $this->insertTesoPrecio($arrCabecera['codigo'],$arrCabecera['precio']);
                        $request = $this->insertTesoIngresoDet($arrCabecera,$arrDetalle);
                        if(is_numeric($request) && $request > 0){
                            if($arrCabecera['terceros'] == 2){
                                $request = $this->insertTesoFuentes($arrCabecera,$arrDetalle);
                                if(is_numeric($request) && $request > 0){
                                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"Error en fuentes");
                                }
                            }else{
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error en ingreso detalle");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Error en ingreso cabecera");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(id) as id FROM tesorepresentantelegal";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['id']+1;
            return $request;
        }
        public function selectTerceros($search=""){
            $s="";
            if($search !=""){
                $s="WHERE nombre1 LIKE '$search%' OR nombre2 LIKE '$search%'
                OR apellido1 LIKE '$search%' OR apellido2 LIKE '$search%' OR razonsocial LIKE '$search%'
                OR cedulanit LIKE '$search%'";
            }
            $sql="SELECT id_tercero,cedulanit as documento,direccion,telefono,celular,email as correo,persona as tipo, regimen,
            CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre FROM terceros $s ORDER BY id_tercero";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query($this->linkbd,"SELECT count(*) as total FROM terceros $s")->fetch_assoc()['total'];
            return $request;
        }
        public function selectCodigos($search=""){
            $s="";
            if($search !=""){
                $s="AND (nombre LIKE '$search%' OR codigo LIKE '$search%')";
            }
            $sql="SELECT * FROM codigosciiu WHERE porcentaje<>'' $s ORDER BY id";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query($this->linkbd,"SELECT count(*) as total FROM codigosciiu WHERE porcentaje<>'' $s")->fetch_assoc()['total'];
            return $request;
        }
    }
?>
