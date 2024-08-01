<?php

    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    date_default_timezone_set("America/Bogota");
    require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    require '../../conversor.php';

    session_start();
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="balance"){
            $obj->getBalance();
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
                $arrData = array(
                    "periodos"=>$this->selectPeriodos()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getBalance(){
            if(!empty($_SESSION)){
                $strVigencia = $_POST['vigencia'];
                $strMes1 = substr($_POST['periodo'],1,2);
                $strMes2 = substr($_POST['periodo'],3,2);
                $strFechaInicial=$strVigencia."-".$strMes1."-01";
			    $strFechaFinal=$strVigencia."-".$strMes2."-".intval(date("t",$strMes2));
                $arrReciprocas = $this->selectReciprocas();
                $arrNiveles = $this->selectNiveles();
                $arrCriterios = $this->selectCriterios();
                $intNivel = $arrNiveles[count($arrNiveles)-2]['posiciones'];
                $arrData = $this->selectMovimientosPeriodos(
                    $intNivel,
                    $strFechaInicial,
                    $strFechaFinal,
                    $arrReciprocas['sin_valor'],
                    $arrCriterios['comprobante'],
                    $arrCriterios['centro_costo']
                );
                foreach ($arrReciprocas['con_valor'] as $data) {
                    $data['comprobante'] = $data['cuenta'];
                    $data['credito'] = 0;
                    $data['debito'] = $data['valor'];
                    $data['saldo'] = 0;
                    array_push($arrData,$data);
                }
                $arrData = $this->setNiveles($arrData,$arrNiveles,$intNivel);
                $arrResponse = $this->orderData($arrData,$intNivel);
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function orderData($data,$nivel){
            $arrComp = array_column($data,"comprobante");
            $arrData = [];
            usort($arrComp, 'strcmp');
            $arrComp = array_values(array_unique($arrComp));
            $totalComp = count($arrComp);
            $totalData = count($data);
            $totalSaldo = 0;
            for ($i=0; $i < $totalComp ; $i++) {
                for ($j=0; $j < $totalData; $j++) {
                    if($arrComp[$i] == $data[$j]['comprobante']){
                        $comprobante = $arrComp[$i];
                        $data[$j]['saldo'] = $data[$j]['saldo']+$data[$j]['debito'] - $data[$j]['credito'];
                        if(strlen($comprobante) >=$nivel){
                            $totalSaldo+=$data[$j]['saldo'];
                        }
                        $sql = "SELECT nombre FROM cuentasnicsp WHERE cuenta='$comprobante'";
                        $arrNombre = mysqli_query($this->linkbd,$sql)->fetch_assoc();
                        if(!empty($arrNombre)){$data[$j]['nombre'] = strtoupper($arrNombre['nombre']);}
                        array_push($arrData,$data[$j]);
                        break;
                    }
                }
            }
            return array("data"=>$arrData,"total"=>$totalSaldo);
        }
        public function setNiveles($arrData,$arrNiveles,$intNivel){
            $arrNewData = [];
            $totalData = count($arrData);
            for ($i=0; $i < $intNivel ; $i++) {
                for ($j=0; $j < $totalData; $j++) {
                    $data = $arrData[$j];
                    if(strlen($data['comprobante']>=$arrNiveles[$i-1]['posiciones'])){
                        $strComprobante = substr($data['comprobante'],0,$arrNiveles[$i-1]['posiciones']);
                        if($strComprobante!=""){
                            $totalDataTemp = count($arrNewData);
                            $flag = false;
                            for ($k=0; $k < $totalDataTemp; $k++) {
                                if($strComprobante == $arrNewData[$k]['comprobante']){
                                    $arrNewData[$k]['debito']+=$data['debito'];
                                    $arrNewData[$k]['credito']+=$data['credito'];
                                    $arrNewData[$k]['saldo']+=$data['saldo'];
                                    $flag = true;
                                    break;
                                }
                            }
                            if(!$flag){
                                $data['comprobante'] = $strComprobante;
                                array_push($arrNewData,$data);
                            }
                        }
                    }
                }
            }
            foreach ($arrNewData as $data) {
                $data['nombre'] = "";
                $data['comprobante'] = (string)$data['comprobante'];
                if(strlen($data['comprobante']) < $intNivel){
                    $data['tercero']="";
                }
                array_push($arrData,$data);
            }
            $arrData = array_values(array_filter($arrData,function($e){return $e['saldo'] != 0 || $e['credito'] != 0 || $e['debito'] != 0;}));
            return $arrData;
        }
        public function selectMovimientosPeriodos($intNivel,$strFechaInicial,$strFechaFinal,$arrReciprocas,$strCriterio,$strCriterioCosto){
            $arrBases = $this->selectBases();
            $arrData = [];
            $arrMovimientoPeriodos = [];
            $arrMovimientoSaldo = [];
            $arrMovimientosPeriodoAnterior = [];
            foreach ($arrReciprocas as $reciproca) {
                //Movimientos del periodo
                $sql="SELECT DISTINCT
                SUBSTR(comprobante_det.cuenta,1,$intNivel) as comprobante,
                sum(comprobante_det.valdebito) as debito,
                sum(comprobante_det.valcredito) as credito
                FROM comprobante_det, comprobante_cab
                WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0
                OR comprobante_det.valcredito > 0)
                AND comprobante_cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 101
                AND comprobante_det.tipo_comp <> 103 $strCriterio
                AND SUBSTR(comprobante_det.cuenta,1,$intNivel) = '$reciproca[cuenta]'
                GROUP BY SUBSTR(comprobante_det.cuenta,1,$intNivel)
                ORDER BY comprobante_det.cuenta";

                //Saldo inicial
                $sqlSaldo="SELECT DISTINCT
                SUBSTR(comprobante_det.cuenta,1,$intNivel) as comprobante,
                (sum(comprobante_det.valdebito)-
                sum(comprobante_det.valcredito)) as saldo
                FROM comprobante_det, comprobante_cab
                WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = 1
                AND (comprobante_det.valdebito > 0
                OR comprobante_det.valcredito > 0)
                AND comprobante_det.tipo_comp = 102
                AND SUBSTR(comprobante_det.cuenta,1,$intNivel) = '$reciproca[cuenta]'
                AND comprobante_det.centrocosto $strCriterio $strCriterioCosto
                GROUP BY SUBSTR(comprobante_det.cuenta,1,$intNivel)
                ORDER BY comprobante_det.cuenta";
                foreach($arrBases as $base){
                    $linkmulti = conectar_Multi($base['base'], $base['usuario']);
                    $linkmulti -> set_charset("utf8");
                    $movimientosPeriodo = mysqli_fetch_all(mysqli_query($linkmulti,$sql),MYSQLI_ASSOC);
                    $movimientosSaldoInicial = mysqli_fetch_all(mysqli_query($linkmulti,$sqlSaldo),MYSQLI_ASSOC);
                    if($strFechaFinal>='2018-01-01'){
                        $sqlPeriodo="SELECT DISTINCT
                        SUBSTR(comprobante_det.cuenta,1,$intNivel) as comprobante,
                        (sum(comprobante_det.valdebito)-
                        sum(comprobante_det.valcredito)) as saldo
                        FROM comprobante_det, comprobante_cab
                        WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
                        AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                        AND comprobante_cab.estado = 1
                        AND (comprobante_det.valdebito > 0
                        OR comprobante_det.valcredito > 0)
                        AND comprobante_det.tipo_comp <> 100
                        AND comprobante_det.tipo_comp <> 101
                        AND comprobante_det.tipo_comp <> 103
                        AND comprobante_det.tipo_comp <> 104
                        AND comprobante_det.tipo_comp <> 102
                        AND comprobante_det.tipo_comp <> 7  $strCriterio $strCriterioCosto
                        AND comprobante_cab.fecha BETWEEN '2018-01-01' AND '$strFechaFinal'
                        AND SUBSTR(comprobante_det.cuenta,1,$intNivel) = '$reciproca[cuenta]'
                        GROUP BY SUBSTR(comprobante_det.cuenta,1,$intNivel)
                        ORDER BY comprobante_det.cuenta";
                        $movimientosPeriodoAnterior = mysqli_fetch_all(mysqli_query($linkmulti,$sqlPeriodo),MYSQLI_ASSOC);
                        foreach ($movimientosPeriodoAnterior as $data) {
                            $data['debito'] = 0;
                            $data['credito'] = 0;
                            $data['tercero'] = $reciproca['tercero'];
                            array_push($arrMovimientosPeriodoAnterior,$data);
                        }
                    }
                    foreach ($movimientosPeriodo as $data) {
                        $data['saldo'] = 0;
                        $data['tercero'] = $reciproca['tercero'];
                        array_push($arrMovimientoPeriodos,$data);
                    }
                    foreach ($movimientosSaldoInicial as $data) {
                        $data['debito'] = 0;
                        $data['credito'] = 0;
                        $data['tercero'] = $reciproca['tercero'];
                        array_push($arrMovimientoSaldo,$data);
                    }

                }
            }
            $arrTempData = [$arrMovimientoPeriodos,$arrMovimientoSaldo,$arrMovimientosPeriodoAnterior];
            foreach ($arrTempData as $temp) {
                foreach ($temp as $data) {
                    $totalData = count($arrData);
                    if($totalData > 0){
                        $flag = false;
                        for ($i=0; $i < $totalData ; $i++) {
                            if($data['comprobante'] == $arrData[$i]['comprobante']){
                                $arrData[$i]['saldo']+=$data['saldo'];
                                $arrData[$i]['debito']+=$data['debito'];
                                $arrData[$i]['credito']+=$data['credito'];
                                $flag = true;
                                break;
                            }
                        }
                        if(!$flag){array_push($arrData,$data);}
                    }else{ array_push($arrData,$data);}
                }
            }
            return $arrData;
        }
        public function selectPeriodos(){
            $sql = "SELECT * FROM chip_periodos WHERE estado='S' ORDER BY id";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectBases(){
            $sql = "SELECT base, usuario FROM redglobal";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectNiveles(){
            $sql = "SELECT * FROM nivelesctas  WHERE estado='S' ORDER BY id_nivel";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectReciprocas(){
            $sql = "SELECT DISTINCT cuenta, tercero, valor FROM cuentasreciprocas
            WHERE estado ='S' GROUP BY cuenta, tercero ORDER BY cuenta";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $arrData['sin_valor'] = array_values(array_filter($request,function($e){return $e['valor']==0;}));
            $arrData['con_valor'] = array_values(array_filter($request,function($e){return $e['valor']>0;}));
            return $arrData;
        }
        public function selectCriterios(){
            $strCriterioComprobante = " AND comprobante_det.tipo_comp <> 19 ";
            $strCriterioCc ="";
            $sql = "SELECT id_cc FROM centrocosto WHERE entidad='N'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            foreach ($request as $r) {
                $strCriterioCc.=" AND comprobante_det.centrocosto <> '$r[id_cc]'";
            }
            return array("comprobante"=>$strCriterioComprobante,"centro_costo"=>$strCriterioCc);
        }
    }
?>
