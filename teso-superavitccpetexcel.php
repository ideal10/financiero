<?php  
	require __DIR__ . '/vendor/autoload.php';
	require "comun.inc";
	require "funciones.inc";
	session_start(); 
	$objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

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
		->mergeCells('A1:F1')
		->mergeCells('A2:F2')
		->setCellValue('A1', 'TESORERÍA - RECAUDO')
		->setCellValue('A2', 'SUPERAVIT CCPET');
		$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")
		-> getFill ()
		-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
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
		-> applyFromArray (array ( 'horizontal'  =>  PhpOffice\PhpSpreadsheet\Style\Alignment :: HORIZONTAL_CENTER ,) );
		$objPHPExcel-> getActiveSheet ()
		-> getStyle ('A3:F3')
		-> getAlignment ()
		-> applyFromArray (array ( 'horizontal'  =>  PhpOffice\PhpSpreadsheet\Style\Alignment :: VERTICAL_JUSTIFY ,) ); 
		$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2")
		-> getFill ()
		-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
		$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A3:F3")
		-> getFill ()
		-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('22C6CB');
		$borders = array(
			'borders' => array(
				'allborders' => array(
					'style' => PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
				'color' => array('argb' => 'FF000000'),
				)
			),
		);
		$objPHPExcel->getActiveSheet()->getStyle('A1:F1')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A2:F2')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A3:F3')->applyFromArray($borders);
		$objWorksheet = $objPHPExcel->getActiveSheet();

	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A3', 'ID')
	->setCellValue('B3', 'Acuerdo')
	->setCellValue('C3', 'Concepto')
	->setCellValue('D3', 'Fecha')
	->setCellValue('E3', 'Valor')
	->setCellValue('F3', 'Estado');

	$i = 4;

	for($x = 0; $_POST['idE'] != null && $x < count($_POST['idE']); $x++ )
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['idE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", $_POST['acuerdoE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("C$i", $_POST['conceptoE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['fechaE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['valorE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['estadoE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:F$i")->applyFromArray($borders);
		$i++;
	}

	//----Propiedades de la hoja
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('Superavit CCPET');
	$objPHPExcel->setActiveSheetIndex(0);

	//----Guardar documento----
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="Teso-Recaudo-Superavit-CCPET.xlsx"');
	header('Cache-Control: max-age=0');
	
	$objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;

?>