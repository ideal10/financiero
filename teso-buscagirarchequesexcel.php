<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;

	require "comun.inc";
	require "funciones.inc";
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<?php

    $objPHPExcel = new Spreadsheet();
    
	//----Propiedades----
	$objPHPExcel->getProperties()
        ->setCreator("SPID")
        ->setLastModifiedBy("SPID")
        ->setTitle("Reporte Pagos")
        ->setSubject("Tesoreria")
        ->setDescription("Tesoreria")
        ->setKeywords("Tesoreria")
        ->setCategory("Tesoreria");

	//----Cuerpo de Documento----
	$objPHPExcel->setActiveSheetIndex(0)
	->mergeCells('A1:I1')
	->mergeCells('A2:I2')
	->setCellValue('A1', 'TESORERÍA - PAGO')
	->setCellValue('A2', 'EGRESO');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A1")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('C8C8C8');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A1:A2")
	-> getFont ()
	-> setBold ( true ) 
	-> setName ( 'Verdana' ) 
	-> setSize ( 10 ) 
	-> getColor ()
	-> setRGB ('000000');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ('A1:A2')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ('A3:I3')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:I3")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('22C6CB');
	$borders = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
			'color' => ['argb' => 'FF000000'],
			]
		],
	];
	$objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:I3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();
    
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A3', 'Egreso')
    ->setCellValue('B3', 'Orden de Pago')
    ->setCellValue('C3', 'Tercero')
	->setCellValue('D3', 'Nombre')
	->setCellValue('E3', 'Fecha')
	->setCellValue('F3', 'Valor')
	->setCellValue('G3', 'Concepto')
	->setCellValue('H3', 'Estado')
	->setCellValue('I3', 'Medio de Pago');
	
    $i=4;
    for($xx=0; $xx<count((array) $_POST['egreso']); $xx++)
    {
		$estadoContrato='';

        if($_POST['estado'][$xx]=='N' || $_POST['estado'][$xx]=='R' || $_POST['estado'][$xx]=='')
            $estadoContrato = 'Reversado';
        else
            $estadoContrato = 'Activo';
        
        $objPHPExcel->setActiveSheetIndex(0)
		    ->setCellValueExplicit ("A$i", (float) $_POST['egreso'][$xx], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("B$i", (float) $_POST['ordenpago'][$xx], DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", (float) $_POST['tercero'][$xx], DataType :: TYPE_NUMERIC)
		    ->setCellValueExplicit ("D$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['nombre'][$xx]), DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("E$i", $_POST['fecha'][$xx], DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("F$i", (float) $_POST['valor'][$xx], DataType :: TYPE_NUMERIC)
		    ->setCellValueExplicit ("G$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['concepto'][$xx]), DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("H$i", $estadoContrato, DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("I$i", $_POST['mediopago'][$xx], DataType :: TYPE_STRING);
        
            $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);
		$i++;
    }
		
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth('60');
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth('60');
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('Pagos');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Teso - Pagos.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>