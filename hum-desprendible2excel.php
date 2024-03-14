<?php  
	require_once 'PHPExcel/Classes/PHPExcel.php';
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	$objPHPExcel = new PHPExcel();
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("Reporte General de Descuentos")
		->setSubject("Nomina")
		->setDescription("Nomina")
		->setKeywords("Nomina")
		->setCategory("Gestion Humana");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:X1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'REPORTE');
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
		-> getStyle ("A2:X2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:X2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
		->setCellValue('A2', 'UNIDAD EJECUTORA')
		->setCellValue('B2', 'CARGO')
		->setCellValue('C2', 'DOCUMENTO')
		->setCellValue('D2', 'FUNCIONARIO')
		->setCellValue('E2', 'ASIGNACIÓN BÁSICA ANUAL')
		->setCellValue('F2', 'GASTOS DE REPRESENTACIÓN ANUAL')
		->setCellValue('G2', 'PRIMA TÉCNICA ANUAL')
		->setCellValue('H2', 'PRIMA DE GESTIÓN ANUAL')
		->setCellValue('I2', 'PRIMA DE LOCALIZACIÓN ANUAL')
		->setCellValue('J2', 'PRIMA DE RIESGO ANUAL')
        ->setCellValue('K2', 'PRIMA EXTRAORDINARIA ANUAL')
        ->setCellValue('L2', 'PRIMA O SUBSID ALIMENTAC ANUAL')
        ->setCellValue('M2', 'AUXILIO DE TRANSPORTE ANUAL')
        ->setCellValue('N2', 'PRIMA DE ANTIGÜEDAD ANUAL')
        ->setCellValue('O2', 'BONIFICACIÓN DIRECCIÓN ANUAL')
        ->setCellValue('P2', 'PRIMA DE SERVICIOS ANUAL')
        ->setCellValue('Q2', 'PRIMA DE NAVIDAD ANUAL')
        ->setCellValue('R2', 'BONIFIC POR SERVICIOS ANUAL')
        ->setCellValue('S2', 'BONIFIC DE RECREACIÓN ANUAL')
        ->setCellValue('T2', 'BONIFIC GESTIÓN TERRITORIA ANUAL')
        ->setCellValue('U2', 'PRIMA DE VACACIONES ANUAL')
        ->setCellValue('V2', 'OTRAS PRIMAS ANUAL')
        ->setCellValue('W2', 'CESANTÍAS ANUAL')
        ->setCellValue('X2', 'INTERESES SOBRE CESANTÍAS ANUAL');
	
	
	while ($row =mysqli_fetch_row($resp)){
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $row[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", $nomdesc, PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $row[4], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $nemp, PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $fechar, PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $row[5], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", $row[8], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$i", $cuotaf, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("I$i", $row[6], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("J$i", $varestado, PHPExcel_Cell_DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:J$i")->applyFromArray($borders);
		$i++;
	}
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('X')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('REPORTE');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="REPORTE GENERAL DESCUENTOS.xls"');
header('Cache-Control: max-age=0');

$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>