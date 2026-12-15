<?php 
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Border;

	
	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$objPHPExcel = new Spreadsheet();// Crea un nuevo objeto PHPExcel
	$objReader = IOFactory::createReader('Xlsx');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load(App\Storage::assets()->firstLocalPath(['formatos/FORMATOS ALCALDIA.xlsx']) ?? App\Storage::repoPath('formatos/FORMATOS ALCALDIA.xlsx'));
	$borders = [
      'borders' => [
        'allBorders' => [
          'borderStyle' => Border::BORDER_THIN,
          'color' => ['argb' => 'FF000000'],
        ]
      ],
    ];
	// Agregar Informacion
	$vigenciaAnt = \App\LegacyNumber::of($_POST['vigencias'])-1;
	$sqlr="SELECT TB1.tercero,TB2.codigociiu,TB2.ingreso,TB3.industria,TB3.avisos,TB3.bomberil FROM tesoindustria TB1, tesoindustria_ciiu TB2, tesoindustria_det TB3 WHERE TB1.estado='P' AND TB1.ageliquidado='$vigenciaAnt' AND year(TB1.fecha)='$_POST[vigencias]' AND TB1.id_industria=TB2.id_industria AND TB1.id_industria=TB3.id_industria GROUP BY TB1.tercero";
	$res=mysqli_query($linkbd, $sqlr);
	$xy=3;
	while ($row = ($res ? mysqli_fetch_row($res) : null)) 
	{
		$sqlrt="SELECT tipodoc,apellido1,apellido2,nombre1,nombre2,razonsocial,direccion,depto,mnpio,telefono,celular,email FROM terceros WHERE cedulanit='$row[0]'";
		$rest=mysqli_query($linkbd, $sqlrt);
		$rowt = ($rest ? mysqli_fetch_row($rest) : null);
		if($rowt[11] != ''){$telefono = $rowt[10];}
		else {$telefono = $rowt[9];}
		$sqlrf="SELECT depto,mnpio FROM configbasica ";
		$resf=mysqli_query($linkbd, $sqlrf);
		$rowf = ($resf ? mysqli_fetch_row($resf) : null);
		$filbor="A".$xy.":X".$xy;
		$objPHPExcel-> getActiveSheet ()
        -> getStyle ($filbor)
		-> getFont ()
		-> setBold ( false ) 
      	-> setName ('Arial') 
      	-> setSize ( 10 ) 
		-> getColor ()
		-> setRGB ('000000');
		$objPHPExcel->getActiveSheet()->getStyle($filbor)->applyFromArray($borders);
		$objPHPExcel->setActiveSheetIndex(1)
		->setCellValueExplicit ("A".$xy, "$rowt[0]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("B".$xy, "$row[0]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("C".$xy, mb_convert_encoding($rowt[1], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("D".$xy, mb_convert_encoding($rowt[2], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("E".$xy, mb_convert_encoding($rowt[3], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("F".$xy, mb_convert_encoding($rowt[4], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("G".$xy, mb_convert_encoding($rowt[5], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("H".$xy, mb_convert_encoding($rowt[6], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("I".$xy, "$rowf[0]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("J".$xy, "$rowf[1]", DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K".$xy, "$telefono", DataType :: TYPE_STRING)
		->setCellValueExplicit ("L".$xy, mb_convert_encoding($rowt[11], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("M".$xy, "$row[1]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("N".$xy, "", DataType :: TYPE_STRING)
		->setCellValueExplicit ("O".$xy, "1", DataType :: TYPE_STRING)
		->setCellValueExplicit ("P".$xy, "$row[2]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("Q".$xy, "0", DataType :: TYPE_STRING)
		->setCellValueExplicit ("R".$xy, "$row[2]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("S".$xy, "$row[3]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("T".$xy, "$row[3]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("U".$xy, "$row[4]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("V".$xy, "$row[4]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("W".$xy, "$row[5]", DataType :: TYPE_STRING)
		->setCellValueExplicit ("X".$xy, "$row[5]", DataType :: TYPE_STRING);
		
		$xy++;
	}
	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(1);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Formato Exogena 1481.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;
?>
