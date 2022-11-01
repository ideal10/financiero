<?php 
	require_once 'PHPExcel/Classes/PHPExcel.php';
	require "comun.inc";
	require "funciones.inc";
	ini_set('max_execution_time',99999999);
	session_start();
	$linkbd=conectar_v7();
	$objPHPExcel = new PHPExcel();// Crea un nuevo objeto PHPExcel
	$objReader = PHPExcel_IOFactory::createReader('Excel2007');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load("formatos/Reporte Aseo IGAC.xlsx");
	$borders = array(
      'borders' => array(
        'allborders' => array(
          'style' => PHPExcel_Style_Border::BORDER_THIN,
          'color' => array('argb' => 'FF000000'),
        )
      ),
    );
	// Agregar Informacion
	$i=2;
	
	for($ii=0;$ii<count ($_POST['nuid']);$ii++)
	{
		$filbor="A".$i.":AP".$i;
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
		->setCellValueExplicit ("A$i", $_POST['nuid'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $_POST['numeroCuenta'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $_POST['daneDept'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['daneMnpio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['barrio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['zona'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['sector'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['manzana'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$i", $_POST['estrato'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['numeroPredio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", $_POST['condicionPredio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("L$i", $_POST['fechaExpedicion'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("M$i", "45019", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("N$i", $_POST['fechaInicial'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("O$i", $_POST['numeroFactura'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("P$i", "", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("Q$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("R$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("S$i", "1", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("T$i", $_POST['claseUso'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("U$i", $_POST['codClaseUso'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("V$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("W$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("X$i", $_POST['diasFacturados'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("Y$i", "1", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("Z$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("AA$i", $_POST['subsidioContribucion'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AB$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AC$i", $_POST['deudaAnterior'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AD$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AE$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AF$i", $_POST['valorTotal'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("AG$i", $_POST['valorPago'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("AH$i", "2", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("AI$i", "1", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("AJ$i", $_POST['tarifaCobrada'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AK$i", $_POST['direccion'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AL$i", "5", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AM$i", $_POST['porcentajeSubsidio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AN$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AO$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AP$i", $_POST['valorSinDeudaAnterior'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
		$i++;
	}
	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(0);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Reporte Aseo.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$objWriter->save('php://output');
	exit;
?>
