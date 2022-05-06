<?php 
	require_once 'PHPExcel/Classes/PHPExcel.php';
	require "comun.inc";
	require "funciones.inc";
	ini_set('max_execution_time',99999999);
	session_start();
	$linkbd=conectar_v7();
	$objPHPExcel = new PHPExcel();// Crea un nuevo objeto PHPExcel
	$objReader = PHPExcel_IOFactory::createReader('Excel2007');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load("formatos/Reporte Acueducto IGAC.xlsx");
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
		$filbor="A".$i.":AW".$i;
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
		->setCellValueExplicit ("E$i", $_POST['zona'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $_POST['sector'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", $_POST['manzana'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$i", $_POST['numeroPredio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$i", $_POST['condicionPredio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$i", $_POST['direccion'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$i", $_POST['barrio'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("L$i", $_POST['numeroFactura'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("M$i", $_POST['fechaExpedicion'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("N$i", $_POST['fechaInicial'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("O$i", $_POST['diasFacturados'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("P$i", $_POST['claseUso'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("Q$i", "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("R$i", "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("S$i", "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("T$i", $_POST['estadoMedidor'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("U$i", $_POST['determinacionConsumo'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC  )
        ->setCellValueExplicit ("V$i", $_POST['lecturaAnterior'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("W$i", $_POST['lecturaActual'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("X$i", $_POST['consumo'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Y$i", $_POST['costoCF'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Z$i", $_POST['costoCB'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AA$i", $_POST['costoCC'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AB$i", $_POST['costoCS'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AC$i", "2,81", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AD$i", $_POST['valorM3'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AE$i", $_POST['valorFacturado'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AF$i", $_POST['subsidioFacturado'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AG$i", $_POST['contribucionFacturado'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AH$i", $_POST['porcentajeSubCF'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AI$i", $_POST['porcentajeSubCS'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AJ$i", "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AK$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AL$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AM$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AN$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AO$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AP$i", $_POST['diasMora'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AQ$i", $_POST['deudaAnterior'][$ii], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("AR$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AS$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AT$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AU$i", "0", PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AV$i", $_POST['valorTotal'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("AW$i", $_POST['valorPago'][$ii], PHPExcel_Cell_DataType :: TYPE_STRING);
		$i++;
	}
	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(0);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Reporte Acueducto.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$objWriter->save('php://output');
	exit;
?>
