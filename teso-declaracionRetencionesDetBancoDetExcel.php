<?php
    require_once 'PHPExcel/Classes/PHPExcel.php';
	require 'comun.inc';
	require "funciones.inc";
    require 'funcionesSP.inc.php';
    require 'conversor.php';
	date_default_timezone_set("America/Bogota");
	session_start();
    class Plantilla{
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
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

                        if(!empty($arrRecaudo)){
                            array_push($arrInfo,$arrRecaudo);
                        }
                        if(!empty($arrRecaudoPropio)){
                            array_push($arrInfo,$arrRecaudoPropio);
                        }
                        if(!empty($arrRecaudoTransferencia)){
                            array_push($arrInfo,$arrRecaudoTransferencia);
                        }
                    }
                }
                $arrInfo = $this->fixArrayInfo($arrInfo);
                $arrDataBanks = $arrInfo;
                $arrDataBanks['data'] = $this->filterByBanksDet($arrInfo['data']);
                $arrFechaInicial = explode("-",$strFechaInicial);
                $arrFechaFinal = explode("-",$strFechaFinal);
                return array(
                    "data"=>$arrDataBanks,
                    "fecha_inicial"=>$arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0],
                    "fecha_final"=>$arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0],
                    "destino"=>$strDestino
                );
            }
            die();
        }
        public function filterByBanks($data){
            $arrData = [];
            $total = count($data);
            for ($i=0; $i < $total ; $i++) {
                $totalData = count($arrData);
                if($totalData > 0){
                    $flag = false;
                    for ($j=0; $j < $totalData ; $j++) {
                        if($data[$i]['cuenta_banco'] == $arrData[$j]['cuenta_banco'] &&
                        $data[$i]['nombre'] == $arrData[$j]['nombre']){
                            $arrData[$j]['cuentas']+=$data[$i]['cuentas'];
                            $arrData[$j]['valor']+=$data[$i]['valor'];
                            $flag = true;
                            break;
                        }
                    }
                    if(!$flag){
                        array_push($arrData,$data[$i]);
                    }
                }else{
                    array_push($arrData,$data[$i]);
                }
            }
            return $arrData;
        }
        public function filterByBanksDet($data){
            $arrData = [];
            $total = count($data);
            for ($i=0; $i < $total ; $i++) {
                $totalData = count($arrData);
                if($totalData > 0){
                    $flag = false;
                    for ($j=0; $j < $totalData ; $j++) {
                        if($data[$i]['cuenta_banco'] == $arrData[$j]['cuenta_banco']){
                            $arrData[$j]['cuentas']+=$data[$i]['cuentas'];
                            $arrData[$j]['valor']+=$data[$i]['valor'];
                            $flag = true;
                            break;
                        }
                    }
                    if(!$flag){
                        array_push($arrData,$data[$i]);
                    }
                }else{
                    array_push($arrData,$data[$i]);
                }
            }
            usort($arrData,function($a,$b){return $a['tercero_banco'] > $b['tercero_banco'];});
            return $arrData;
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
        public function selectRecaudosTransferencias($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $sql="SELECT DISTINCT td.ingreso,
            sum(td.valor) as valor,
            tr.banco as tercero_banco,
            tr.ncuentaban as cuenta_banco,
            tr.valortotal,
            tr.id_recaudo,
            tr.tercero
            FROM tesorecaudotransferencia_det td
            LEFT JOIN tesorecaudotransferencia tr ON td.id_recaudo=tr.id_recaudo
            WHERE tr.estado='S' AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND td.ingreso='$data[codigo]' GROUP BY td.ingreso";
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
                        $element['nombre_tercero'] = $this->selectTercero($arrRecaudo['tercero']);
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['nombre_descuentos'] = buscaingreso($arrRecaudo['ingreso']);
                        $element['cuenta_banco'] = $arrRecaudo['cuenta_banco'];
                        $element['tercero_banco'] = $this->selectTercero($arrRecaudo['tercero_banco']);
                        array_push($arrData,$element);
                    }
                }
            }
            return $arrData;
        }
        public function selectRecaudosPropios($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $sql="SELECT DISTINCT td.ingreso,
            sum(td.valor) as valor,
            trc.cuentabanco,
            trc.cuentacaja,
            trc.id_recibos,
            tr.tercero,
            tc.ncuentaban as cuenta_banco,
            tc.tercero as tercero_banco
            FROM tesosinreciboscaja_det td
            LEFT JOIN tesosinreciboscaja trc ON td.id_recibos=trc.id_recibos
            LEFT JOIN tesosinrecaudos tr ON trc.id_recaudo=tr.id_recaudo
            LEFT JOIN tesobancosctas as tc ON tc.cuenta = trc.cuentabanco
            WHERE trc.estado='S' AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND td.ingreso='$data[codigo]' GROUP BY trc.id_recibos";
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
                        $element['nombre_tercero'] = $this->selectTercero($arrRecaudo['tercero']);
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['nombre_descuentos'] = buscaingreso($arrRecaudo['ingreso']);
                        $element['cuenta_banco'] = $arrRecaudo['cuenta_banco'];
                        $element['tercero_banco'] = $this->selectTercero($arrRecaudo['tercero_banco']);
                        array_push($arrData,$element);
                        break;
                    }
                }
            }
            return $arrData;
        }
        public function selectRecaudos($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $sql="SELECT trd.ingreso,
            trd.valor,
            trc.cuentabanco,
            trc.cuentacaja,
            trc.id_recibos,
            tr.id_recaudo,
            tr.tercero,
            tc.ncuentaban as cuenta_banco,
            tc.tercero as tercero_banco
            FROM tesorecaudos tr
            LEFT JOIN tesorecaudos_det trd ON tr.id_recaudo=trd.id_recaudo
            LEFT JOIN tesoreciboscaja trc ON tr.id_recaudo=trc.id_recaudo
            LEFT JOIN tesobancosctas as tc ON tc.cuenta = trc.cuentabanco
            WHERE tr.estado='P' AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND trd.ingreso='$data[codigo]' AND trc.tipo=3";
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
                        $element['nombre_tercero'] = $this->selectTercero($arrRecaudo['tercero']);
                        $element['cuenta_banco'] = $arrRecaudo['cuenta_banco'];
                        $element['tercero_banco'] = $this->selectTercero($arrRecaudo['tercero_banco']);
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
            $sql="SELECT tr.id_retencion,
            tr.valor,
            tp.banco,
            tp.id_pago,
            tr.valor,
            tp.tercero,
            tc.ncuentaban as cuenta_banco,
            tc.tercero as tercero_banco
            FROM tesopagotercerosvigant_retenciones AS tr
            LEFT JOIN tesopagotercerosvigant AS tp ON tp.id_pago=tr.id_egreso
            LEFT JOIN tesobancosctas as tc ON tp.cuenta = tp.banco
            WHERE  tp.estado='S' AND tp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tr.id_retencion='$data[id]' ORDER BY tp.id_pago";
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
                    $element['cuenta_banco'] = $arrOrden['cuenta_banco'];
                    $element['tercero_banco'] = $this->selectTercero($arrOrden['tercero_banco']);
                    $element['tercero'] = $arrOrden['tercero'];
                    $element['nombre_tercero'] = $this->selectTercero($arrOrden['tercero']);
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
            if($parametros == 1){
                $sql="SELECT tr.id_retencion,
                tr.valor,
                tp.base,
                tp.iva,
                tp.id_orden,
                tp.tercero,
                tc.tercero as tercero_banco,
                te.cuentabanco as cuenta_banco
                FROM tesoordenpago as tp
                LEFT JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                LEFT JOIN tesoegresos as te ON tp.id_orden = te.id_orden
                LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                WHERE tp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND tr.id_retencion='$data[id]'
                AND tp.estado!='R' AND tp.estado!='N' AND tp.tipo_mov='201' AND te.estado='S' AND te.tipo_mov='201' ORDER BY tp.id_orden";

            }else{
                $sql="SELECT tr.id_retencion,
                tr.valor,
                te.banco,
                te.cuentabanco as cuenta_banco,
                te.id_egreso,
                tp.base,
                tp.iva,
                te.tercero,
                tc.tercero as tercero_banco
                FROM tesoordenpago AS tp
                LEFT JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                LEFT JOIN tesoegresos as te ON tp.id_orden = te.id_orden
                LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                WHERE te.estado='S' AND tp.estado!='N' AND te.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND tr.id_retencion='$data[id]' AND te.estado='S' AND te.tipo_mov='201' AND tp.tipo_mov='201' ORDER BY te.id_egreso";
            }
            //dep($sql);exit;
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
                    $element['cuenta_banco'] = $arrOrden['cuenta_banco'];
                    $element['tercero_banco'] = $this->selectTercero($arrOrden['tercero_banco']);
                    $element['nombre_tercero'] = $this->selectTercero($arrOrden['tercero']);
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
            $arrData['tercero_banco'] = "";
            $arrData['cuenta_banco'] = "";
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
        public function selectTercero($tercero){
            $sql="SELECT id_tercero,cedulanit as documento,direccion,tipodoc as tipo_documento,telefono,celular,email as correo,persona as tipo, regimen,
            CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre FROM terceros WHERE cedulanit = '$tercero'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            $nombre ="";
            if(!empty($request)){
                $nombre = $request['nombre'];
            }
            return $nombre;
        }
    }
	if($_POST){
        $obj = new Plantilla();
        $request = $obj->calcular();
        $arrData = $request['data'];
        $arrDet = $arrData['data'];

        $objPHPExcel = new PHPExcel();
        $objPHPExcel->getActiveSheet()->getStyle('A:E')->applyFromArray(
            array(
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                )
            )
        );
        $objPHPExcel->getProperties()
        ->setCreator("IDEAL 10")
        ->setLastModifiedBy("IDEAL 10")
        ->setTitle("Exportar Excel con PHP")
        ->setSubject("Documento de prueba")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("usuarios phpexcel")
        ->setCategory("reportes");

        //----Cuerpo de Documento----
        $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells('A1:D1')
        ->mergeCells('A2:D2')
        ->mergeCells('B3:D3')
        ->mergeCells('B4:D4')
        ->mergeCells('B5:D5')
        ->setCellValue('A1', 'TESORERÍA')
        ->setCellValue('A2', 'RETENCIONES E INGRESOS PARA TERCEROS - DETALLE POR BANCOS')
        ->setCellValue('A3', 'FECHA')
        ->setCellValue('A4', 'NETO A PAGAR')
        ->setCellValue('A5', 'VALOR EN LETRAS')
        ->setCellValue('B3', "Desde ".$request['fecha_inicial']." Hasta ".$request['fecha_final'])
        ->setCellValue('B4', "$".number_format($arrData['total_valor'],0))
        ->setCellValue('B5', $arrData['total_valor_letras']);
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A3")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A4")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A5")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('C8C8C8');
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:A2")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ('000000');
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ('A1:A2')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ('A4:D4')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) );
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A2")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID);

        $borders = array(
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                'color' => array('argb' => 'FF000000'),
                )
            ),
        );
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A6', "Cuenta bancaria")
        ->setCellValue('B6', "Banco")
        ->setCellValue('C6', "Base")
        ->setCellValue('D6', "Valor");
        $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A6:D6")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('99ddff');
        $objPHPExcel->getActiveSheet()->getStyle("A6:D6")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle('A1:D1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:D2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:D3')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A4:D4')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A5:D5')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A6:D6')->applyFromArray($borders);

        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->getColor()->setRGB("ffffff");

        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);

        $retencion = !empty($arrDet) ? $arrDet[0]['tercero_banco'] : "";
        $acumulador = 0;
        $baseTotalRete = 0;
        $cont = 0;
        $row = 7;
        $totalData = count($arrDet);
        foreach ($arrDet as $data) {
            if($retencion != $data['tercero_banco']){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:B$row")
                ->setCellValue("A$row", "Total de ".$retencion)
                ->setCellValue("C$row", $baseTotalRete)
                ->setCellValue("D$row", $acumulador);
                $acumulador = 0;
                $baseTotalRete = 0;
                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$row:D$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $row++;
            }

            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$row", $data['cuenta_banco'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$row", $data['tercero_banco'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("C$row", $data['cuentas'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("D$row", $data['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

            $retencion = $data['tercero_banco'];
            $acumulador += round($data['valor'],0);
            $baseTotalRete += round($data['cuentas'],0);
            if($cont == $totalData){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:B$row")
                ->setCellValue("A$row", "Total de ".$retencion)
                ->setCellValue("C$row", $baseTotalRete)
                ->setCellValue("D$row", $acumulador);
                $acumulador = 0;
                $baseTotalRete = 0;
                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$row:D$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $row++;
            }
            $row++;
            $cont++;
        }
        $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("A$row:B$row")
        ->setCellValue("A$row", "Total")
        ->setCellValue("C$row", $arrData['total_cuentas'])
        ->setCellValue("D$row", $arrData['total_valor']);
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A$row:D$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');

        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
        //----Guardar documento----
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="reporte-declaracion_bancos_detalle.xlsx"');
        header('Cache-Control: max-age=0');
        $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
        $objWriter->save('php://output');
        die();

    }
?>
