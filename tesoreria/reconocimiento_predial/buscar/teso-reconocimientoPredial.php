<?php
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
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = date("Y");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request = $this->selectData();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData(){
            $sql="SELECT t.direccion, t.documento, t.cedulacatastral,a.tasa, a.avaluo,t.nombrepropietario
            FROM tesopredios t
            INNER JOIN tesoprediosavaluos a
            WHERE t.estado = 'S' AND t.vigencia = '$this->strVigencia' AND a.vigencia = '$this->strVigencia'
            AND a.codigocatastral = t.cedulacatastral
            ORDER BY t.cedulacatastral";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $sql = "SELECT ambiental_predial,ambiental_tarifa,ambiental_tasa FROM estatutos WHERE vigencia_hasta = '$this->strVigencia'";
            $estatuto = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total; $i++) {
                    $avaluo = $request[$i]['avaluo'];
                    $tasa = $request[$i]['tasa'];
                    $predial = ($avaluo *$tasa)/1000;
                    $ambiental = 0;
                    $tasa_ambiental = $estatuto['ambiental_tasa'];
                    if($estatuto['ambiental_predial']){
                        $ambiental = ceil($predial *($tasa_ambiental/100));
                    }else{
                        $ambiental = ceil(($predial*$tasa_ambiental)/1000);
                    }
                    $request[$i]['avaluo'] = number_format($avaluo,0,",",".");
                    $request[$i]['predial'] = number_format($predial,0,",",".");
                    $request[$i]['ambiental'] = number_format($ambiental,0,",",".");
                }
            }
            return $request;
        }
    }
?>
