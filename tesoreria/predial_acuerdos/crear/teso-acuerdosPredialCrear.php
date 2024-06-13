<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    date_default_timezone_set("America/Bogota");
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
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = $this->selectEstadosCuentas();
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectEstadosCuentas(){
            $arrCuentas = [];
            $arrGrupoCuentas = [];
            $arrIdCuentas = [];
            $arrData = [];
            $sql = "SELECT id,data,created_at FROM estado_cuentas";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $data = json_decode($request[$i]['data'],true);
                $data['id_estado_cuenta'] = $request[$i]['id'];
                $data['fecha'] = $request[$i]['created_at'];
                $id = $data['id'];
                array_push($arrCuentas,$data);
                if(count($arrIdCuentas) > 0){
                    $arrValid = array_values(array_filter($arrIdCuentas,function($e) use($id){return $e == $id;}));
                    if(empty($arrValid)){
                        array_push($arrIdCuentas,$id);
                    }
                }else{
                    array_push($arrIdCuentas,$id);
                }

            }
            $arrGrupoCuentas = $this->groupCuentas($arrIdCuentas,$arrCuentas);
            $arrData = $this->filterCuentasRecientes($arrGrupoCuentas);
            return $arrData;
        }
        public function groupCuentas(array $arrIdCuentas,array $arrCuentas){
            $arrData = [];
            $totalId = count($arrIdCuentas);
            for ($i=0; $i < $totalId ; $i++) {
                $id = $arrIdCuentas[$i];
                $arrTemp = array_values(array_filter($arrCuentas,function($e) use($id){return $e['id'] == $id;}));
                usort($arrTemp, function($a, $b) {
                    return strtotime($b['fecha']) - strtotime($a['fecha']);
                });
                array_push($arrData,$arrTemp);
            }
            return $arrData;
        }
        public function filterCuentasRecientes(array $data){
            $arrData = [];
            $total = count($data);
            for ($i=0; $i < $total; $i++) {
                $cuenta = $data[$i][0];
                $fecha_cuenta = date("d-m-Y",strtotime($cuenta['fecha']));
                $fecha_actual = date("d-m-Y");

                $time_fecha_cuenta = strtotime($fecha_cuenta);
                $time_fecha_actual = strtotime($fecha_actual);

                $isActual = $time_fecha_actual == $time_fecha_cuenta ? true : false;
                $cuenta['fecha'] = $fecha_cuenta;
                $cuenta['fecha_actual'] = $fecha_actual;
                $cuenta['is_fecha_actual'] = $isActual;
                $sql = "SELECT id FROM predios WHERE codigo_catastro= '$cuenta[codigo_catastro]'";
                $cuenta['id_predio'] = mysqli_query($this->linkbd,$sql)->fetch_assoc()['id'];
                $vigencias = $cuenta['liquidacion']['vigencias'];
                for ($j=0; $j < count($vigencias); $j++) {
                    $vigencias[$j]['is_checked'] = true;
                }
                $cuenta['liquidacion']['vigencias'] = $vigencias;
                array_push($arrData,$cuenta);
            }
            return $arrData;
        }
    }
?>
