<?php
	require_once 'PHPExcel/Classes/PHPExcel.php';
    include '/PHPExcel/Classes/PHPExcel/IOFactory.php';
	require "comun.inc";
	require "funciones.inc";
    require "Librerias/core/Helpers.php";
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	session_start();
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
	$objPHPExcel->getActiveSheet()->mergeCells('A1:G1');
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
		-> getStyle ("A2:G2")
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

	$objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Tipo movimiento')
        ->setCellValue('B2', 'Número de recaudo')
        ->setCellValue('C2', 'Fecha')
        ->setCellValue('D2', 'Medio de pago')
        ->setCellValue('E2', 'Valor de recaudo')
        ->setCellValue('F2', 'Valor contabilidad')
        ->setCellValue('G2', 'Diferencia');
    
    if ($_POST['fechaini'] != "" && $_POST['fechafin'] != "") {
        $fec = explode("/", $_POST['fechaini']);
        $fechaInicial = $fec[2].'-'.$fec[1].'-'.$fec[0];

        $fec = explode("/", $_POST['fechafin']);
        $fechaFinal = $fec[2].'-'.$fec[1].'-'.$fec[0];
        
        $sql_recaudos = "SELECT * FROM srvrecibo_caja WHERE estado = 'S' AND fecha BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY consecutivo ASC";
        $row_recaudos = mysqli_fetch_all(mysqli_query($linkbd, $sql_recaudos), MYSQLI_ASSOC);
        
        $sql_acuerdos = "SELECT * FROM srvacuerdos_pago WHERE estado != 'N' AND fecha BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY id ASC";
        $row_acuerdos = mysqli_fetch_all(mysqli_query($linkbd, $sql_acuerdos), MYSQLI_ASSOC);

        $sql_anticipos = "SELECT * FROM srvrecaudo_anticipo WHERE estado != 'N' AND fecha BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY id ASC";
        $row_anticipos = mysqli_fetch_all(mysqli_query($linkbd, $sql_anticipos), MYSQLI_ASSOC);
    }

    $i = 3;

    foreach ($row_recaudos as $recaudo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $recaudo[consecutivo] AND tipo_comp = 30 AND cuenta LIKE '11%'";
		$rowComprobante = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobante));
        $diferencia = $recaudo["valor_pago"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Recaudo factura", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $recaudo["consecutivo"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", date('d-m-Y',strtotime($recaudo['fecha'])), PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $recaudo['tipo_pago'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $recaudo['valor_pago'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("F$i", $rowComprobante['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("G$i", $diferencia, PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);

        $i++;    
    }

    foreach ($row_acuerdos as $acuerdo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $acuerdo[id] AND tipo_comp = 39 AND cuenta LIKE '11%'";
		$rowComprobante = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobante));
        $diferencia = $acuerdo["valor_abono"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Acuerdo de pago", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $acuerdo["id"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", date('d-m-Y',strtotime($acuerdo['fecha'])), PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $acuerdo['medio_pago'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $acuerdo['valor_abono'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("F$i", $rowComprobante['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("G$i", $diferencia, PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);

        $i++;    
    }

    foreach ($row_anticipos as $anticipo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $anticipo[id] AND tipo_comp = 40 AND cuenta LIKE '11%'";
		$rowComprobante = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobante));
        $diferencia = $anticipo["valor_total"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Anticipo", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $anticipo["id"], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", date('d-m-Y',strtotime($anticipo['fecha'])), PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $anticipo['recaudo_en'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $anticipo['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("F$i", $rowComprobante['valor_total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("G$i", $diferencia, PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);

        $i++;    
    }

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="informe_recaudos.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
	$objWriter->save('php://output');
	exit;
?>