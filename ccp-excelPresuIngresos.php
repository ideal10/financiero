<?php
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Font;
	use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

	require "comun.inc";
	require "funciones.inc";
    require 'funcionesSP.inc.php';
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");

    $sqlr="select *from configbasica where estado='S' ";
    $res=mysqli_query($linkbd, $sqlr);
    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        $nit=$row[0];
        $rs=$row[1];
    }

	$objPHPExcel = new Spreadsheet();

	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("AUXILIAR PRESUPUESTAL")
		->setSubject("CCP")
		->setDescription("CCP")
		->setKeywords("CCP")
		->setCategory("PRESUPUESTO CCP");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:R1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Informe de ejecución presupuestal de ingresos');
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_WHITE);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment();
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(Alignment::VERTICAL_CENTER);

	$objPHPExcel->getActiveSheet()->mergeCells('A2:R2');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A2', $nit.' - '.$rs);
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A2')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_WHITE);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A2')->getAlignment();
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(Alignment::VERTICAL_CENTER);

	$objPHPExcel->getActiveSheet()->mergeCells('A3:R3');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A3', 'Fecha inicial: '.$_POST['fechaIni'].' - Fecha final: '.$_POST['fechaFin']);
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A3')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_WHITE);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A3')->getAlignment();
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(Alignment::VERTICAL_CENTER);

	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A4:R4")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor()
		-> setRGB ('368986');

	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('e79a32');

    $objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('e79a32');

    $objPHPExcel-> getActiveSheet ()
		-> getStyle ("A3")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('e79a32');

	$bordersTitle = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['argb' => 'ffffffff'],
			]
		],
		'font' => [
			'bold' => true,
			'size' => 12,
			'color' => ['argb' => 'ffffffff'],
		],
	];

	$borders = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['argb' => 'FF000000'],
			]
		],
	];

    $borders2 = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['argb' => 'FF000000'],
			]
		],
        'font' => [
            'bold' => true
        ],
	];

	$objPHPExcel->getActiveSheet()->getStyle('A4:R4')->applyFromArray($bordersTitle);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A4', 'Vig gasto')
        ->setCellValue('B4', 'Dependencia')
        ->setCellValue('C4', 'CCPET')
        ->setCellValue('D4', 'Nombre')
        ->setCellValue('E4', 'Clasificador')
        ->setCellValue('F4', 'Nombre clasificador')
        ->setCellValue('G4', 'fuente')
		->setCellValue('H4', 'Nombre fuente')
        ->setCellValue('I4', 'Medio de pago')
        ->setCellValue('J4', 'CPC')
        ->setCellValue('K4', 'Nombre CPC')
        ->setCellValue('L4', 'Presupuesto Inicial')
        ->setCellValue('M4', 'Adicion')
        ->setCellValue('N4', 'Reduccion')
        ->setCellValue('O4', 'Definitivo')
        ->setCellValue('P4', 'Total Recaudos')
        ->setCellValue('Q4', 'Saldo por recaudar')
        ->setCellValue('R4', 'En Ejecucion');

	$i=5;
	for($ii=0;$ii<count ((array) $_POST['codigoCuenta']);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['vigGasto'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['secPresupuestal'][$ii] . " - " . $_POST['nombreSecPresupuestal'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['codigoCuenta'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['nombreCuenta'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['clasificador'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$i", $_POST['nombre_clasificador'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['fuente'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['nombreFuente'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$i", $_POST['medioPago'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['cpc'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", $_POST['nombreCpc'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("L$i", (float) $_POST['presuIni'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$i", (float) $_POST['adicion'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$i", (float) $_POST['reduccion'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("O$i", (float) $_POST['definitivo'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("P$i", (float) $_POST['totalRecaudos'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Q$i", (float) $_POST['saldoRecaudar'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("R$i", (float) $_POST['enEjecucion'][$ii], DataType :: TYPE_NUMERIC);

        if ($_POST['tipo'][$ii] == "A") {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:R$i")->applyFromArray($borders2);
        }
        else if($_POST['cpc'][$ii] != ""){
            $objPHPExcel->getActiveSheet()->getStyle("A$i:R$i")-> getFont()->setItalic(true)->setBold(true)->setSize(10);

			$objPHPExcel-> getActiveSheet()
				-> getStyle ("A$i:R$i")
				-> getFill ()
				-> setFillType (Fill :: FILL_SOLID)
				-> getStartColor()
				-> setRGB ('ACECFE');
        }else{
			$objPHPExcel->getActiveSheet()->getStyle("A$i:R$i")->applyFromArray($borders);
		}
    
		if( str_starts_with($_POST['codigoCuenta'][$ii], '1.1.02.05') && $_POST['cpc'][$ii] == ""){
			$objPHPExcel-> getActiveSheet()
				-> getStyle ("A$i:R$i")
				-> getFill ()
				-> setFillType (Fill :: FILL_SOLID)
				-> getStartColor()
				-> setRGB ('80DBF5');
		}

        $objPHPExcel->getActiveSheet()
        ->getStyle("L$i:R$i")
        ->getNumberFormat()
        ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(8);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(10);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(80);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(25);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(25);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('Ingresos');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="informeEjecucionIngresos.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>
