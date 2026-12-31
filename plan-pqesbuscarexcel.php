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
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("REPORTE PQRS")
		->setSubject("PQRS")
		->setDescription("PQRS")
		->setKeywords("PQRS")
		->setCategory("Planeación estratégica");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:M1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'REPORTE PQRS DEPENDENCIA: '.$_POST['nomdep']);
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
			->setCellValue('A2', 'No')
			->setCellValue('B2', 'CLASIFICACIÓN')
			->setCellValue('C2', 'RECEPCIÓN')
			->setCellValue('D2', 'No RAD')
			->setCellValue('E2', 'FECHA RAD')
			->setCellValue('F2', 'DOCUMENTO')
			->setCellValue('G2', 'NOMBRE')
			->setCellValue('H2', 'ASUNTO')
			->setCellValue('I2', 'CARGO')
			->setCellValue('J2', 'TRATAMIENTO')
			->setCellValue('K2', 'RESPUESTA')
			->setCellValue('L2', 'FECHA RESP')
			->setCellValue('M2', 'FECHA LIMITE');
	$i=3;count ((array) $_POST['tpclasifica']);
	for($ii=0;$ii<count ((array) $_POST['tpclasifica']);$ii++){
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $ii+1, DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['tpclasifica'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['tprecep'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['numradicado'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['fecharadicado'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['numdocumento'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['nomsolicitante'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['descradicado'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", $_POST['nomcargo'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$i", $_POST['desctratamiento'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("K$i", $_POST['descrespuesta'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("L$i", $_POST['fecharespuesta'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("M$i", $_POST['fechalimite'][$ii], DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:M$i")->applyFromArray($borders);
		$i++;
	}
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('PQRS');
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="Reporte PQRS.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>