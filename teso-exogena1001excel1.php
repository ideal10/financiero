<?php //V 1000 12/12/16 ?> 
<?php 
	
	require"comun.inc";
	require"funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd=conectar_bd();	
	$objPHPExcel = new PHPExcel();// Crea un nuevo objeto PHPExcel
	$objReader = PHPExcel_IOFactory::createReader('Excel2007');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load("formatos/Formato 1001 1.xlsx");
	$borders = [
      'borders' => [
        'allborders' => [
          'style' => PHPExcel_Style_Border::BORDER_THIN,
          'color' => ['argb' => 'FF000000'],
        ]
      ],
    ];
	// Agregar Informacion
    $xy=4;
    
    for ($x=0 ; $x < count((array) $_POST['conexogena']) ; $x++)
	{
			
			$filbor="A".$xy.":J".$xy;
			$objPHPExcel-> getActiveSheet ()
					-> getStyle ($filbor)
			-> getFont ()
			-> setBold ( false ) 
					-> setName ('Arial') 
					-> setSize ( 10 ) 
			-> getColor ()
			-> setRGB ('000000');
			$objPHPExcel->getActiveSheet()->getStyle($filbor)->applyFromArray($borders);
			$objPHPExcel->setActiveSheetIndex(0)
			->setCellValueExplicit ("A".$xy, mb_convert_encoding($_POST['conexogena'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("B".$xy, mb_convert_encoding($_POST['egresos'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("C".$xy, mb_convert_encoding($_POST['ordenes'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("D".$xy, mb_convert_encoding($_POST['fechas'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("E".$xy, mb_convert_encoding($_POST['terceros'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("F".$xy, mb_convert_encoding($_POST['conceptos'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("G".$xy, mb_convert_encoding($_POST['valoresb'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("H".$xy, mb_convert_encoding($_POST['valores'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("I".$xy, mb_convert_encoding($_POST['valoresiv'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("J".$xy, mb_convert_encoding($_POST['estados'][$x], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING);
			$xy++;	
	}
	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(0);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="fmt1001_'.$_POST['vigencias'].'.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$objWriter->save('php://output');
	exit;
?>