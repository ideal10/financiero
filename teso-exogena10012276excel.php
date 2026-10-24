<?php 	
	//require_once '/PHPExcel/Classes/PHPExcel.php';//Incluir la libreria PHPExcel 
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$objPHPExcel = new PHPExcel();// Crea un nuevo objeto PHPExcel
	$objReader = PHPExcel_IOFactory::createReader('Excel2007');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load("formatos/Formato 1001.xlsx");
	$borders = [
      'borders' => [
        'allborders' => [
          'style' => PHPExcel_Style_Border::BORDER_THIN,
          'color' => ['argb' => 'FF000000'],
        ]
      ],
    ];
	// Agregar Informacion
	$sqlr="select distinct concepto,tercero,sum(valor),sum(retefte),sum(reteiva) from exogena_det_1001_2276 where id_exo='$_POST[idexo]' group by concepto,tercero order by concepto,tercero";
	$res=mysqli_query($linkbd, $sqlr);
	$xy=4;
	while ($row = mysqli_fetch_row($res)) 
	{
		$sqlrCodigo = "SELECT codigo FROM contcodigosinternos WHERE codigo='$row[0]'";
		$resCodigo=mysqli_query($linkbd, $sqlrCodigo);
		$rowCodigo = mysqli_fetch_row($resCodigo);
		if($rowCodigo[0]=='')
		{
			$sqlrt="select * from terceros where cedulanit='$row[1]'";
			$rest=mysqli_query($linkbd, $sqlrt);
			$rowt=mysqli_fetch_row($rest);
			$filbor="A".$xy.":T".$xy;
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
			->setCellValueExplicit ("A".$xy, mb_convert_encoding($row[0], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("B".$xy, mb_convert_encoding($rowt[11], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("C".$xy, mb_convert_encoding($rowt[12], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("D".$xy, mb_convert_encoding($rowt[3], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("E".$xy, mb_convert_encoding($rowt[4], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("F".$xy, mb_convert_encoding($rowt[1], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("G".$xy, mb_convert_encoding($rowt[2], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("H".$xy, mb_convert_encoding($rowt[5], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("I".$xy, mb_convert_encoding($rowt[6], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("J".$xy, mb_convert_encoding($rowt[14], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("K".$xy, mb_convert_encoding($rowt[15], 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("L".$xy, "169", PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("M".$xy, "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("N".$xy, mb_convert_encoding(round($row[2]), 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("O".$xy, "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("P".$xy, "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("Q".$xy, mb_convert_encoding(round($row[3]), 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("R".$xy, "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("S".$xy, mb_convert_encoding(round($row[4]), 'UTF-8', 'ISO-8859-1'), PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("T".$xy, "0", PHPExcel_Cell_DataType :: TYPE_NUMERIC);
			$xy++;
		}
		
			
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