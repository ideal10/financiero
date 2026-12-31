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
	use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

	require "comun.inc";
	require "funciones.inc";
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
		->setTitle("EJECUCION PRESUPUESTAL DE GASTOS")
		->setSubject("CCP")
		->setDescription("CCP")
		->setKeywords("CCP")
		->setCategory("PRESUPUESTO CCP");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:X1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Informe de ejecución presupuestal de gastos');
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_WHITE);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(Alignment::VERTICAL_CENTER);

    $objPHPExcel->getActiveSheet()->mergeCells('A2:X2');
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

    $objPHPExcel->getActiveSheet()->mergeCells('A3:X3');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A3', 'Fecha inicial: '.$_POST['fechaini'].' - Fecha final: '.$_POST['fechafin']);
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
		-> getStyle ("A4:X4")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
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
 

	$objPHPExcel->getActiveSheet()->getStyle('A4:X4')->applyFromArray($bordersTitle);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A4', 'Sección')
        ->setCellValue('B4', 'Dependencia')
        ->setCellValue('C4', 'Area')
        ->setCellValue('D4', 'Vig gasto')
        ->setCellValue('E4', 'Rubro')
        ->setCellValue('F4', 'Nombre')
        ->setCellValue('G4', 'Tipo')
        ->setCellValue('H4', 'Fuente')
        ->setCellValue('I4', 'Nombre fuente')
        ->setCellValue('J4', 'Medio de pago')
        ->setCellValue('K4', 'Presupuesto Inicial')
        ->setCellValue('L4', 'Adiciones')
        ->setCellValue('M4', 'Reducciones')
        ->setCellValue('N4', 'Creditos')
        ->setCellValue('O4', 'Contracreditos')
        ->setCellValue('P4', 'Definitivo')
        ->setCellValue('Q4', 'Disponibilidades')
        ->setCellValue('R4', 'Compromisos')
        ->setCellValue('S4', 'Saldos por comprometer')
        ->setCellValue('T4', 'Obligaciones')
        ->setCellValue('U4', 'Compromisos en ejecucion')
        ->setCellValue('V4', 'Pagos')
        ->setCellValue('W4', 'Cuentas por pagar')
        ->setCellValue('X4', 'Saldos por disponer');

	$i=5;

    $tamTotal = count((array) $_POST['rubroTot']);
    if($tamTotal > 0){
        $objPHPExcel-> getActiveSheet ()
		-> getStyle ("A$i:X$i")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('31ada1');
    }

    for($ii=0;$ii<$tamTotal;$ii++)
	{
        $saldosPorComprometer = round(($_POST['definitivoTot'][$ii]-$_POST['compromisoTot'][$ii]), 2);
        $compromisosEnEjecucion = round(($_POST['compromisoTot'][$ii]-$_POST['obligacionTot'][$ii]), 2);
        $cuentasPorPagar = round(($_POST['obligacionTot'][$ii]-$_POST['egresoTot'][$ii]), 2);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", '', DataType :: TYPE_STRING)
        ->setCellValueExplicit ("B$i", $_POST['sec_presupuestalTot'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$i", '', DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['vigencia_gastoTot'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['rubroTot'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['nombreRubroTot'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['tipoTot'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['fuenteTot'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$i", '', DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['csfTot'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", (float) $_POST['inicialTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("L$i", (float) $_POST['adicionTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$i", (float) $_POST['reduccionTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$i", (float) $_POST['creditoTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("O$i", (float) $_POST['contraCreditoTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("P$i", (float) $_POST['definitivoTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Q$i", (float) $_POST['disponibilidadTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("R$i", (float) $_POST['compromisoTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("S$i", (float) $saldosPorComprometer, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("T$i", (float) $_POST['obligacionTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("U$i", (float) $compromisosEnEjecucion, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("V$i", (float) $_POST['egresoTot'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("W$i", (float) $cuentasPorPagar, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("X$i", (float) $_POST['saldoTot'][$ii], DataType :: TYPE_NUMERIC);

        
		
        if ($_POST['tipo'][$ii] == "A") {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders2);
        }
        else {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders);
        }

        $objPHPExcel->getActiveSheet()->getStyle("I$i:X$i")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
		
        $i++;
	}

    $tamTotalFun = count((array) $_POST['rubroFun']);
    if($tamTotalFun > 0){
        $objPHPExcel-> getActiveSheet ()
		-> getStyle ("A$i:X$i")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('8bd1a9');
    }

    for($ii=0;$ii<$tamTotalFun;$ii++)
	{
        $saldosPorComprometer = round(($_POST['definitivoFun'][$ii]-$_POST['compromisoFun'][$ii]), 2);
        $compromisosEnEjecucion = round(($_POST['compromisoFun'][$ii]-$_POST['obligacionFun'][$ii]), 2);
        $cuentasPorPagar = round(($_POST['obligacionFun'][$ii]-$_POST['egresoFun'][$ii]), 2);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", '', DataType :: TYPE_STRING)
        ->setCellValueExplicit ("B$i", $_POST['sec_presupuestalFun'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$i", '', DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['vigencia_gastoFun'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['rubroFun'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['nombreRubroFun'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['tipoFun'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['fuenteFun'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$i", '', DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['csfFun'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", (float) $_POST['inicialFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("L$i", (float) $_POST['adicionFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$i", (float) $_POST['reduccionFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$i", (float) $_POST['creditoFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("O$i", (float) $_POST['contraCreditoFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("P$i", (float) $_POST['definitivoFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Q$i", (float) $_POST['disponibilidadFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("R$i", (float) $_POST['compromisoFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("S$i", (float) $saldosPorComprometer, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("T$i", (float) $_POST['obligacionFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("U$i", (float) $compromisosEnEjecucion, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("V$i", (float) $_POST['egresoFun'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("W$i", (float) $cuentasPorPagar, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("X$i", (float) $_POST['saldoFun'][$ii], DataType :: TYPE_NUMERIC);

        
		
        if ($_POST['tipo'][$ii] == "A") {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders2);
        }
        else {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders);
        }

        $objPHPExcel->getActiveSheet()->getStyle("I$i:X$i")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
		
        $i++;
	}

    $tamTotalInv = count((array) $_POST['rubroInv']);
    if($tamTotalInv > 0){
        $objPHPExcel-> getActiveSheet ()
		-> getStyle ("A$i:X$i")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('8bd1a9'); 
    }

    for($ii=0;$ii<$tamTotalInv;$ii++)
	{
        $saldosPorComprometer = round(($_POST['definitivoInv'][$ii]-$_POST['compromisoInv'][$ii]), 2);
        $compromisosEnEjecucion = round(($_POST['compromisoInv'][$ii]-$_POST['obligacionInv'][$ii]), 2);
        $cuentasPorPagar = round(($_POST['obligacionInv'][$ii]-$_POST['egresoInv'][$ii]), 2);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", '', DataType :: TYPE_STRING)
        ->setCellValueExplicit ("B$i", $_POST['sec_presupuestalInv'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$i", '', DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['vigencia_gastoInv'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['rubroInv'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['nombreRubroInv'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['tipoInv'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['fuenteInv'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$i", '', DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['csfInv'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", (float) $_POST['inicialInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("L$i", (float) $_POST['adicionInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$i", (float) $_POST['reduccionInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$i", (float) $_POST['creditoInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("O$i", (float) $_POST['contraCreditoInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("P$i", (float) $_POST['definitivoInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Q$i", (float) $_POST['disponibilidadInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("R$i", (float) $_POST['compromisoInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("S$i", (float) $saldosPorComprometer, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("T$i", (float) $_POST['obligacionInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("U$i", (float) $compromisosEnEjecucion, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("V$i", (float) $_POST['egresoInv'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("W$i", (float) $cuentasPorPagar, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("X$i", (float) $_POST['saldoInv'][$ii], DataType :: TYPE_NUMERIC);

        
		
        if ($_POST['tipo'][$ii] == "A") {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders2);
        }
        else {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders);
        }

        $objPHPExcel->getActiveSheet()->getStyle("I$i:X$i")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
		
        $i++;
	}
    
	for($ii=0;$ii<count ((array) $_POST['rubro']);$ii++)
	{
        $saldosPorComprometer = round(($_POST['definitivo'][$ii]-$_POST['compromiso'][$ii]), 2);
        $compromisosEnEjecucion = round(($_POST['compromiso'][$ii]-$_POST['obligacion'][$ii]), 2);
        $cuentasPorPagar = round(($_POST['obligacion'][$ii]-$_POST['egreso'][$ii]), 2);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['unida_ejecutora'][$ii].' - '.$_POST['unida_ejecutora_nombre'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("B$i", $_POST['sec_presupuestal'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$i", $_POST['area'][$ii]."-".$_POST['nombre_area'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['vigencia_gasto'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['rubro'][$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['nombreRubro'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", $_POST['tipo'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['fuente'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$i", $_POST['nombreFuente'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['csf'][$ii], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", (float) $_POST['inicial'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("L$i", (float) $_POST['adicion'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$i", (float) $_POST['reduccion'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$i", (float) $_POST['credito'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("O$i", (float) $_POST['contraCredito'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("P$i", (float) $_POST['definitivo'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Q$i", (float) $_POST['disponibilidad'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("R$i", (float) $_POST['compromiso'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("S$i", (float) $saldosPorComprometer, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("T$i", (float) $_POST['obligacion'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("U$i", (float) $compromisosEnEjecucion, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("V$i", (float) $_POST['egreso'][$ii], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("W$i", (float) $cuentasPorPagar, DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("X$i", (float) $_POST['saldo'][$ii], DataType :: TYPE_NUMERIC);

        
		
        if ($_POST['tipo'][$ii] == "A") {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders2);
        }
        else {
            $objPHPExcel->getActiveSheet()->getStyle("A$i:X$i")->applyFromArray($borders);
        }

        $objPHPExcel->getActiveSheet()->getStyle("I$i:X$i")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
		
        $i++;
	}

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(10);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(8);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(8);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(8);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(80);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(8);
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
    $objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('X')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('Ejecucion Gastos');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="informeEjecucionGastos.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>