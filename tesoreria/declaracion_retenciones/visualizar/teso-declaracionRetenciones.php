<?php
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    date_default_timezone_set("America/Bogota");
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    require '../../../conversor.php';

    session_start();
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="calcular"){
            $obj->calcular();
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
                $request =$this->selectData();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function calcular(){
            if(!empty($_SESSION)){
                $arrInfo = [];
                $arrData = json_decode($_POST['data'],true);
                $strFechaInicial = $_POST['fecha_inicial'];
                $strFechaFinal = $_POST['fecha_final'];
                $strDestino = $_POST['destino'];
                $parametros = $this->selectParametros();
                $totalData= count($arrData);
                for ($i=0; $i < $totalData ; $i++) {
                    $data = $arrData[$i];
                    if($data['sigla']=="R"){
                        if($data['id']=="34"){
                            $arrRete34 = $this->selectRete34($strFechaInicial,$strFechaFinal,$data);
                            array_push($arrInfo,$arrRete34);
                        }
                        $arrOrden = $this->selectOrdenPago($strFechaInicial,$strFechaFinal,$data,$strDestino,$parametros);
                        $arrPagoTerceros = $this->selectPagoTerceros($strFechaInicial,$strFechaFinal,$data,$strDestino);
                        if(!empty($arrOrden)){
                            array_push($arrInfo,$arrOrden);
                        }
                        if(!empty($arrPagoTerceros)){
                            array_push($arrInfo,$arrPagoTerceros);
                        }
                    }else if($data['sigla']=="I"){
                        $arrRecaudo = $this->selectRecaudos($strFechaInicial,$strFechaFinal,$data);
                        $arrRecaudoPropio = $this->selectRecaudosPropios($strFechaInicial,$strFechaFinal,$data);
                        $arrRecaudoTransferencia = $this->selectRecaudosTransferencias($strFechaInicial,$strFechaFinal,$data);

                        if(!empty($arrOrden)){
                            array_push($arrInfo,$arrRecaudo);
                        }
                        if(!empty($arrPagoTerceros)){
                            array_push($arrInfo,$arrRecaudoPropio);
                        }
                        if(!empty($arrPagoTerceros)){
                            array_push($arrInfo,$arrRecaudoTransferencia);
                        }
                    }
                }
                $arrInfo = $this->fixArrayInfo($arrInfo);
                $arrResponse = array("data"=>$arrInfo,"html"=>$this->getHtml($arrInfo['data']));
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function fixArrayInfo(array $arrInfo){
            $arrData = [];
            $total = 0;
            $cuentas = 0;
            foreach ($arrInfo as $cab) {
                foreach ($cab as $det) {
                    if($det['cuentas']>0){
                        $total+=$det['valor'];
                        $cuentas+=$det['cuentas'];
                        array_push($arrData,$det);
                    }
                }
            }
            return array(
                "total_cuentas"=>$cuentas,
                "total_valor"=>$total,
                "total_valor_letras"=>convertir($total)." PESOS M/CTE",
                "data"=>$arrData
            );
        }
        public function getHtml($data){
            $total = count($data);
            $retencion = !empty($data) ? $data[0]['nombre_descuentos'] : "";
            $acumulador = 0;
            $baseTotalRete = 0;
            $html ="";
            for ($i=0; $i < $total ; $i++) {
                $row = $data[$i];
                if($retencion != $row['nombre_descuentos']){
                    $html.= '
                    <tr class = "bg-success text-white">
                        <td colspan = "5" > Total de retencion/ingreso '.$retencion.'</td>
                        <td>'.number_format(round($baseTotalRete,0),0).'</td>
                        <td>'.number_format(round($acumulador,0),0).'</td>
                    </tr>';
                    $acumulador = 0;
                    $baseTotalRete = 0;
                }
                $html.='
                    <tr>
                        <td>'.$row['nombre'].'</td>
                        <td>'.$row['tercero'].'</td>
                        <td>'.$row['nombre_tercero'].'</td>
                        <td>'.$row['bancos'].'</td>
                        <td>'.$row['cuenta_bancos'].'</td>
                        <td>'.number_format($row['cuentas']).'</td>
                        <td>'.number_format($row['valor']).'</td>
                    </tr>';
                $retencion = $row['nombre_descuentos'];
                $acumulador += round($row['valor'],0);
                $baseTotalRete += round($row['cuentas'],0);
                if($i == $total - 1){
                    $html.= '<tr class = "bg-success text-white" >
                            <td colspan = "5" >
                                Total de retencion/ingreso '.$retencion.'
                            </td>
                            <td>
                                '.number_format(round($baseTotalRete,0),0).'
                            </td>
                            <td>
                                '.number_format(round($acumulador,0),0).'
                            </td>
                        </tr>';
                    $acumulador = 0;
                    $baseTotalRete = 0;
                }
            }
            return $html;
        }
        public function selectRecaudosTransferencias($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $strFechaInicial = $arrFechaInicial[0]."-".$arrFechaInicial[1]."-01";
            $strFechaFinal = $arrFechaFinal[0]."-".$arrFechaFinal[1]."-31";
            $sql="SELECT DISTINCT tesorecaudotransferencia_det.ingreso,
            sum(tesorecaudotransferencia_det.valor),
            tesorecaudotransferencia.banco,
            tesorecaudotransferencia.ncuentaban,
            tesorecaudotransferencia.valortotal,
            tesorecaudotransferencia.id_recaudo,
            tesorecaudotransferencia.tercero
            FROM tesorecaudotransferencia_det,tesorecaudotransferencia
            WHERE tesorecaudotransferencia.estado='S'
            AND tesorecaudotransferencia.fecha=BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesorecaudotransferencia_det.ingreso='$data[id]'
            AND tesorecaudotransferencia_det.id_recaudo=tesorecaudotransferencia.id_recaudo
            GROUP BY tesorecaudotransferencia_det.ingreso";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql_ingreso="SELECT * FROM  tesoingresos_det WHERE codigo='$arrRecaudo[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$arrRecaudo[ingreso]')";
                $request_ingreso = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_ingreso),MYSQLI_ASSOC);
                $totalRecaudo = count($request_ingreso);
                for ($j=0; $j < $totalRecaudo ; $j++) {
                    $arrIngreso = $request_ingreso[$j];
                    $sql_concepto = "SELECT * FROM conceptoscontables_det WHERE codigo='$arrIngreso[concepto]'
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' ORDER BY fechainicial DESC";
                    $arrConcepto = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_concepto),MYSQLI_ASSOC)[0];
                    if(substr($arrConcepto['cuenta'],0,1)=='2'){
                        $porcentaje = $arrIngreso['porcentaje'];
                        $element['nombre'] = $data['nombre'];
                        $element['valor'] = $arrRecaudo['valor']*($porcentaje/100);
                        $element['cuentas'] = $arrRecaudo['valor'];
                        $element['bancos'] = $arrRecaudo['id_recibos'];
                        $element['cuenta_bancos'] = $arrRecaudo['id_recaudo'];
                        $element['tercero'] = $arrRecaudo['tercero'];
                        $element['nombre_tercero'] = buscatercero($arrRecaudo['tercero']);
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['nombre_descuentos'] = buscaingreso($arrRecaudo['ingreso']);
                        array_push($arrData,$element);
                    }
                }
            }
            return $arrData;
        }
        public function selectRecaudosPropios($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $strFechaInicial = $arrFechaInicial[0]."-".$arrFechaInicial[1]."-01";
            $strFechaFinal = $arrFechaFinal[0]."-".$arrFechaFinal[1]."-31";
            $sql="SELECT DISTINCT tesosinreciboscaja_det.ingreso,
            sum(tesosinreciboscaja_det.valor),
            tesosinreciboscaja.cuentabanco,
            tesosinreciboscaja.cuentacaja,
            tesosinreciboscaja.valor ,
            tesosinreciboscaja.id_recibos,
            tesosinrecaudos.tercero FROM
            tesosinreciboscaja_det,
            tesosinreciboscaja,
            tesosinrecaudos
            WHERE tesosinreciboscaja.estado='S'
            AND tesosinreciboscaja.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesosinreciboscaja_det.ingreso='$data[id]'
            AND tesosinreciboscaja_det.id_recibos=tesosinreciboscaja.id_recibos
            AND tesosinreciboscaja.id_recaudo=tesosinrecaudos.id_recaudo
            GROUP BY tesosinreciboscaja.id_recibos";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql_ingreso="SELECT * FROM  tesoingresos_det WHERE codigo='$arrRecaudo[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$arrRecaudo[ingreso]')";
                $request_ingreso = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_ingreso),MYSQLI_ASSOC);
                $totalRecaudo = count($request_ingreso);
                for ($j=0; $j < $totalRecaudo ; $j++) {
                    $arrIngreso = $request_ingreso[$j];
                    $sql_concepto = "SELECT * FROM conceptoscontables_det WHERE codigo='$arrIngreso[concepto]'
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' ORDER BY fechainicial DESC";
                    $arrConcepto = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_concepto),MYSQLI_ASSOC)[0];
                    if(substr($arrConcepto['cuenta'],0,1)=='2' || substr($arrConcepto['cuenta'],0,1)=='4' ||
                    substr($arrConcepto['cuenta'],0,1) == 3 || substr($arrConcepto['cuenta'],0,1) == 1){
                        $porcentaje = $arrIngreso['porcentaje'];
                        $element['nombre'] = $data['nombre'];
                        $element['valor'] = $arrRecaudo['valor']*($porcentaje/100);
                        $element['cuentas'] = $arrRecaudo['valor'];
                        $element['bancos'] = $arrRecaudo['id_recibos'];
                        $element['cuenta_bancos'] = $arrRecaudo['id_recaudo'];
                        $element['tercero'] = $arrRecaudo['tercero'];
                        $element['nombre_tercero'] = buscatercero($arrRecaudo['tercero']);
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['nombre_descuentos'] = buscaingreso($arrRecaudo['ingreso']);
                        array_push($arrData,$element);
                        break;
                    }
                }
            }
            return $arrData;
        }
        public function selectRecaudos($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $strFechaInicial = $arrFechaInicial[0]."-".$arrFechaInicial[1]."-01";
            $strFechaFinal = $arrFechaFinal[0]."-".$arrFechaFinal[1]."-31";
            $sql="SELECT tesorecaudos_det.ingreso,
            tesorecaudos_det.valor,
            tesoreciboscaja.cuentabanco,
            tesoreciboscaja.cuentacaja,
            tesoreciboscaja.id_recibos,
            tesorecaudos.id_recaudo,
            tesorecaudos.tercero FROM tesorecaudos, tesorecaudos_det,tesoreciboscaja
            WHERE tesorecaudos.estado='P'
            AND tesoreciboscaja.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesorecaudos_det.ingreso='$data[id]'
            AND tesorecaudos.id_recaudo=tesorecaudos_det.id_recaudo
            AND tesorecaudos.id_recaudo=tesoreciboscaja.id_recaudo
            AND tesoreciboscaja.tipo=3";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql_ingreso="SELECT * FROM  tesoingresos_det WHERE codigo='$arrRecaudo[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$arrRecaudo[ingreso]')";
                $request_ingreso = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_ingreso),MYSQLI_ASSOC);
                $totalRecaudo = count($request_ingreso);
                for ($j=0; $j < $totalRecaudo ; $j++) {
                    $arrIngreso = $request_ingreso[$j];
                    $sql_concepto = "SELECT * FROM conceptoscontables_det WHERE codigo='$arrIngreso[concepto]'
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' ORDER BY fechainicial DESC";
                    $arrConcepto = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_concepto),MYSQLI_ASSOC)[0];
                    if(substr($arrConcepto['cuenta'],0,1)=='2'){
                        $porcentaje = $arrIngreso['porcentaje'];
                        $element['nombre'] = $data['nombre'];
                        $element['valor'] = $arrRecaudo['valor']*($porcentaje/100);
                        $element['cuentas'] = $arrRecaudo['valor'];
                        $element['bancos'] = $arrRecaudo['id_recibos'];
                        $element['cuenta_bancos'] = $arrRecaudo['id_recaudo'];
                        $element['tercero'] = $arrRecaudo['tercero'];
                        $element['nombre_tercero'] = buscatercero($arrRecaudo['tercero']);
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['nombre_descuentos'] = buscaingreso($arrRecaudo['ingreso']);
                        array_push($arrData,$element);
                    }
                }
            }
            return $arrData;
        }
        public function selectPagoTerceros($strFechaInicial,$strFechaFinal,$data,$strDestino){
            $arrData = [];
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $strFechaInicial = $arrFechaInicial[0]."-".$arrFechaInicial[1]."-01";
            $strFechaFinal = $arrFechaFinal[0]."-".$arrFechaFinal[1]."-31";
            $sql="SELECT tesopagotercerosvigant_retenciones.id_retencion,
            tesopagotercerosvigant_retenciones.valor,
            tesopagotercerosvigant.banco,
            tesopagotercerosvigant.id_pago,
            tesopagotercerosvigant_retenciones.valor,
            tesopagotercerosvigant.tercero
            FROM tesopagotercerosvigant_retenciones,
            tesopagotercerosvigant
            WHERE tesopagotercerosvigant.id_pago=tesopagotercerosvigant_retenciones.id_egreso
            AND tesopagotercerosvigant.estado='S'
            AND tesopagotercerosvigant.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesopagotercerosvigant_retenciones.id_retencion='$data[id]'
            ORDER BY tesopagotercerosvigant.id_pago";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $condicion = $data['tipo'] == "C" ? "AND destino='$strDestino' AND conceptoingreso!= '-1'" : "";
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $element = [];
                $arrOrden = $request[$i];
                $sql_ret="SELECT * FROM tesoretenciones_det WHERE codigo='$arrOrden[id_retencion]' $condicion ORDER BY porcentaje DESC";
                $request_ret = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_ret),MYSQLI_ASSOC);
                $totalRet = count($request_ret);
                for ($j=0; $j < $totalRet ; $j++) {
                    $arrRet = $request_ret[$j];
                    if($arrRet['tipo'] == 'C' && $arrRet['destino'] != $strDestino){
                        continue;
                    }
                    $porcentaje = $arrRet['porcentaje'];
                    $element['nombre'] = $data['nombre'];
                    $element['valor'] = $arrOrden['valor'];
                    $element['cuentas'] = $arrOrden['base'];
                    $element['bancos'] = $arrOrden['id_orden'];
                    $element['cuenta_bancos'] = "CXP";
                    $element['tercero'] = $arrOrden['tercero'];
                    $element['nombre_tercero'] = buscatercero($arrOrden['tercero']);
                    $element['descuentos'] = $arrOrden['id_retencion'];
                    $element['nombre_descuentos'] = buscaretencion($arrOrden['id_retencion']);
                    if($data['tipo'] == "C"){
                        if($porcentaje <= 100){
                            $element['valor'] = $arrOrden['valor']*($porcentaje/100);
                        }
                    }
                    array_push($arrData,$element);
                }
            }
            return $arrData;
        }
        public function selectOrdenPago($strFechaInicial,$strFechaFinal,$data,$strDestino,$parametros){
            $arrData = [];
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $strFechaInicial = $arrFechaInicial[0]."-".$arrFechaInicial[1]."-01";
            $strFechaFinal = $arrFechaFinal[0]."-".$arrFechaFinal[1]."-31";
            if($parametros == 1){
                $sql="SELECT tesoordenpago_retenciones.id_retencion,
                tesoordenpago_retenciones.valor,
                tesoordenpago.base,
                tesoordenpago.iva,
                tesoordenpago.id_orden,
                tesoordenpago.tercero
                FROM tesoordenpago,
                tesoordenpago_retenciones
                WHERE tesoordenpago.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND tesoordenpago_retenciones.id_retencion='$data[id]'
                AND tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden
                AND tesoordenpago.estado!='R'
                AND tesoordenpago.estado!='N'
                AND tesoordenpago.tipo_mov='201'
                ORDER BY tesoordenpago.id_orden";
            }else{
                $sql="SELECT tesoordenpago_retenciones.id_retencion,
                tesoordenpago_retenciones.valor,
                tesoegresos.banco,
                tesoegresos.cuentabanco,
                tesoegresos.id_egreso,
                tesoordenpago.base,
                tesoordenpago.iva,
                tesoegresos.tercero
                FROM tesoordenpago, tesoordenpago_retenciones,tesoegresos
                WHERE tesoegresos.id_orden=tesoordenpago.id_orden
                AND tesoegresos.estado='S'
                AND tesoordenpago.estado!='N'
                AND tesoegresos.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND tesoordenpago_retenciones.id_retencion='$data[id]'
                AND tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden
                AND tesoegresos.ESTADO='S'
                AND tesoegresos.tipo_mov='201'
                AND tesoordenpago.tipo_mov='201' ORDER BY tesoegresos.id_egreso";
            }
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $element = [];
                $arrOrden = $request[$i];
                if($parametros == 1){
                    $condicion = $data['tipo'] == "C" ? "AND destino='$strDestino' AND conceptoingreso!= '-1'" : "";
                    $sql_ret="SELECT * FROM tesoretenciones_det WHERE codigo='$arrOrden[id_retencion]' $condicion ORDER BY porcentaje DESC";
                }else{
                    $condicion = $data['tipo'] == "C" ? "AND tesoretenciones_det.destino='$strDestino'" : "";
                    $sql_ret="SELECT * FROM tesoretenciones, tesoretenciones_det  WHERE tesoretenciones_det.codigo='$arrOrden[id_retencion]'
                    AND tesoretenciones.id=tesoretenciones_det.codigo $condicion ORDER BY porcentaje DESC";
                }

                $request_ret = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_ret),MYSQLI_ASSOC);
                $totalRet = count($request_ret);
                for ($j=0; $j < $totalRet ; $j++) {
                    $arrRet = $request_ret[$j];
                    if($parametros !=1 && $arrRet['tipo'] == 'C' && $arrRet['destino'] != $strDestino){
                        continue;
                    }
                    $porcentaje = $arrRet['porcentaje'];
                    $element['nombre'] = $data['nombre'];
                    $element['valor'] = $arrOrden['valor'];
                    $element['cuentas'] = $arrOrden['base'];
                    $element['bancos'] = $arrOrden['id_orden'];
                    $element['cuenta_bancos'] = "CXP";
                    $element['tercero'] = $arrOrden['tercero'];
                    $element['nombre_tercero'] = buscatercero($arrOrden['tercero']);
                    $element['descuentos'] = $arrOrden['id_retencion'];
                    $element['nombre_descuentos'] = buscaretencion($arrOrden['id_retencion']);
                    if($data['tipo'] == "C"){
                        if($porcentaje <= 100){
                            $element['valor'] = $arrOrden['valor']*($porcentaje/100);
                        }
                    }
                    array_push($arrData,$element);
                }
            }
            return $arrData;
        }
        public function selectRete34($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $strFechaInicial = $arrFechaInicial[0]."-".$arrFechaInicial[1]."-01";
            $strFechaFinal = $arrFechaFinal[0]."-".$arrFechaFinal[1]."-31";
            $sql="SELECT COALESCE(SUM(valorretencion),0) as total
            FROM hum_retencionesfun
            WHERE tiporetencion='34' AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND estadopago='N'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['total'];
            $arrData['nombre'] = $data['nombre'];
            $arrData['valor'] = $request;
            $arrData['cuentas'] = 0;
            $arrData['bancos'] = "";
            $arrData['cuenta_bancos'] = "EGRESO NOMINA";
            $arrData['tercero'] = "";
            $arrData['nombre_tercero'] = "";
            $arrData['descuentos'] = 35;
            $arrData['nombre_descuentos'] = buscaretencion(34);
            return [$arrData];
        }
        public function selectParametros(){
            $sql="SELECT conta_pago FROM tesoparametros";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['conta_pago'];
            return $request;
        }
        public function selectData(){
            $arrRetenciones = $this->selectRetenciones();
            $arrIngresos = $this->selectIngresos();
            $arrData = array_merge($arrRetenciones,$arrIngresos);
            return $arrData;
        }
        public function selectRetenciones(){
            $sql = "SELECT id,codigo,nombre,tipo,destino FROM tesoretenciones WHERE estado = 'S' ORDER BY codigo";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['opcion_nombre'] = "Retención";
                    $request[$i]['sigla'] = "R";
                    $request[$i]['todo'] = "T";
                }
            }
            return $request;
        }
        public function selectIngresos(){
            $sql = "SELECT codigo,nombre,tipo,terceros as destino FROM tesoingresos WHERE estado = 'S' ORDER BY codigo";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['opcion_nombre'] = "Ingreso";
                    $request[$i]['sigla'] = "I";
                    $request[$i]['todo'] = "T";
                }
            }
            return $request;
        }
    }
?>
