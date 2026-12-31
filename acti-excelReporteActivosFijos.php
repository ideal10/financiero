<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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
		->setTitle("REPORTE DE ACTIVOS")
		->setSubject("ACTI")
		->setDescription("ACTI")
		->setKeywords("ACTI")
		->setCategory("ACTIVOS FIJOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:P1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Reporte de activos fijos');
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
		-> getStyle ("A2:P2")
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

    $borders2 = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['argb' => 'FF000000'],
			]
		],
        'font' => [
            'bold' => true
        ],
	];

	$objPHPExcel->getActiveSheet()->getStyle('A2:P2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Placa')
        ->setCellValue('B2', 'Nombre')
        ->setCellValue('C2', 'Fecha creación')
        ->setCellValue('D2', 'Fecha compra')
        ->setCellValue('E2', 'Fecha activación')   
		->setCellValue('F2', 'Clase')   
        ->setCellValue('G2', 'Grupo')
        ->setCellValue('H2', 'Tipo')
		->setCellValue('I2', 'Dependencia')
		->setCellValue('J2', 'Ubicación')
		->setCellValue('K2', 'Responsable')
        ->setCellValue('L2', 'Valor activo en modulo')
		->setCellValue('M2', 'Valor activo en contabilidad')
        ->setCellValue('N2', 'Valor depreciado')
        ->setCellValue('O2', 'Valor correción')
        ->setCellValue('P2', 'Valor por depreciar');

	$i=3;
    
	for($ii=0;$ii<count ((array) $_POST['placa']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['placa'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['nombre'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['fechaCreacion'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['fechaCompra'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['fechaActivacion'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['clase'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['grupo'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['tipo'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", $_POST['dependencia'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$i", $_POST['ubicacion'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("K$i", $_POST['responsable'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("L$i", (float) $_POST['valorActivoModulo'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M$i", (float) $_POST['valorActivo'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$i", (float) $_POST['valorDepreciado'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("O$i", (float) $_POST['valorCorrecion'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("P$i", (float) $_POST['ValorXDepreciar'][$ii], DataType :: TYPE_NUMERIC);
		
        if ($_POST['placa'][$ii] == "") {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:P$i")->applyFromArray($borders2);
        }
        else {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:P$i")->applyFromArray($borders);
        }
		
        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth("30");
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth("20");
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth("20");
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth("20");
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

	$objPHPExcel->getActiveSheet()->setTitle('ACTI');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="reporteDeActivoFijos.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>