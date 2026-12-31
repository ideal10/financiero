<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;

	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$objPHPExcel = new Spreadsheet();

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
	-> setFillType (Fill :: FILL_SOLID)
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
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ('A3:W3')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:X3")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('22C6CB');
	$borders = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
			'color' => ['argb' => 'FF000000'],
			]
		],
	];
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
		
		->setCellValueExplicit ("A$i", (float) $registro['codigo'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", (float) $registro['periodo'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("C$i", $registro['fecha'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", (float) $registro['contribuyente'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("E$i", $registro['nombre'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", (float) $registro['industria'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) $registro['avisos'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$i", (float) $registro['bomberil'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("I$i", (float) $registro['retenciones'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("J$i", (float) $registro['sanciones'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("K$i", (float) $registro['intereses'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("L$i", (float) $registro['interes_ica'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M$i", (float) $registro['interes_avisos'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("N$i", (float) $registro['interes_bomberil'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("O$i", (float) $registro['anticipo_vigencia_anterior'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("P$i", (float) $registro['anticipo_vigencia_actual'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Q$i", (float) $registro['saldo_afavor_periodo_anterior'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("R$i", (float) $registro['descuento_ica'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("S$i", (float) $registro['descuento_avisos'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("T$i", (float) $registro['descuento_bomberil'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("U$i", (float) $registro['pago_voluntario'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("V$i", (float) $registro['autoretencion'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("W$i", (float) $registro['valor'], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("X$i", $registro['estado'], DataType :: TYPE_STRING);
		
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
$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;
?>