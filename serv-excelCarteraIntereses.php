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
		->setTitle("Cartera general por usuario")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:M1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Informe de capital e intereses discriminado por usuario');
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
		-> getStyle ("A2:M2")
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
        ->setCellValue('A2', 'Código de usuario')
        ->setCellValue('B2', 'Documento')
        ->setCellValue('C2', 'Nombre completo')
        ->setCellValue('D2', 'Estrato')
		->setCellValue('E2', 'Barrio')
        ->setCellValue('F2', 'AC Capital')
        ->setCellValue('G2', 'AC Interes')
        ->setCellValue('H2', 'ALC Capital')
        ->setCellValue('I2', 'ALC Interes')
        ->setCellValue('J2', 'Aseo Capital')
        ->setCellValue('K2', 'Aseo Interes')
        ->setCellValue('L2', 'Días mora')
        ->setCellValue('M2', 'Valor Totalizado');     
	$i=3;
    
	for($ii=0;$ii<count ((array) $_POST['codigoUsuario']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['codigoUsuario'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['documento'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['nombreCompleto'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("D$i", $_POST['estrato'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['direccion'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$i", (float) $_POST['acueductoC'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("G$i", (float) $_POST['acueductoI'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $_POST['alcantarilladoC'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", (float) $_POST['alcantarilladoI'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("J$i", (float) $_POST['aseoC'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("K$i", (float) $_POST['aseoI'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("L$i", (float) $_POST['mora'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$i", (float) $_POST['total'][$ii], DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:M$i")->applyFromArray($borders);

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
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
    $fecha = date("d-m-Y");
    $nombreArchivo = "informeCapitaleInteres_" . $fecha . ".xlsx";
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename='.$nombreArchivo);
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>