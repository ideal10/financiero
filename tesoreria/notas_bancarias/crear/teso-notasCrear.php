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
            $obj->search($_POST['search'],$_POST['option']);
        }else if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] == "save"){
            $obj->save($_POST['data']);
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }
        public function search(string $search,string $option){
            if(!empty($_SESSION)){
                if($option =="modal_cuenta" || $option=="codigo_cuenta")$request['modal_cuentas'] = $this->selectCuentas($search);
                if($option=="modal_fuente" || $option=="codigo_fuente")$request['modal_fuentes'] = $this->selectFuentes($search);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request['consecutivo'] = $this->selectConsecutivo();
                $request['conceptos'] = $this->selectConceptos();
                $request['modal_cuentas'] = $this->selectCuentas();
                $request['modal_fuentes'] = $this->selectFuentes();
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
                    $request = $this->insertData($arrData);
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
                    }else if($request=="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"La nota bancaria con este nombre ya existe, intente con otro.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, no se ha podido guardar.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function insertData(array $data){
            $this->arrData = $data;
            $cabecera= $this->arrData['cabecera'];
            $nombre = strtoupper($cabecera['nombre']);
            $detalle= $this->arrData['detalle'];
            $sql = "SELECT * FROM tesogastosbancarios  WHERE nombre = '$cabecera[nombre]'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            if(empty($request)){
                //Cabecera
                $sql = "INSERT INTO tesogastosbancarios (codigo,nombre,tipo,estado) VALUES('$cabecera[codigo]','$nombre','$cabecera[tipo]','S')";
                mysqli_query($this->linkbd,$sql);

                //Detalle
                $sql = "INSERT INTO tesogastosbancarios_det(codigo,concepto,modulo,tipoconce,cuentapres,estado,vigencia,fuente)
                VALUES('$cabecera[codigo]','$detalle[concepto]','4','GB','$detalle[cuenta]','S','$this->strVigencia','$detalle[fuente]')";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function selectConsecutivo(){
            $sql = "SELECT  MAX(RIGHT(codigo,2)) as id from tesogastosbancarios";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['id']+1;
            return "0".$request;
        }
        public function selectConceptos(){
            $sql = "SELECT codigo,nombre,tipo FROM conceptoscontables WHERE modulo='4' AND tipo='GB' ORDER BY codigo";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectCuentas($search=""){
            $sql = "SELECT codigo, nombre, tipo, nivel
            FROM cuentasingresosccpetseleccionadas
            WHERE nombre like '$search%' OR codigo like '$search%'";
            $request['data'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM cuentasingresosccpetseleccionadas
                WHERE nombre like '$search%' OR codigo like '$search%'")->fetch_assoc()['total'];
            return $request;
        }
        public function selectFuentes($search=""){
            $sql="SELECT codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' AND
            (codigo_fuente LIKE '$search%' OR nombre LIKE '%$search%')
            ORDER BY codigo_fuente ASC";
            $request['data'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM ccpet_fuentes_cuipo
                WHERE version = '1' AND
                (codigo_fuente LIKE '$search%' OR nombre LIKE '%$search%')"
                )->fetch_assoc()['total'];
            return $request;
        }
    }
?>
