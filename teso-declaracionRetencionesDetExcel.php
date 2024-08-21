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
                $arrFechaInicial = explode("-",$strFechaInicial);
                $arrFechaFinal = explode("-",$strFechaFinal);
                return array(
                    "data"=>$arrInfo,
                    "fecha_inicial"=>$arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0],
                    "fecha_final"=>$arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0],
                    "destino"=>$strDestino
                );
            }
            die();
        }
        public function fixArrayInfo(array $arrInfo){
            $arrData = [];
            $total = 0;
            $cuentas = 0;
            foreach ($arrInfo as $cab) {
                foreach ($cab as $det) {
                    if($det['cuentas']>0 || $det['valor']>0){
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
            $sql="SELECT DISTINCT tesorecaudotransferencia_det.ingreso,
            sum(tesorecaudotransferencia_det.valor) as valor,
            tesorecaudotransferencia.banco,
            tesorecaudotransferencia.ncuentaban,
            tesorecaudotransferencia.valortotal,
            tesorecaudotransferencia.id_recaudo,
            tesorecaudotransferencia.tercero,
            tesorecaudotransferencia.concepto
            FROM tesorecaudotransferencia_det,tesorecaudotransferencia
            WHERE tesorecaudotransferencia.estado='S'
            AND tesorecaudotransferencia.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesorecaudotransferencia_det.ingreso='$data[codigo]'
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
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' AND cuenta LIKE '2%' ORDER BY fechainicial DESC";
                    $arrConcepto = mysqli_query($this->linkbd,$sql_concepto)->fetch_assoc();
                    if(!empty($arrConcepto['cuenta'])){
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
                        $element['concepto'] = $arrRecaudo['concepto'];
                        array_push($arrData,$element);
                    }
                }
            }
            return $arrData;
        }
        public function selectRecaudosPropios($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $sql="SELECT DISTINCT tesosinreciboscaja_det.ingreso,
            sum(tesosinreciboscaja_det.valor) as valor,
            tesosinreciboscaja.cuentabanco,
            tesosinreciboscaja.cuentacaja,
            tesosinreciboscaja.id_recibos,
            tesosinrecaudos.tercero,
            tesosinrecaudos.concepto
            FROM tesosinreciboscaja_det,tesosinreciboscaja,tesosinrecaudos
            WHERE tesosinreciboscaja.estado='S'
            AND tesosinreciboscaja.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesosinreciboscaja_det.ingreso='$data[codigo]'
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
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' AND (cuenta LIKE '4%' OR cuenta LIKE '2%'
                    OR cuenta LIKE '4%' OR cuenta LIKE '3%' OR cuenta LIKE '1%')
                    ORDER BY fechainicial DESC";
                    $arrConcepto = mysqli_query($this->linkbd,$sql_concepto)->fetch_assoc();
                    if(!empty($arrConcepto)){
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
                        $element['concepto'] = $arrRecaudo['concepto'];
                        array_push($arrData,$element);
                        break;
                    }
                }
            }
            return $arrData;
        }
        public function selectRecaudos($strFechaInicial,$strFechaFinal,$data){
            $arrData = [];
            $sql="SELECT tesorecaudos_det.ingreso,
            tesorecaudos_det.valor,
            tesoreciboscaja.cuentabanco,
            tesoreciboscaja.cuentacaja,
            tesoreciboscaja.id_recibos,
            tesorecaudos.id_recaudo,
            tesorecaudos.concepto,
            tesorecaudos.tercero FROM tesorecaudos, tesorecaudos_det,tesoreciboscaja
            WHERE tesorecaudos.estado='P'
            AND tesoreciboscaja.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesorecaudos_det.ingreso='$data[codigo]'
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
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' AND cuenta LIKE '2%' ORDER BY fechainicial DESC";
                    $arrConcepto = mysqli_query($this->linkbd,$sql_concepto)->fetch_assoc();
                    if(!empty($arrConcepto['cuenta'])){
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
                        $element['concepto'] = $arrRecaudo['concepto'];
                        array_push($arrData,$element);
                    }
                }
            }
            return $arrData;
        }
        public function selectPagoTerceros($strFechaInicial,$strFechaFinal,$data,$strDestino){
            $arrData = [];
            $sql="SELECT tesopagotercerosvigant_retenciones.id_retencion,
            tesopagotercerosvigant_retenciones.valor,
            tesopagotercerosvigant.banco,
            tesopagotercerosvigant.id_pago,
            tesopagotercerosvigant_retenciones.valor,
            tesopagotercerosvigant.tercero,
            tesopagotercerosvigant.concepto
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
                    $element['concepto'] = $arrOrden['concepto'];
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
                $sql="SELECT tesoordenpago_retenciones.id_retencion,
                tesoordenpago_retenciones.valor,
                tesoordenpago.base,
                tesoordenpago.iva,
                tesoordenpago.id_orden,
                tesoordenpago.tercero,
                tesoordenpago.conceptorden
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
                tesoegresos.tercero,
                tesoordenpago.conceptorden
                FROM tesoordenpago, tesoordenpago_retenciones,tesoegresos
                WHERE tesoegresos.id_orden=tesoordenpago.id_orden
                AND tesoegresos.estado='S'
                AND tesoordenpago.estado!='N'
                AND tesoegresos.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND tesoordenpago_retenciones.id_retencion='$data[id]'
                AND tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden
                AND tesoegresos.estado='S'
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
                    $element['concepto'] = $arrOrden['conceptoorden'];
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
            $strFechaInicial = substr($arrFechaInicial[1],1,1);
            $strFechaFinal = substr($arrFechaFinal[1],1,1);
            $sql="SELECT COALESCE(SUM(valorretencion),0) as total,docfuncionario,nomfuncionario
            FROM hum_retencionesfun
            WHERE tiporetencion='34' AND mes BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND estadopago='N'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            $arrData['nombre'] = $data['nombre'];
            $arrData['valor'] = $request['total'];
            $arrData['cuentas'] = 0;
            $arrData['bancos'] = "";
            $arrData['cuenta_bancos'] = "EGRESO NOMINA";
            $arrData['tercero'] = $request['docfuncionario'];
            $arrData['nombre_tercero'] = $request['nomfuncionario'];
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

	if($_POST){
        $obj = new Plantilla();
        $request = $obj->calcular();
        $arrData = $request['data'];
        $arrDet = $arrData['data'];

        $objPHPExcel = new PHPExcel();
        $objPHPExcel->getActiveSheet()->getStyle('A:J')->applyFromArray(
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
        ->mergeCells('A1:H1')
        ->mergeCells('A2:H2')
        ->mergeCells('B3:H3')
        ->mergeCells('B4:H4')
        ->mergeCells('B5:H5')
        ->setCellValue('A1', 'TESORERÍA')
        ->setCellValue('A2', 'REPORTE DECLARACIÓN RETENCIONES')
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
        -> getStyle ('A4:j4')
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
        ->setCellValue('A6', 'Retenciones/ingresos')
        ->setCellValue('B6', "Tercero")
        ->setCellValue('C6', "Nombre")
        ->setCellValue('D6', "No. documento")
        ->setCellValue('E6', "Tipo documento")
        ->setCellValue('F6', "Concepto")
        ->setCellValue('G6', "Base")
        ->setCellValue('H6', "Valor");
        $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A6:H6")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('99ddff');
        $objPHPExcel->getActiveSheet()->getStyle("A6:H6")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A4:H4')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A5:H5')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A6:H6')->applyFromArray($borders);

        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->getColor()->setRGB("ffffff");

        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);

        $retencion = !empty($arrDet) ? $arrDet[0]['nombre_descuentos'] : "";
        $acumulador = 0;
        $baseTotalRete = 0;
        $cont = 0;
        $row = 7;
        $totalData = count($arrDet);
        foreach ($arrDet as $data) {
            if($retencion != $data['nombre_descuentos']){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:F$row")
                ->setCellValue("A$row", "Total de retencion/ingreso ".$retencion)
                ->setCellValue("G$row", $baseTotalRete)
                ->setCellValue("H$row", $acumulador);
                $acumulador = 0;
                $baseTotalRete = 0;
                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$row:H$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $row++;
            }

            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit ("A$row", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("B$row", $data['tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("C$row", $data['nombre_tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("D$row", $data['bancos'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("E$row", $data['cuenta_bancos'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("F$row", $data['concepto'], PHPExcel_Cell_DataType :: TYPE_STRING)
            ->setCellValueExplicit ("G$row", $data['cuentas'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("H$row", $data['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
            $row++;
            $retencion = $data['nombre_descuentos'];
            $acumulador += round($data['valor'],0);
            $baseTotalRete += round($data['cuentas'],0);
            $cont++;
            if($cont == $totalData){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:F$row")
                ->setCellValue("A$row", "Total de retencion/ingreso ".$retencion)
                ->setCellValue("G$row", $baseTotalRete)
                ->setCellValue("H$row", $acumulador);
                $acumulador = 0;
                $baseTotalRete = 0;
                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A$row:H$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $row++;
            }

        }
        $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("A$row:F$row")
        ->setCellValue("A$row", "Total")
        ->setCellValue("G$row", $arrData['total_cuentas'])
        ->setCellValue("H$row", $arrData['total_valor']);
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A$row:F$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');

        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);

        //----Guardar documento----
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="reporte-declaracion_retenciones.xlsx"');
        header('Cache-Control: max-age=0');
        $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
        $objWriter->save('php://output');
        die();

    }
?>
