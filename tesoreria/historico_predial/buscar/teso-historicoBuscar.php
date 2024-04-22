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
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function search(string $search){
            if(!empty($_SESSION)){
                $request = $this->selectData($search);
                if(!empty($request)){
                    $detalle = $this->selectDetalle($request['codigo_catastro']);
                    $arrResponse = array("status"=>true,"data"=>$request,"detalle"=>$detalle);
                }else{
                    $arrResponse = array("status"=>false);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData($search){
            $sql="SELECT p.codigo_catastro,tp.ord,tp.tot,tp.d as destino,
            tp.documento,tp.nombrepropietario,tp.direccion,tp.ha,tp.met2,
            tp.areacon,tp.avaluo,tp.vigencia,tp.tipopredio
            FROM predios p
            INNER JOIN tesopredios tp
            ON p.codigo_catastro = tp.cedulacatastral
            WHERE p.codigo_catastro like '$search%' OR tp.documento like '$search%'
            OR tp.nombrepropietario like '$search%' OR tp.direccion like '$search%'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            return $request;
        }
        public function selectDetalle($cedula){
            $sql = "SELECT t.idpredial,t.estado,td.vigliquidada,DATE_FORMAT(t.fecha,'%d/%m/%Y') as fechali,
            td.avaluo,td.tasav,td.predial,td.intpredial,td.bomberil,td.intbomb,
            td.medioambiente,td.intmedioambiente,td.descuentos,td.totaliquidavig
            FROM tesoliquidapredial t
            INNER JOIN tesoliquidapredial_det td
            ON t.idpredial = td.idpredial
            WHERE t.codigocatastral = '$cedula'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $estado = $request[$i]['estado'];
                    $request[$i]['recibo'] ="";
                    if($estado == "P"){
                        $idPredial = $request[$i]['idpredial'];
                        $request_recibo = mysqli_query(
                            $this->linkbd,
                            "SELECT r.id_recibos, DATE_FORMAT(r.fecha,'%d/%m/%Y') as fecha,
                            b.ncuentaban as cuenta
                            FROM tesoreciboscaja r
                            INNER JOIN tesobancosctas b
                            ON b.cuenta = r.cuentabanco
                            WHERE r.id_recaudo = $idPredial"
                        )->fetch_assoc();
                        $request[$i]['recibo'] = $request_recibo;
                    }
                }
            }
            return $request;
        }

    }
?>
