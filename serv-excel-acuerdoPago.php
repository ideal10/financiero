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
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("Listaod de recaudos")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:M1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Listado de acuerdos de pago');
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:M2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Código de acuerdo')
        ->setCellValue('B2', 'Código de usuario')
        ->setCellValue('C2', 'Documento de suscriptor')
        ->setCellValue('D2', 'Nombre de suscriptor')
        ->setCellValue('E2', 'Número de factura')
        ->setCellValue('F2', 'Valor de factura')
        ->setCellValue('G2', 'Valor de abono')
        ->setCellValue('H2', 'Valor de acuerdo')
        ->setCellValue('I2', 'Numero de cuotas')
        ->setCellValue('J2', 'Valor de cuota')
		->setCellValue('K2', 'Cuotas facturadas')
		->setCellValue('L2', 'Fecha acuerdo')
		->setCellValue('M2', 'Estado de acuerdo');     
	$i=3;
    
	for($ii=0;$ii<count ((array) $_POST['codigoAcuerdo']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", (float) $_POST['codigoAcuerdo'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", $_POST['codigoUsuario'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['documento'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['suscriptor'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", (float) $_POST['numeroFactura'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("F$i", (float) $_POST['valorFactura'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) $_POST['valorAbono'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $_POST['valorAcuerdo'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", (float) $_POST['numeroCuotas'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("J$i", (float) $_POST['valorCuota'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("K$i", (float) $_POST['cuotasLiquidadas'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("L$i", $_POST['fechaAcuerdo'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("M$i", $_POST['estadoAcuerdo'][$ii], DataType :: TYPE_STRING);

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
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="Listado de acuerdos de pago.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>