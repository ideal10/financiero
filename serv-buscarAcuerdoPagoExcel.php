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
    require "Librerias/core/Helpers.php";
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
		->setTitle("Reporte de acuerdos de pago")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:K1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', "Reporte de acuerdos de pago");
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
		-> getStyle ("A2:K2")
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

    $acuerdos = json_decode($_POST['datos'], true);
    
	$objPHPExcel->getActiveSheet()->getStyle('A2:K2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Consecutivo')
        ->setCellValue('B2', 'Fecha')
        ->setCellValue('C2', 'Codigo de usuario')
        ->setCellValue('D2', 'Nombre')
        ->setCellValue('E2', 'Numero factura')
        ->setCellValue('F2', 'Valor factura')
		->setCellValue('G2', 'Valor abono')
		->setCellValue('H2', 'N cuotas')
		->setCellValue('I2', 'Valor cuota')
		->setCellValue('J2', 'Cuotas facturadas')
        ->setCellValue('K2', 'Estado acuerdo');     
	$i=3;
    
	foreach ($acuerdos as $key => $acuerdo) {

		// $cuotas = $acuerdo["cuotasFacturadas"]."/".$acuerdo["numCuotas"];
		$objPHPExcel->setActiveSheetIndex(0)

		->setCellValueExplicit ("A$i", $acuerdo["codAcuerdo"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $acuerdo["fecha"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $acuerdo["codUsuario"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $acuerdo["nombre"], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $acuerdo["numFactura"], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$i", (float) $acuerdo["valueFactura"], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) $acuerdo["valueAbono"], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$i", $acuerdo["cuotasFacturadas"]."/".$acuerdo["numCuotas"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", (float) $acuerdo["valueCuota"], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("J$i", (float) $acuerdo["numCuotasFacturadas"], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("K$i", $acuerdo["estado_acuerdo"], DataType :: TYPE_STRING);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:K$i")->applyFromArray($borders);

        $i++;
	}


	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth("40");
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="reporteacuerdospago.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>