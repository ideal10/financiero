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
		->setTitle("Reporte facturacion")
		->setSubject("SRV")
		->setDescription("SRV")
		->setKeywords("SRV")
		->setCategory("Servicios publicos");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:H1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Reporte facturación');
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
		-> getStyle ("A2:H2")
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

	$objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Periodo')
        ->setCellValue('B2', 'Servicio')
        ->setCellValue('C2', 'Cargo fijo')
        ->setCellValue('D2', 'Subsidio cargo fijo')
        ->setCellValue('E2', 'Consumo')   
		->setCellValue('F2', 'Subsidio consumo')   
        ->setCellValue('G2', 'Contribución')
        ->setCellValue('H2', 'Total');

	$i=3;
    
	for($ii=0;$ii<count ((array) $_POST['periodo']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['periodo'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['servicio'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['cargoFijo'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['subCargoFijo'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['consumo'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['subConsumo'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['contribucion'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['total'][$ii], DataType :: TYPE_STRING);
		
     
        $objPHPExcel->getActiveSheet()->getStyle("A$i:H$i")->applyFromArray($borders);
		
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
    
	$objPHPExcel->getActiveSheet()->setTitle('SERV');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="reporteFacturacion.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>