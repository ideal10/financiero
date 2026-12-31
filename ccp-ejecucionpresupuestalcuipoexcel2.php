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

if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	$nombretablatemporal = $_SESSION['tablatemporal']."EP";
	if($_GET['programatico'] == ''){$vprogematico = 'NO APLICA';}
	else {$vprogematico = $_GET['programatico'];}
	if($_GET['cpc'] == ''){$vcpc = 'NO APLICA';}
	else {$vcpc = $_GET['cpc'];}
	$sqlver="
	SELECT id, codigocuenta, nombrecuenta, seccpresupuestal, vigenciagastos, programatico, bpin, cpc, fuente, situacionfondo, politicapublica, tercerochip, compromisos, obligaciones, pagos, tipotabla, fuente2, cpc2, programatico2, disponibilidad, apropiacionini, apropiaciondef, adiciones, reducciones, trascredito, trascontracredito
	FROM $nombretablatemporal
	WHERE codigocuenta = '".$_GET['cuenta']."'AND seccpresupuestal = '".$_GET['seccpresupuestal']."' AND programatico = '$vprogematico' AND cpc = '$vcpc' AND fuente2 = '".$_GET['fuente']."' AND bpin = '".$_GET['bpin']."' AND vigenciagastos = '".$_GET['vigengasto']."'
	ORDER BY id ASC";
	$resver = mysqli_query($linkbd,$sqlver);
	while ($rowver = $resver instanceof \mysqli_result ? mysqli_fetch_row($resver) : null)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $rowver[1], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $rowver[2], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $rowver[4], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $rowver[3], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i","$rowver[18] ($rowver[5])", DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i","$rowver[17] ($rowver[7])", DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i","$rowver[16] ($rowver[8])", DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $rowver[6], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", $rowver[9], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$i", $rowver[10], DataType :: TYPE_STRING)
		->setCellValueExplicit ("K$i", $rowver[11], DataType :: TYPE_STRING)
		->setCellValueExplicit ("L$i", (float) $rowver[20], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M$i", (float) $rowver[22], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("N$i", (float) $rowver[23], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("O$i", (float) $rowver[24], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("P$i", (float) $rowver[25], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Q$i", (float) $rowver[21], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("R$i", (float) $rowver[19], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("S$i", (float) $rowver[12], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("T$i", (float) $rowver[13], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("U$i", (float) $rowver[14], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("V$i", $rowver[15], DataType :: TYPE_STRING);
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