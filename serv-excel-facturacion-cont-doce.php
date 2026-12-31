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
		->setTitle("Listado de recaudo anticipos")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:D1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Listado de facturas contabilidad');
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
		-> getStyle ("A2:D2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:D2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Código de factura')
        ->setCellValue('B2', 'Fecha')
        ->setCellValue('C2', 'Codigo de usuario')
        ->setCellValue('D2', 'Valor de factura contabilidad');     
	$i=3;
    
	for($ii=0;$ii<count ((array) $_POST['numeroFactura']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", (float) $_POST['numeroFactura'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", $_POST['fecha'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['codUsuario'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", (float) $_POST['valorFactura'][$ii], DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:D$i")->applyFromArray($borders);

        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="ListadoFacturasContabilidad.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>