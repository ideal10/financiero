<?php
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
    header("Content-type: application/json");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();

	$objPHPExcel = new Spreadsheet();

	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("REPORTE RPS")
		->setSubject("CCP")
		->setDescription("CCP")
		->setKeywords("CCP")
		->setCategory("PRESUPUESTO CCP");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:Q1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'INFORME RPS PRESUPUESTO');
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
		-> getStyle ("A2:Q2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:Q2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Vigencia')
        ->setCellValue('B2', 'RP')
        ->setCellValue('C2', 'Fecha')
        ->setCellValue('D2', 'Contrato')
        ->setCellValue('E2', 'CDP')
        ->setCellValue('F2', 'NIT/CC')
        ->setCellValue('G2', 'Tercero')
        ->setCellValue('H2', 'Objeto')
        ->setCellValue('I2', 'Rubro')
        ->setCellValue('J2', 'Cuenta CCPET')
        ->setCellValue('K2', 'Producto servicio')
        ->setCellValue('L2', 'Fuente')
        ->setCellValue('M2', 'Bpim')
        ->setCellValue('N2', 'Indicador producto')
        ->setCellValue('O2', 'Medio de pago')
        ->setCellValue('P2', 'Vigencia del gasto')
        ->setCellValue('Q2', 'Valor');
	$i=3;

	for($ii=0;$ii<count ((array) $_POST['vigencia']);$ii++)
	{

		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['vigencia'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['consvigencia'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['fecha'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['contrato'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['cdp'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['nitcc'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['tercero'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['objeto'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", $_POST['rubro'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['cuenta'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", $_POST['productoServicio'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("L$i", $_POST['fuente'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("M$i", $_POST['bpim'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("N$i", $_POST['indicadorProducto'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("O$i", $_POST['medioPago'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("P$i", $_POST['vigenciaGasto'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("Q$i", (float) $_POST['valor'][$ii], DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:Q$i")->applyFromArray($borders);

        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth('20');
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth('15');
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth('15');
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth('15');
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('RP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="informeRP.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>
