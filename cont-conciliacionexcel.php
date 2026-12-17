<?php
/**
 * RETIRED: the Excel of the retired cont-buscaconciliacion.php. The Informe
 * Conciliación screen (contabilidad/reportes/informe-conciliacion) now builds
 * it with Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaSpreadsheet; nothing posts here
 * anymore. See docs/es/informe-conciliacion.md.
 */
?>
<?php
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Font;

	require_once __DIR__.'/vendor/autoload.php';
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	ini_set('max_execution_time',36000);
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("Conciliacion Bancaria")
		->setSubject("Contabilidad")
		->setDescription("Contabilidad")
		->setKeywords("Contabilidad")
		->setCategory("Conciliacion");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:H1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'CONCILIACION BANCARIA');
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
		-> getStyle ("A2:H2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A2', 'No')
			->setCellValue('B2', 'CUENTA CONTABLE')
			->setCellValue('C2', 'BANCO')
			->setCellValue('D2', 'SALDO EXTRACTO')
			->setCellValue('E2', 'SALDO EXTRACTO CALC')
			->setCellValue('F2', 'DIFERENCIA')
			->setCellValue('G2', 'SALDO LIBROS')
			->setCellValue('H2', 'ESTADO');
	$i=3;
	for($ii = 0; $ii<count((array) $_POST['concepto1']); $ii++){
		$val = $ii + 1;
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", (float) $val, DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", $_POST['concepto1'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['concepto2'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['concepto3'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['concepto4'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['concepto5'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['concepto6'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['concepto7'][$ii], DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);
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
	$objPHPExcel->getActiveSheet()->setTitle('Detallado');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="conciliacion bancaria.xlsx"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;

?>