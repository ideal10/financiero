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

	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	date_default_timezone_set("America/Bogota");
	
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("Liquidacion de Nomina")
		->setSubject("Nomina")
		->setDescription("Nomina")
		->setKeywords("Nomina")
		->setCategory("Gestion Humana");
	define('FORMAT_CURRENCY_PLN_1', '$ #,0_-');
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:V1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'EJECUCION PRESUPUESTAL CUIPO PERIODO: '.$_POST['fechai'].' Al '.$_POST['fechaf']);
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
		-> getStyle ("A2:V2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:V2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A2', 'Cuenta')
			->setCellValue('B2', mb_convert_encoding('Descripción', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('C2', 'Vigencia Del Gasto')
			->setCellValue('D2', mb_convert_encoding('Sección Ppresupuestal', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('E2', 'Programatico MGA')
			->setCellValue('F2', 'CPC')
			->setCellValue('G2', 'Fuentes')
			->setCellValue('H2', 'BPIN')
			->setCellValue('I2',  mb_convert_encoding('Situación de Fondos', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('J2', 'Politica Publica')
			->setCellValue('K2', 'Tercero CHIP')
			->setCellValue('L2', 'Inicial')
			->setCellValue('M2', mb_convert_encoding('Adición', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('N2', mb_convert_encoding('Reducción', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('O2', 'Credito')
			->setCellValue('P2', 'Contracredito')
			->setCellValue('Q2', 'Definitivo')
			->setCellValue('R2', 'Disponibilidad')
			->setCellValue('S2', 'Compromisos')
			->setCellValue('T2', 'Obligaciones')
			->setCellValue('U2', 'Pagos')
			->setCellValue('V2', 'Tipo Tabla');
	$i=3;
	for($ii=0;$ii<count ((array) $_POST['infpcelda01']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['infpcelda01'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['infpcelda02'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['infpcelda03'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['infpcelda04'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['infpcelda05'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['infpcelda06'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['infpcelda07'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['infpcelda08'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", $_POST['infpcelda09'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$i", $_POST['infpcelda10'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("K$i", $_POST['infpcelda11'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("L$i", (float) $_POST['infpcelda12'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M$i", (float) $_POST['infpcelda13'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("N$i", (float) $_POST['infpcelda14'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("O$i", (float) $_POST['infpcelda15'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("P$i", (float) $_POST['infpcelda16'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Q$i", (float) $_POST['infpcelda17'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("R$i", (float) $_POST['infpcelda18'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("S$i", (float) $_POST['infpcelda19'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("T$i", (float) $_POST['infpcelda20'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("U$i", (float) $_POST['infpcelda21'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("V$i", $_POST['infpcelda22'][$ii], DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle("L$i:U$i")->getNumberFormat()->setFormatCode(FORMAT_CURRENCY_PLN_1);
		$i++;
	}
	//----Propiedades de la hoja 1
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
	$objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('General');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Ejecucionpresupuestal.xlsx"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;

?>