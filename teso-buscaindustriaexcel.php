<?php
	require_once 'PHPExcel/Classes/PHPExcel.php';
	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$objPHPExcel = new PHPExcel();

	//----Propiedades----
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
	->mergeCells('A1:X1')
	->mergeCells('A2:X2')
	->setCellValue('A1', 'TESORERÍA - RECAUDO')
	->setCellValue('A2', 'LIQUIDACIÓN INDUSTRIA Y COMERCIO');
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
	-> getStyle ('A3:W3')
	-> getAlignment ()
	-> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) ); 
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:X3")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('22C6CB');
	$borders = array(
		'borders' => array(
			'allborders' => array(
				'style' => PHPExcel_Style_Border::BORDER_THIN,
			'color' => array('argb' => 'FF000000'),
			)
		),
	);
	$objPHPExcel->getActiveSheet()->getStyle('A1:W1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:W2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:W3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();

	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A3', 'Código')
	->setCellValue('B3', 'Periodo liquidado')
	->setCellValue('C3', 'Fecha')
	->setCellValue('D3', 'Documento')
	->setCellValue('E3', 'Nombre')
	->setCellValue('F3', 'Valor Industria')
	->setCellValue('G3', 'Valor Avisos')
	->setCellValue('H3', 'Valor bomberil')
	->setCellValue('I3', 'Retenciones')
	->setCellValue('J3', 'Sanciones')
	->setCellValue('K3', 'Intereses')
	->setCellValue('L3', 'Intereses ica')
	->setCellValue('M3', 'Intereses Avisos')
	->setCellValue('N3', 'Intereses Bomberil')
	->setCellValue('O3', 'Anticipo Vigencia Anterior')
	->setCellValue('P3', 'Anticipo Vigencia Actual')
	->setCellValue('Q3', 'Saldo a Favor Periodo Anterior')
	->setCellValue('R3', 'descuentos ica')
	->setCellValue('S3', 'descuentos Avisos')
	->setCellValue('T3', 'descuentos Bomberil')
	->setCellValue('U3', 'Pago Voluntario')
	->setCellValue('V3', 'Autoretencion')
	->setCellValue('W3', 'Valor Total')
	->setCellValue('X3', 'Estado');

	$i = 4;

	foreach ($_SESSION['infoIndustria'] as $registro){

		$objPHPExcel->setActiveSheetIndex(0)
		
		->setCellValueExplicit ("A$i", $registro['codigo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", $registro['periodo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("C$i", $registro['fecha'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $registro['contribuyente'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("E$i", $registro['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $registro['industria'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", $registro['avisos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$i", $registro['bomberil'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("I$i", $registro['retenciones'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("J$i", $registro['sanciones'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("K$i", $registro['intereses'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("L$i", $registro['interes_ica'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M$i", $registro['interes_avisos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("N$i", $registro['interes_bomberil'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("O$i", $registro['anticipo_vigencia_anterior'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("P$i", $registro['anticipo_vigencia_actual'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Q$i", $registro['saldo_afavor_periodo_anterior'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("R$i", $registro['descuento_ica'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("S$i", $registro['descuento_avisos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("T$i", $registro['descuento_bomberil'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("U$i", $registro['pago_voluntario'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("V$i", $registro['autoretencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("W$i", $registro['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("X$i", $registro['estado'], PHPExcel_Cell_DataType :: TYPE_STRING);
		
		$objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders);
		
		$i++;

	}
	
	//----Propiedades de la hoja
	$sheet = $objPHPExcel->getActiveSheet();
	foreach (range('A', 'X') as $col) {
		$sheet->getColumnDimension($col)->setAutoSize(true);
	}
	
	$sheet->setTitle('Teso-Indus-Comer');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Teso-Liquida-Industria-y-Comerc.xlsx"');
header('Cache-Control: max-age=0');
$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
$objWriter->save('php://output');
exit;
?>