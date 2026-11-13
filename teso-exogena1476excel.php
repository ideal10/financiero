<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Border;



    require './vendor/autoload.php';

    use AMS\PropertyTax;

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
    try {
        $report = new PropertyTax()->generateExogenaReport((int) $_POST['vigencias']);
    } catch (\AMS\ApiException $e) {
        error_log('AMS generateExogenaReport failed in teso-exogena1476excel.php: ' . $e->getMessage() . ' (status ' . $e->statusCode . ')');
        header('Content-Type: text/plain;charset=utf8');
        echo 'No se pudo generar el reporte exogena: el servicio no esta disponible en este momento. Intente nuevamente en unos minutos.';
        exit;
    }
    $request = array_map(fn($r) => [
        'documento' => $r['owner_identification_number'],
        'direccion' => $r['address'],
        'valor_avaluo' => $r['appraisal_value'],
        'predio_tipo_id' => $r['property_type_id'],
        'predio_estrato_id' => $r['stratum'],
        'codigo_catastro' => $r['cadastral_code'],
        'tasa_por_mil' => $r['rate_per_mille'],
        'total' => $r['owner_count'],
        'matricula_inmobiliaria' => $r['registration_number'],
        'destino_economico' => $r['economic_destination_code'],
    ], $report);

    $total = count(is_array($request ?? null) ? $request : []);

	//$res=mysqli_query($linkbd, $sqlr);
	$xy=3;
	ini_set('max_execution_time', 7200);
	for ($i=0; $i < $total; $i++) {

		$sqlrt="SELECT tipodoc,apellido1,apellido2,nombre1,nombre2,razonsocial,direccion,depto,mnpio FROM terceros WHERE cedulanit='".$request[$i]['documento']."'";
		$rest=mysqli_query($linkbd, $sqlrt);
		$rowt = ($rest ? mysqli_fetch_row($rest) : null);
		$sqlrf="SELECT depto,mnpio FROM configbasica ";
		$resf=mysqli_query($linkbd, $sqlrf);
		$rowf = ($resf ? mysqli_fetch_row($resf) : null);
		/* $sqlrtp="SELECT tasapredial FROM tesoliquidapredial WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$row[5]' ";
		$restp=mysqli_query($linkbd, $sqlrtp);
		$rowtp = ($restp ? mysqli_fetch_row($restp) : null);
		if($rowtp[0] == '')
		{
			$sqlrtp12="SELECT tasa FROM tesoprediosavaluos WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$row[5]' ";
			$restp12=mysqli_query($linkbd, $sqlrtp12);
			$rowtp = ($restp12 ? mysqli_fetch_row($restp12) : null);
		} */
		$valimp=$request[$i]['valor_avaluo']*($request[$i]['tasa_por_mil']/1000);
        $tipre = $request[$i]['predio_tipo_id'];
		/* if ("$row[3]"=="urbano"){$tipre=2;}
		if ("$row[3]"=="rural"){$tipre=1;} */

		/* $sqlrPredialAnt = "SELECT cod_viejo FROM tesopredioscodcatastralnuevo WHERE cod_nuevo = '".$request[$i]['codigo_catastro']."'";
		$resPredialAnt=mysqli_query($linkbd, $sqlrPredialAnt);
		$rowPredialAnt = ($resPredialAnt ? mysqli_fetch_row($resPredialAnt) : null); */

		$npm = $rowf[0]."".$rowf[1]."".$request[$i]['codigo_catastro'];
		//$matriculoInmo = $rowf[0]."".$rowf[1]."".$rowPredialAnt[0];

        $porcentaje_participacion = round(100/$request[$i]['total'],2);

        $destinos_admitidos = ['A','B','C','D','E','F','G','H','I','J','K'];

        //buscar destino dentro de los admitidos, si no se encuentra asignar el valor 'K'
        $destino = in_array($request[$i]['destino_economico'], $destinos_admitidos) ? $request[$i]['destino_economico'] : 'K';

		$filbor="A".$xy.":V".$xy;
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
		->setCellValueExplicit ("A".$xy,  "1", DataType :: TYPE_STRING)
		->setCellValueExplicit ("B".$xy, $rowt[0], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C".$xy, $request[$i]['documento'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D".$xy, $rowt[1], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E".$xy, $rowt[2], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F".$xy, $rowt[3], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G".$xy, $rowt[4], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H".$xy, $rowt[5], DataType :: TYPE_STRING)
		->setCellValueExplicit ("I".$xy, $request[$i]['direccion'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J".$xy, $rowf[0], DataType :: TYPE_STRING)
		->setCellValueExplicit ("K".$xy, $rowf[1], DataType :: TYPE_STRING)
		->setCellValueExplicit ("L".$xy, $request[$i]['valor_avaluo'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("M".$xy, "0", DataType :: TYPE_STRING)
		->setCellValueExplicit ("N".$xy, round($valimp,0), DataType :: TYPE_STRING)
		->setCellValueExplicit ("O".$xy, $npm, DataType :: TYPE_STRING)
		->setCellValueExplicit ("P".$xy, $request[$i]['codigo_catastro'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("Q".$xy, $request[$i]['matricula_inmobiliaria'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("R".$xy, "0", DataType :: TYPE_STRING)
		->setCellValueExplicit ("S".$xy, $tipre, DataType :: TYPE_STRING)
		->setCellValueExplicit ("T".$xy, $destino, DataType :: TYPE_STRING)
		->setCellValueExplicit ("U".$xy, $request[$i]['total'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("V".$xy, $porcentaje_participacion, DataType :: TYPE_STRING);
		$xy++;
	}
	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(0);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Formato Exogena 1476.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;
?>
