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
	if (session_status() === PHP_SESSION_NONE) { session_start(); }

	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("Reporte Predial")
		->setSubject("Tesoreria")
		->setDescription("Tesoreria")
		->setKeywords("Tesoreria")
		->setCategory("Tesoreria");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:O1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'PREDIAL');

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
		-> getStyle ("A2:O2")	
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:O2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A2', 'CODIGO CATASTRAL')
	->setCellValue('B2', 'AVALUO')
	->setCellValue('C2', 'VIGENCIA')
	->setCellValue('D2', 'CC/NIT')
	->setCellValue('E2', 'TERCERO')
	->setCellValue('F2', 'PREDIAL')
	->setCellValue('G2', 'INTERESES PREDIAL')
	->setCellValue('H2', 'DESCUENTO INTERESES')
	->setCellValue('I2', 'SOBRETASA BOMBERIL')
	->setCellValue('J2', 'INTERES BOMBERIL')
	->setCellValue('K2', 'SOBRETASA AMBIENTAL')
	->setCellValue('L2', 'INTERES AMBIENTAL')
	->setCellValue('M2', 'DESCUENTO')
	->setCellValue('N2', 'TOTAL A PAGAR')
	->setCellValue('O2', 'ESTADO');
	
	$i=3;
	for($xx=0; $xx<count((array) $_POST['codCatastral']); $xx++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['codCatastral'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['avaluo'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['vigencia'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['tercero'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['nomTercero'][$xx]), DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['predial'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['intPredial'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['descInteresPredial'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", $_POST['bomberil'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$i", $_POST['intBomberil'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("K$i", $_POST['ambiental'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("L$i", $_POST['intAmbiental'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("M$i", $_POST['descuento'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("N$i", $_POST['totalAPagar'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("O$i", $_POST['estado'][$xx], DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:O$i")->applyFromArray($borders);
		$i++;
	}
		
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth('30');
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
	$objPHPExcel->getActiveSheet()->setTitle('PREDIAL');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="REPORTE PREDIAL.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>