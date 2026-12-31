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
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7(); 
	$linkbd_V7=conectar_v7(); 

	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
        ->setCreator("IDEAL")
        ->setLastModifiedBy("IDEAL")
        ->setTitle("Reporte Ejecucion Presupuestal Gastos")
        ->setSubject("Presupuesto")
        ->setDescription("Presupuesto")
        ->setKeywords("Presupuesto")
        ->setCategory("Presupuesto");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:O1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Ejecucion presupuestal gastos');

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
	
	$styleArray = [
		"font"  => [
		"bold" => false,
		"color" => ["rgb" => "FF0000"],
		"size"  => 12,
		"name" => "Verdana"
		]];
	$objPHPExcel->getActiveSheet()->getStyle('A2:O2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A2', 'CODIGO')
	->setCellValue('B2', 'NOMBRE')
	->setCellValue('C2', 'PRESUPUESTO INICIAL')
	->setCellValue('D2', 'ADICION')
	->setCellValue('E2', 'REDUCCION')
	->setCellValue('F2', 'CREDITO')
	->setCellValue('G2', 'CONTRACREDITO')
	->setCellValue('H2', 'DEFINITIVO')
	->setCellValue('I2', 'DISPONIBILIDAD')
	->setCellValue('J2', 'COMPROMISOS')
	->setCellValue('K2', 'OBLIGACION')
	->setCellValue('L2', 'COMPROMISOS EN EJECUCION')
	->setCellValue('M2', 'PAGOS')
	->setCellValue('N2', 'CUENTAS POR PAGAR')
	->setCellValue('O2', 'SALDO');
	
	$i=3;
	//echo count($_POST[codigo])."holaaa";
	$crit = '';
	
    for($xx=0; $xx<count((array) $_POST['codigo']); $xx++)
    {
        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['codigo'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['nombre'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", (float) $_POST['presupuestoInicial'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("D$i", (float) $_POST['adicion'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("E$i", (float) $_POST['reduccion'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("F$i", (float) $_POST['credito'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) $_POST['contracredito'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$i", (float) $_POST['presupuestoDefinitivo'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("I$i", (float) $_POST['cdp'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("J$i", (float) $_POST['rp'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("K$i", (float) $_POST['cxp'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("L$i", (float) $_POST['compromisoEnEjecucion'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M$i", (float) $_POST['egreso'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("N$i", (float) $_POST['cuentasPorPagar'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("O$i", (float) $_POST['saldo'][$xx], DataType :: TYPE_NUMERIC);
		if($_POST['tipo'][$xx] == 'A'){
			$objPHPExcel->getActiveSheet()->getStyle("A$i:O$i")->getFont()->setBold(true);
		}else{
			$objPHPExcel->getActiveSheet()->getStyle("A$i:O$i");
		}

		$i++;
    }
		
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth('50');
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
	$objPHPExcel->getActiveSheet()->setTitle('EJECUCION');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="REPORTE EJECUCION GASTOS.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>