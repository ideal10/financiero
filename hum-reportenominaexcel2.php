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

	require"comun.inc";
	require"funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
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
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:R1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'REPORTE NOMINA No. '.$_POST['nnomina']);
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
		-> getStyle ("A2:R2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:R2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A2', 'No')
			->setCellValue('B2', 'EMPLEADO')
			->setCellValue('C2', 'DOCUMENTO')
			->setCellValue('D2', 'SALARIO BASICO')
			->setCellValue('E2', 'DIAS LIQUIDADOS')
			->setCellValue('F2', 'DIAS NOVEDAD')
			->setCellValue('G2', 'DEVENGADO')
			->setCellValue('H2', 'AUX ALIMENTACION')
			->setCellValue('I2', 'AUX TRANSPORTE')
			->setCellValue('J2', 'OTROS PAGOS')
			->setCellValue('K2', 'TOTAL DEVENGADO')
			->setCellValue('L2', 'SALUD EMPLEADO')
			->setCellValue('M2', 'PENSION EMPLEADO')
			->setCellValue('N2', 'FONDO SOLIDARIDAD')
			->setCellValue('O2', 'RETEFUENTE')
			->setCellValue('P2', 'OTRAS DEDUCCIONES')
			->setCellValue('Q2', 'TOTAL DEDUCCIONES')
			->setCellValue('R2', 'NETO A PAGAR');
	$i=3;
	for($ii=0;$ii<count ((array) $_POST['cont']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['cont'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", mb_convert_encoding($_POST['empleados'][$ii], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", (float) $_POST['docempleados'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("D$i", (float) round($_POST['basico'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("E$i", (float) $_POST['dias'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("F$i", (float) $_POST['diasn'][$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) round($_POST['deveng'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$i", (float) round($_POST['auxali'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("I$i", (float) round($_POST['auxtrans'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("J$i", (float) round($_POST['horas_ex'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("K$i", (float) round($_POST['totaldev'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("L$i", (float) round($_POST['salud'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M$i", (float) round($_POST['pension'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("N$i", (float) round($_POST['fsoli'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("O$i", (float) round($_POST['retefuen'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("P$i", (float) round($_POST['otrasded'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Q$i", (float) round($_POST['totalded'][$ii]), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("R$i", (float) round($_POST['netopag'][$ii]), DataType :: TYPE_NUMERIC);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:R$i")->applyFromArray($borders);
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

	$objPHPExcel->getActiveSheet()->setTitle('Reporte');
	
	
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Reporte de Nomina.xlsx"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;

?>