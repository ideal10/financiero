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
	//define('FORMAT_CURRENCY_PLN_1', '$#,0.00_-');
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
			->setCellValue('A2', 'CUENTA')
			->setCellValue('B2', mb_convert_encoding('DESCRIPCI�N', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('C2', 'VIGENCIA DEL GASTO')
			->setCellValue('D2', mb_convert_encoding('SECCI�N PRESUPUESTAL', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('E2', 'PROGRAMATICO MGA')
			->setCellValue('F2', 'CPC')
			->setCellValue('G2', mb_convert_encoding('FUENTES DE FINANCIACI�N', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('H2', 'BPIN')
			->setCellValue('I2', 'SITUACION DE FONDOS')
			->setCellValue('J2', 'POLITICA PUBLICA')
			->setCellValue('K2', 'TERCEROS CHIP')
			->setCellValue('L2', 'INICIAL')
			->setCellValue('M2', mb_convert_encoding('ADICI�N', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('N2', mb_convert_encoding('REDUCCI�N', 'UTF-8', 'ISO-8859-1'))
			->setCellValue('O2', 'CREDITO')
			->setCellValue('P2', 'CONTRACREDITO')
			->setCellValue('Q2', 'DEFINITIVO')
			->setCellValue('R2', 'DISPONIBILIDAD')
			->setCellValue('S2', 'COMPROMISOS')
			->setCellValue('T2', 'OBLIGACIONES')
			->setCellValue('U2', 'PAGOS')
			->setCellValue('V2', 'SALDO');
	$i=3;
	$nombretablatemporal = $_SESSION['tablatemporal']."EP";
	$critSecc = '';
	if($_POST['secpresupuestal'] == '0'){
		$critSecc = '';
	}else{
		$codigo_sec = str_pad($_POST['secpresupuestal'], 2, '0', STR_PAD_LEFT);
		$critSecc = "AND seccpresupuestal = '$codigo_sec'";
	}

	//$codigo_sec = str_pad($_POST['secpresupuestal'], 2, '0', STR_PAD_LEFT);
	if($_POST['unidad_ejecutora']=='0'){$redglobalFilters = [];}
	else {$redglobalFilters = ['code' => (string) $_POST['unidad_ejecutora']];}
	foreach (\App\TenantNetwork::members($redglobalFilters) as $redglobalMember)
	{
		$rowredglobal = [$redglobalMember['codigo'], $redglobalMember['base'], $redglobalMember['nombre']];
		$linkmulti = conectar_Multi($rowredglobal[1]);
		$linkmulti -> set_charset("utf8");
		$sqlmax = "SELECT MAX(version) FROM cuentasccpet";
		$resmax = mysqli_query($linkmulti, $sqlmax);
		$rowmax = $resmax instanceof \mysqli_result ? mysqli_fetch_row($resmax) : null;
		$maxVersion = $rowmax[0];
		//$sqlty="SELECT DISTINCT vigenciagastos FROM $nombretablatemporal WHERE codigocuenta LIKE '$rowcta[0]%' AND seccpresupuestal = '$rowredglobal[0]'";
		//$resty = mysqli_query($linkbd,$sqlty);
		//while ($rowty = mysqli_fetch_row($resty))
		$rowty[0]="-";
		{
			$sqlcta ="SELECT codigo, tipo, nombre FROM cuentasccpet WHERE version='$maxVersion' AND municipio=1 ORDER BY id ASC";
			$rescta = mysqli_query($linkmulti,$sqlcta);
			while ($rowcta = $rescta instanceof \mysqli_result ? mysqli_fetch_row($rescta) : null)
			{
				if($rowcta[1]=='A')
				{
					$sqlver="
					SELECT SUM(apropiacionini), SUM(adiciones), SUM(reducciones), SUM(trascredito), SUM(trascontracredito), SUM(apropiaciondef), SUM(disponibilidad), SUM(compromisos), SUM(obligaciones), SUM(pagos), seccpresupuestal
					FROM $nombretablatemporal
					WHERE codigocuenta LIKE '$rowcta[0]%' $critSecc ";
					$resver = mysqli_query($linkbd,$sqlver);
					$rowver = $resver instanceof \mysqli_result ? mysqli_fetch_row($resver) : null;
					if(($rowver[0] > 0) || ($rowver[1] > 0) || ($rowver[2] > 0) || ($rowver[3] > 0) || ($rowver[4] > 0) || ($rowver[5] > 0) || ($rowver[6] > 0) || ($rowver[7] > 0) || ($rowver[8] > 0) || ($rowver[9] > 0))
					{
						$saldopresu = $rowver[5] - $rowver[6];
						$objPHPExcel->setActiveSheetIndex(0)
						->setCellValueExplicit ("A$i", $rowcta[0], DataType :: TYPE_STRING)
						->setCellValueExplicit ("B$i", $rowcta[2], DataType :: TYPE_STRING)
						->setCellValueExplicit ("C$i", $rowty[0], DataType :: TYPE_STRING)
						->setCellValueExplicit ("D$i", "-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("E$i","-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("F$i","-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("G$i","-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("H$i", "-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("I$i", "-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("J$i", "-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("K$i", "-", DataType :: TYPE_STRING)
						->setCellValueExplicit ("L$i", (float) $rowver[0], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("M$i", (float) $rowver[1], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("N$i", (float) $rowver[2], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("O$i", (float) $rowver[3], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("P$i", (float) $rowver[4], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("Q$i", (float) $rowver[5], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("R$i", (float) $rowver[6], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("S$i", (float) $rowver[7], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("T$i", (float) $rowver[8], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("U$i", (float) $rowver[9], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("V$i", (float) $saldopresu, DataType :: TYPE_NUMERIC);
						$objPHPExcel->getActiveSheet()->getStyle("L$i:V$i")->getNumberFormat()->setFormatCode(FORMAT_CURRENCY_PLN_1);
						$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->applyFromArray($borders);
						$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->getFont()->setBold(true);
						$objPHPExcel->getActiveSheet()->getStyle ("A$i:V$i")->getFill()->setFillType(Fill :: FILL_SOLID)-> getStartColor()->setRGB ('B4BEC8');
						if($saldopresu < 0)
						{
							$objPHPExcel->getActiveSheet()->getStyle ("Q$i:R$i")->getFill()->setFillType(Fill :: FILL_SOLID)-> getStartColor()->setRGB ('FA6666');
							$objPHPExcel->getActiveSheet()->getStyle ("V$i:V$i")->getFill()->setFillType(Fill :: FILL_SOLID)-> getStartColor()->setRGB ('FA6666');
						}
						$i++;
					}
				}
				else
				{
					$sqlver="
					SELECT id, codigocuenta, nombrecuenta, unidadejecutora, vigenciagastos, programatico, bpin, cpc, fuente, situacionfondo, politicapublica, tercerochip, SUM(compromisos), SUM(obligaciones), SUM(pagos), fuente2, cpc2, programatico2, SUM(disponibilidad), SUM(apropiacionini), SUM(apropiaciondef), SUM(adiciones), SUM(reducciones), SUM(trascredito), SUM(trascontracredito), seccpresupuestal
					FROM $nombretablatemporal
					WHERE codigocuenta = '$rowcta[0]' $critSecc
					GROUP BY codigocuenta, seccpresupuestal, programatico2,	 bpin, cpc2, fuente2, bpin, vigenciagastos
					ORDER BY seccpresupuestal, vigenciagastos, id ASC";
					$resver = mysqli_query($linkbd,$sqlver);
					while ($rowver = $resver instanceof \mysqli_result ? mysqli_fetch_row($resver) : null)
					{
						$saldopresu = $rowver[20] - $rowver[18];
						$objPHPExcel->setActiveSheetIndex(0)
						->setCellValueExplicit ("A$i", $rowver[1], DataType :: TYPE_STRING)
						->setCellValueExplicit ("B$i", $rowver[2], DataType :: TYPE_STRING)
						->setCellValueExplicit ("C$i", $rowver[4], DataType :: TYPE_STRING)
						->setCellValueExplicit ("D$i", $rowver[25], DataType :: TYPE_STRING)
						->setCellValueExplicit ("E$i","$rowver[17] ($rowver[5])", DataType :: TYPE_STRING)
						->setCellValueExplicit ("F$i","$rowver[16] ($rowver[7])", DataType :: TYPE_STRING)
						->setCellValueExplicit ("G$i","$rowver[15] ($rowver[8])", DataType :: TYPE_STRING)
						->setCellValueExplicit ("H$i", $rowver[6], DataType :: TYPE_STRING)
						->setCellValueExplicit ("I$i", $rowver[9], DataType :: TYPE_STRING)
						->setCellValueExplicit ("J$i", $rowver[10], DataType :: TYPE_STRING)
						->setCellValueExplicit ("K$i", $rowver[11], DataType :: TYPE_STRING)
						->setCellValueExplicit ("L$i", (float) $rowver[19], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("M$i", (float) $rowver[21], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("N$i", (float) $rowver[22], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("O$i", (float) $rowver[23], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("P$i", (float) $rowver[24], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("Q$i", (float) $rowver[20], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("R$i", (float) $rowver[18], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("S$i", (float) $rowver[12], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("T$i", (float) $rowver[13], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("U$i", (float) $rowver[14], DataType :: TYPE_NUMERIC)
						->setCellValueExplicit ("V$i", (float) $saldopresu, DataType :: TYPE_NUMERIC);
						$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->applyFromArray($borders);
						$objPHPExcel->getActiveSheet()->getStyle("L$i:V$i")->getNumberFormat()->setFormatCode(FORMAT_CURRENCY_PLN_1);
						if($saldopresu < 0)
						{
							$objPHPExcel->getActiveSheet()->getStyle ("Q$i:R$i")->getFill()->setFillType(Fill :: FILL_SOLID)-> getStartColor()->setRGB ('FA6666');
							$objPHPExcel->getActiveSheet()->getStyle ("V$i:V$i")->getFill()->setFillType(Fill :: FILL_SOLID)-> getStartColor()->setRGB ('FA6666');
						}
						$i++;
					}
				}
			}
		}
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
	$objPHPExcel->getActiveSheet()->getColumnDimension('v')->setAutoSize(true);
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