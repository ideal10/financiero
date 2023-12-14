<?php  
	require __DIR__ . '/vendor/autoload.php';
	require "comun.inc";
	require "funciones.inc";
    session_start();
?>
<?php

	$objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    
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
	-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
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
	-> applyFromArray (array ( 'horizontal'  =>  PhpOffice\PhpSpreadsheet\Style\Alignment :: HORIZONTAL_CENTER ,) );
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ('A3:I3')
	-> getAlignment ()
	-> applyFromArray (array ( 'horizontal'  =>  PhpOffice\PhpSpreadsheet\Style\Alignment :: VERTICAL_JUSTIFY ,) ); 
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:I3")
	-> getFill ()
	-> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('22C6CB');
	$borders = array(
		'borders' => array(
			'allborders' => array(
				'style' => PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
			'color' => array('argb' => 'FF000000'),
			)
		),
	);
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
    for($xx=0; $xx<count($_POST['egreso']); $xx++)
    {
		$estadoContrato='';

        if($_POST['estado'][$xx]=='N' || $_POST['estado'][$xx]=='R' || $_POST['estado'][$xx]=='')
            $estadoContrato = 'Reversado';
        else
            $estadoContrato = 'Activo';
        
        $objPHPExcel->setActiveSheetIndex(0)
		    ->setCellValueExplicit ("A$i", $_POST['egreso'][$xx], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("B$i", $_POST['ordenpago'][$xx], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
            ->setCellValueExplicit ("C$i", $_POST['tercero'][$xx], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
		    ->setCellValueExplicit ("D$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['nombre'][$xx]), PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("E$i", $_POST['fecha'][$xx], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("F$i", $_POST['valor'][$xx], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
		    ->setCellValueExplicit ("G$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['concepto'][$xx]), PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("H$i", $estadoContrato, PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
		    ->setCellValueExplicit ("I$i", $_POST['mediopago'][$xx], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING);
        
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
 
$objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;

?>