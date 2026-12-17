<?php
/**
 * RETIRED: the Excel of Comparar nómina - egresos (hasta 2025 and 2026) was
 * built from the last report the page left in the session
 * (`$_SESSION['datos_nomia_egreso_excel']`). The screens now live at
 * contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos-hasta-2025
 * and contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigenController.php,
 * Modules\Contabilidad\ComparacionDocumentoOrigen), and export their own Excel from
 * the filters of the last comparison, with the same columns, a status column
 * and totals. Nothing links here any more, so this page only forwards.
 * The code below is kept only as a record.
 * See docs/es/comparar-documento-origen.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos');
exit;
?>
<?php
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Font;

	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require_once __DIR__.'/vendor/autoload.php';
	ini_set('max_execution_time',36000);
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("Comparar Nomina Egresos")
		->setSubject("Contabilidad")
		->setDescription("Contabilidad")
		->setKeywords("Contabilidad")
		->setCategory("Conciliacion");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:M1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'COMPARACION NOMINA EGRESOS');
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
			->setCellValue('A2', 'FECHA')
			->setCellValue('B2', 'TIPO COMPROBANTE')
			->setCellValue('C2', 'Nº COMPROBANTE')
			->setCellValue('D2', 'CC')
			->setCellValue('E2', 'TERCERO')
			->setCellValue('F2', 'DETALLE')
			->setCellValue('G2', 'SALDO ANTERIOR')
			->setCellValue('H2', 'DEBITO')
			->setCellValue('I2', 'CREDITO')
			->setCellValue('J2', 'SALDO FINAL')
			->setCellValue('K2', 'EGRESO')
			->setCellValue('L2', 'VALOR')
			->setCellValue('M2', 'DIFERENCIA');
	$i=3;
	if(isset($_SESSION['datos_nomia_egreso_excel'])) {
		$datos = $_SESSION['datos_nomia_egreso_excel'];
	}

	for($ii = 0; $ii<count(is_countable($datos['fechas']) ? $datos['fechas'] : (array) $datos['fechas']); $ii++){
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValue ("A$i", $datos['fechas'][$ii] ?? '')
		->setCellValue ("B$i", $datos['tipocomps'][$ii] ?? '')
		->setCellValue ("C$i", $datos['ncomps'][$ii] ?? '')
		->setCellValue ("D$i", $datos['ccs'][$ii] ?? '')
		->setCellValue ("E$i", $datos['nterceros'][$ii] ?? '')
		->setCellValue ("F$i", $datos['detalles'][$ii])
		->setCellValue ("G$i", $datos['saldanteriores'][$ii])
		->setCellValue ("H$i", $datos['debitos'][$ii])
		->setCellValue ("I$i", $datos['creditos'][$ii])
		->setCellValue ("J$i", $datos['nuevosaldos'][$ii])
		->setCellValue ("K$i", $datos['vnominas'][$ii])
		->setCellValue ("L$i", $datos['valorvk'][$ii])
		->setCellValue ("M$i", $datos['diferencia'][$ii]);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:M$i")->applyFromArray($borders);
		$i++;
	}
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(30);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(30); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(30);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true); 

	$ultimaFila = $i - 1;

	$objPHPExcel->getActiveSheet()->getStyle('A4:A' . ($i - 1))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    $objPHPExcel->getActiveSheet()->getStyle('A4:A' . ($i - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

	foreach (range('G', 'J') as $col) {
		$estilo = $objPHPExcel->getActiveSheet()->getStyle($col . '4:' . $col . $ultimaFila);
		$estilo->getNumberFormat()->setFormatCode('"$"#,##0.00');
		$estilo->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
	}

	foreach (range('L', 'M') as $col) {
		$estilo = $objPHPExcel->getActiveSheet()->getStyle($col . '4:' . $col . $ultimaFila);
		$estilo->getNumberFormat()->setFormatCode('"$"#,##0.00');
		$estilo->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
	}

	$objPHPExcel->getActiveSheet()->setTitle('Detallado');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="comparacion momina - egreso.xlsx"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;

?>