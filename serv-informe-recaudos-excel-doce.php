<?php
	require_once 'PHPExcel/Classes/PHPExcel.php';
    include '/PHPExcel/Classes/PHPExcel/IOFactory.php';
	require "comun.inc";
	require "funciones.inc";
    require "Librerias/core/Helpers.php";
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd=conectar_v7();

	$objPHPExcel = new PHPExcel();
	
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("Informe de recaudos")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:I1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', "Informe de recaudos");
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(PHPExcel_Style_Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_BLACK);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:I2")
		-> getFill ()
		-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")	
		-> getFill ()
		-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$borders = array(
		'borders' => array(
			'allborders' => array(
				'style' => PHPExcel_Style_Border::BORDER_THIN,
				'color' => array('argb' => 'FF000000'),
			)
		),
	);

	$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Tipo movimiento')
        ->setCellValue('B2', 'Número de recaudo')
		->setCellValue('C2', 'Número factura')
		->setCellValue('D2', 'Código usuario')
        ->setCellValue('E2', 'Fecha')
        ->setCellValue('F2', 'Medio de pago')
        ->setCellValue('G2', 'Valor de recaudo')
        ->setCellValue('H2', 'Valor contabilidad')
        ->setCellValue('I2', 'Diferencia');
    
    if ($_POST['fechaini'] != "" && $_POST['fechafin'] != "") {
        $fec = explode("/", $_POST['fechaini']);
        $fechaInicial = $fec[2].'-'.$fec[1].'-'.$fec[0];

        $fec = explode("/", $_POST['fechafin']);
        $fechaFinal = $fec[2].'-'.$fec[1].'-'.$fec[0];

		$medioPago = $_POST['medioPago'];
		$searchCaja = $medioPago != "" ? " AND caja.tipo_pago = '$medioPago'" : "";
		$searchAcuerdo = $medioPago != "" ? " AND acuerdo.medio_pago = '$medioPago'" : "";
		$searchAnticipo = $medioPago != "" ? " AND anticipo.recaudo_en = '$medioPago'" : "";
        
        $sql_recaudos = "SELECT caja.consecutivo, caja.fecha, caja.tipo_pago, caja.valor_pago, cliente.cod_usuario, caja.numero_factura
		FROM srvrecibo_caja caja 
		INNER JOIN srvclientes cliente ON caja.id_cliente = cliente.id
		WHERE caja.estado = 'S' AND caja.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchCaja ORDER BY caja.consecutivo ASC";
		$row_recaudos = (($__q = mysqli_query($linkbd, $sql_recaudos)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
		
		$sql_acuerdos = "SELECT acuerdo.id, acuerdo.fecha, acuerdo.medio_pago, acuerdo.valor_abono, cliente.cod_usuario, acuerdo.numero_factura
		FROM srvacuerdos_pago acuerdo
		INNER JOIN srvclientes cliente ON acuerdo.id_cliente = cliente.id 
		WHERE (acuerdo.estado = 'S' OR acuerdo.estado = 'F') AND acuerdo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAcuerdo 
		ORDER BY acuerdo.id ASC";

		$row_acuerdos = (($__q = mysqli_query($linkbd, $sql_acuerdos)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);

		$sql_anticipos = "SELECT anticipo.id, anticipo.fecha, anticipo.recaudo_en, anticipo.valor_total, cliente.cod_usuario
		FROM srvrecaudo_anticipo anticipo
		INNER JOIN srvclientes cliente ON anticipo.id_cliente = cliente.id 
		WHERE (anticipo.estado = 'S' OR anticipo.estado = 'F') AND anticipo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAnticipo ORDER BY anticipo.id ASC";
		$row_anticipos = (($__q = mysqli_query($linkbd, $sql_anticipos)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
    }

    $i = 3;

    foreach ($row_recaudos as $recaudo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $recaudo[consecutivo] AND tipo_comp = 30 AND cuenta LIKE '11%'";
		$rowComprobante = (($__q = mysqli_query($linkbd, $sqlComprobante)) ? mysqli_fetch_assoc($__q) : null);
        $diferencia = $recaudo["valor_pago"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Recaudo factura", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $recaudo["consecutivo"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $recaudo["numero_factura"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $recaudo["cod_usuario"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", date('d-m-Y',strtotime($recaudo['fecha'])), PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $recaudo['tipo_pago'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $recaudo['valor_pago'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", $rowComprobante['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", $diferencia, PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);

        $i++;    
    }

    foreach ($row_acuerdos as $acuerdo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $acuerdo[id] AND tipo_comp = 39 AND cuenta LIKE '11%'";
		$rowComprobante = (($__q = mysqli_query($linkbd, $sqlComprobante)) ? mysqli_fetch_assoc($__q) : null);
        $diferencia = $acuerdo["valor_abono"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Acuerdo de pago", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $acuerdo["id"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $acuerdo["numero_factura"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $acuerdo["cod_usuario"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", date('d-m-Y',strtotime($acuerdo['fecha'])), PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $acuerdo['medio_pago'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $acuerdo['valor_abono'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", $rowComprobante['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", $diferencia, PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);

        $i++;    
    }

    foreach ($row_anticipos as $anticipo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $anticipo[id] AND tipo_comp = 40 AND cuenta LIKE '11%'";
		$rowComprobante = (($__q = mysqli_query($linkbd, $sqlComprobante)) ? mysqli_fetch_assoc($__q) : null);
        $diferencia = $anticipo["valor_total"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Recaudo por anticipo", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $anticipo["id"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", "N/A", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $anticipo["cod_usuario"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", date('d-m-Y',strtotime($anticipo['fecha'])), PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $anticipo['recaudo_en'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $anticipo['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", $rowComprobante['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", $diferencia, PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);

        $i++;    
    }

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="informe_recaudos.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
	$objWriter->save('php://output');
	exit;
?>