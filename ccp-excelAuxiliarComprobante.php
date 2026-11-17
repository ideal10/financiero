<?php
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Font;

	require "comun.inc";
	require "funciones.inc";
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();

	$objPHPExcel = new Spreadsheet();
	
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("TRASLADO PRESUPUESTAL")
		->setSubject("CCP")
		->setDescription("CCP")
		->setKeywords("CCP")
		->setCategory("PRESUPUESTO CCP");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:L1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Auxiliar por comprobante '.$_POST['tipo_comp'] . " " . $_POST['fechaIni'] . " - " . $_POST['fechaFin']);
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_BLACK);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(Alignment::VERTICAL_CENTER);
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:L2")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")	
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$borders = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['argb' => 'FF000000'],
			]
		],
	];
	$objPHPExcel->getActiveSheet()->getStyle('A2:L2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Num. comprobante')
        ->setCellValue('B2', 'Fecha')
        ->setCellValue('C2', 'Objeto')
        ->setCellValue('D2', 'Tipo mov')
        ->setCellValue('E2', 'Cuenta')
        ->setCellValue('F2', 'CPC')
        ->setCellValue('G2', 'Valor')
        ->setCellValue('H2', 'Valor reversado')
        ->setCellValue('I2', 'CDP')
        ->setCellValue('J2', 'RP')
        ->setCellValue('K2', 'CXP')
        ->setCellValue('L2', 'Egreso');     
	$i=3;
    
	for($ii=0;$ii<count ((array) $_POST['numComprobante']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['numComprobante'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['fecha'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['objeto'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['tipoMov'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['cuenta'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$i", $_POST['cpc'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", (float) $_POST['valor'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $_POST['valorReversado'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", $_POST['cdp'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['rp'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", $_POST['cxp'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("L$i", $_POST['egreso'][$ii], DataType :: TYPE_STRING);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:L$i")->applyFromArray($borders);

        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth('20');
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth('20');

	$objPHPExcel->getActiveSheet()->setTitle('CCP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="auxiliarComprobante.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>