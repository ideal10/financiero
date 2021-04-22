<?php  
	require_once 'PHPExcel/Classes/PHPExcel.php';
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd=conectar_v7();  
	$objPHPExcel = new PHPExcel();
	//----Propiedades----
	$objPHPExcel->getProperties()
        ->setCreator("SPID")
        ->setLastModifiedBy("SPID")
        ->setTitle("Reporte Ejecucion Presupuestal Gastos")
        ->setSubject("Presupuesto")
        ->setDescription("Presupuesto")
        ->setKeywords("Presupuesto")
        ->setCategory("Presupuesto");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:V1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Ejecucion presupuestal gastos');

	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New'); 
	$objFont->setSize(15); 
	$objFont->setBold(true); 
	$objFont->setUnderline(PHPExcel_Style_Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_BLACK);

	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER); 
	$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER); 
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:V2")	
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")	
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
	$borders = array(
      'borders' => array(
        'allborders' => array(
          'style' => PHPExcel_Style_Border::BORDER_THIN,
          'color' => array('argb' => 'FF000000'),
        )
      ),
	);
	
	$styleArray = array(
		"font"  => array(
		"bold" => false,
		"color" => array("rgb" => "FF0000"),
		"size"  => 12,
		"name" => "Verdana"
		));
	$objPHPExcel->getActiveSheet()->getStyle('A2:V2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A2', 'MEDIO PAGO')
	->setCellValue('B2', 'UNIDAD')
	->setCellValue('C2', 'SECTOR')
	->setCellValue('D2', 'CODIGO')
	->setCellValue('E2', 'FUENTE')
	->setCellValue('F2', 'PROGRAMATICO')
	->setCellValue('G2', 'BIENES/SERVICIOS')
	->setCellValue('H2', 'NOMBRE')
	->setCellValue('I2', 'META PDM')
	->setCellValue('J2', 'PRESUPUESTO INICIAL')
	->setCellValue('K2', 'ADICION')
	->setCellValue('L2', 'REDUCCION')
	->setCellValue('M2', 'CREDITO')
	->setCellValue('N2', 'CONTRACREDITO')
	->setCellValue('O2', 'DEFINITIVO')
	->setCellValue('P2', 'DISPONIBILIDAD')
	->setCellValue('Q2', 'COMPROMISOS')
	->setCellValue('R2', 'OBLIGACION')
	->setCellValue('S2', 'COMPROMISOS EN EJECUCION')
	->setCellValue('T2', 'PAGOS')
	->setCellValue('U2', 'CUENTAS POR PAGAR')
	->setCellValue('V2', 'SALDO');
	
	$i=3;
	//echo count($_POST[codigo])."holaaa";
	$crit = '';
    if($_POST['unidadEjecutora'] != ''){
        $crit = "AND unidad = '$_POST[unidadEjecutora]'";
    }

    $crit1 = '';
    if($_POST['medioDePago'] != ''){
        $crit1 = "AND medioPago = '$_POST[medioDePago]'";
	}

	$critinv1 = '';
    if($_POST['medioDePago'] != ''){
        $critinv1 = "AND medio_pago = '$_POST[medioDePago]'";
	}

	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
	$fechaIni=''.$fecha[3].'-'.$fecha[2].'-'.$fecha[1].'';

	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'],$fechaf);
	$fechaFin=''.$fechaf[3].'-'.$fechaf[2].'-'.$fechaf[1].'';

	$vigencia = $fecha[3];

    for($xx=0; $xx<count($_POST['codigo']); $xx++)
    {
        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("D$i", $_POST['codigo'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$i", $_POST['nombre'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$i", $_POST['valor'][$xx], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
		if($_POST['tipo'][$xx] == 'A'){
			$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->getFont()->setBold(true);
		}else{
			$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i");
		}

		$sqlr = "SELECT fuente, medioPago, subclase, unidad, valor FROM ccpetinicialigastosbienestransportables WHERE cuenta = '".$_POST['codigo'][$xx]."' AND vigencia='$vigencia' $crit $crit1";
		$result = mysqli_query($linkbd, $sqlr);
		if(mysqli_num_rows($result) > 0){
			while($row = mysqli_fetch_array($result)){

				$definitivo = 0;
				$compromisoEnEjecucion = 0;
				$saldo = 0;
				$cuentasPorPagar = 0;


				$sqlr_bienes = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[2]'";
				$result_bienes = mysqli_query($linkbd, $sqlr_bienes);
				$row_bienes = mysqli_fetch_array($result_bienes);

				$sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = ".$row[2]." AND D.medio_pago='".$row[1]."'";

				//$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
				$res_cdp = mysqli_query($linkbd, $sqlr_cdp);
				$row_cdp = mysqli_fetch_array($res_cdp);

				$sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = '".$row[2]."' AND D.medio_pago='".$row[1]."'";

				//$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
				$res_rp = mysqli_query($linkbd, $sqlr_rp);
				$row_rp = mysqli_fetch_array($res_rp);

				$sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  C.tipo_mov = '201' AND D.productoservicio = '".$row[2]."' AND  NOT(C.estado='N' OR C.estado='R') AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

				//$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='".$_POST['codigo'][$xx]."' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
				$res_cxp = mysqli_query($linkbd, $sqlr_cxp);
				$row_cxp = mysqli_fetch_array($res_cxp);

				$sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '".$_POST['codigo'][$xx]."' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
				$res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
				$row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

				$valorCxp = $row_cxp[0] + $row_cxp_nom[0];


				$sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = '".$row[2]."' AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";

				//$sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND TE.vigencia='$_POST[vigencia]' AND TD.vigencia='$_POST[vigencia]' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$row[2]." AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";
				$res_egreso = mysqli_query($linkbd, $sqlr_egreso);
				$row_egreso = mysqli_fetch_row($res_egreso);

				$sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '".$_POST['codigo'][$xx]."'";
				$res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
				$row_egreso_nom = mysqli_fetch_row($res_egreso_nom);
	
				$valorEgreso = $row_egreso[0] + $row_egreso_nom[0];


				$definitivo = $row[4];
				$compromisoEnEjecucion = $row_rp[0] - $valorCxp;
				$saldo = $definitivo - $row_cdp[0];
				$cuentasPorPagar = $valorCxp - $valorEgreso;

				$i++;
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValueExplicit ("A$i", $row[1], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("B$i", $row[3], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("C$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("D$i", $_POST['codigo'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("E$i", $row[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("F$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("G$i", $row[2], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("H$i", $row_bienes[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("I$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("J$i", $row[4], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("K$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("L$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("M$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("N$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("O$i", $definitivo, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("P$i", $row_cdp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("Q$i", $row_rp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("R$i", $valorCxp, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("S$i", $compromisoEnEjecucion, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("T$i", $valorEgreso, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("U$i", $cuentasPorPagar, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("V$i", $saldo, PHPExcel_Cell_DataType :: TYPE_NUMERIC);
				$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->applyFromArray($styleArray);

				//$objPHPExcel-> getActiveSheet()->getStyle ("A$i:H$i")-> getStartColor ()-> setRGB ('A6E5F3');
			}

		}

		$sqlr = "SELECT fuente, medioPago, subclase, unidad, valor FROM ccpetinicialservicios WHERE cuenta = '".$_POST['codigo'][$xx]."' AND vigencia='$vigencia' $crit $crit1";
		$result = mysqli_query($linkbd, $sqlr);
		if(mysqli_num_rows($result) > 0){
			while($row = mysqli_fetch_array($result)){

				$definitivo = 0;
				$compromisoEnEjecucion = 0;
				$saldo = 0;
				$cuentasPorPagar = 0;

				$sqlr_bienes = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[2]'";
				$result_bienes = mysqli_query($linkbd, $sqlr_bienes);
				$row_bienes = mysqli_fetch_array($result_bienes);

				$sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = ".$row[2]." AND D.medio_pago='".$row[1]."'";

				//$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
				$res_cdp = mysqli_query($linkbd, $sqlr_cdp);
				$row_cdp = mysqli_fetch_array($res_cdp);

				$sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = ".$row[2]." AND D.medio_pago='".$row[1]."'";

				//$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
				$res_rp = mysqli_query($linkbd, $sqlr_rp);
				$row_rp = mysqli_fetch_array($res_rp);

				$sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND  C.tipo_mov = '201' AND D.productoservicio = ".$row[2]." AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

				//$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='".$_POST['codigo'][$xx]."' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";

				$res_cxp = mysqli_query($linkbd, $sqlr_cxp);
				$row_cxp = mysqli_fetch_array($res_cxp);

				$sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '".$_POST['codigo'][$xx]."' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
				$res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
				$row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

				$valorCxp = $row_cxp[0] + $row_cxp_nom[0];

				$sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$row[2]." AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";

				//$sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND TE.vigencia='$_POST[vigencia]' AND TD.vigencia='$_POST[vigencia]' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$row[2]." AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";
				$res_egreso = mysqli_query($linkbd, $sqlr_egreso);
				$row_egreso = mysqli_fetch_row($res_egreso);

				$sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '$cuenta'";
				$res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
				$row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

				$valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

				$definitivo = $row[4];
				$compromisoEnEjecucion = $row_rp[0] - $valorCxp;
				$saldo = $definitivo - $row_cdp[0];
				$cuentasPorPagar = $valorCxp - $valorEgreso;

				$i++;
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValueExplicit ("A$i", $row[1], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("B$i", $row[3], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("C$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("D$i", $_POST['codigo'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("E$i", $row[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("F$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("G$i", $row[2], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("H$i", $row_bienes[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("I$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("J$i", $row[4], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("K$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("L$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("M$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("N$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("O$i", $definitivo, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("P$i", $row_cdp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("Q$i", $row_rp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("R$i", $valorCxp, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("S$i", $compromisoEnEjecucion, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("T$i", $valorEgreso, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("U$i", $cuentasPorPagar, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("V$i", $saldo, PHPExcel_Cell_DataType :: TYPE_NUMERIC);
				$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->applyFromArray($styleArray);

				//$objPHPExcel-> getActiveSheet()->getStyle ("A$i:H$i")-> getStartColor ()-> setRGB ('A6E5F3');
			}
		}

		$sqlr = "SELECT fuente, medioPago, unidad, valor FROM ccpetinicialvalorgastos WHERE cuenta = '".$_POST['codigo'][$xx]."' AND vigencia='$vigencia' $crit $crit1";
		$result = mysqli_query($linkbd, $sqlr);
		if(mysqli_num_rows($result) > 0){
			while($row = mysqli_fetch_array($result)){

				$definitivo = 0;
				$compromisoEnEjecucion = 0;
				$saldo = 0;
				$cuentasPorPagar = 0;

				$sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = '' AND D.medio_pago='".$row[1]."'";

				//$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND fuente = '".$row[0]."' AND productoservicio = '' AND medio_pago='".$row[1]."'";
				$res_cdp = mysqli_query($linkbd, $sqlr_cdp);
				$row_cdp = mysqli_fetch_array($res_cdp);

				$sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = '' AND D.medio_pago='".$row[1]."'";

				//$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND fuente = '".$row[0]."' AND productoservicio = '' AND medio_pago='".$row[1]."'";
				$res_rp = mysqli_query($linkbd, $sqlr_rp);
				$row_rp = mysqli_fetch_array($res_rp);

				$sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND  C.tipo_mov = '201' AND D.productoservicio = '' AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

				//$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='".$_POST['codigo'][$xx]."' AND productoservicio = '' AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
				$res_cxp = mysqli_query($linkbd, $sqlr_cxp);
				$row_cxp = mysqli_fetch_array($res_cxp);

				$sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '".$_POST['codigo'][$xx]."' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
				$res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
				$row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

				$valorCxp = $row_cxp[0] + $row_cxp_nom[0];

				$sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = '' AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";

				//$sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND TE.vigencia='$_POST[vigencia]' AND TD.vigencia='$_POST[vigencia]' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = '' AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";
				$res_egreso = mysqli_query($linkbd, $sqlr_egreso);
				$row_egreso = mysqli_fetch_row($res_egreso);

				$sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '$cuenta'";
				$res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
				$row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

				$valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

				$definitivo = $row[3];
				$compromisoEnEjecucion = $row_rp[0] - $valorCxp;
				$saldo = $definitivo - $row_cdp[0];
				$cuentasPorPagar = $valorCxp - $valorEgreso;

				$i++;
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValueExplicit ("A$i", $row[1], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("B$i", $row[2], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("C$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("D$i", $_POST['codigo'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("E$i", $row[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("F$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("G$i", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("H$i", $_POST['nombre'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("I$i", '', PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("J$i", $row[3], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("K$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("L$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("M$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("N$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("O$i", $definitivo, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("P$i", $row_cdp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("Q$i", $row_rp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("R$i", $valorCxp, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("S$i", $compromisoEnEjecucion, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("T$i", $valorEgreso, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("U$i", $cuentasPorPagar, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("V$i", $saldo, PHPExcel_Cell_DataType :: TYPE_NUMERIC);
				$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->applyFromArray($styleArray);

				//$objPHPExcel-> getActiveSheet()->getStyle ("A$i:H$i")-> getStartColor ()-> setRGB ('A6E5F3');
			}
		}

		//$sqlr = "SELECT fuente, medioPago, unidad, valor FROM ccpetinicialvalorgastos WHERE cuenta = '".$_POST[codigo][$xx]."' AND vigencia='$_POST[vigencia]' $crit $crit1";

		$sqlr = "SELECT id_fuente, medio_pago, subproducto, codigocuin, valorcsf, valorssf, subclase, codproyecto, indicador_producto, metas FROM ccpproyectospresupuesto_presupuesto WHERE rubro = '".$_POST['codigo'][$xx]."' $critinv1";
		$result = mysqli_query($linkbd, $sqlr);
		if(mysqli_num_rows($result) > 0){
			while($row = mysqli_fetch_array($result)){
				$i++;
				if($row[1] == 'CSF'){
					$valor = $row[4];
				}else{
					$valor = $row[5];
				}

				$definitivo = 0;
				$compromisoEnEjecucion = 0;
				$saldo = 0;
				$cuentasPorPagar = 0;
				$cuinBienesServicios = '';

				$sqlr_cuin = "SELECT nombre FROM ccpet_cuin WHERE codigo_cuin = '$row[3]'";
				$result_cuin = mysqli_query($linkbd, $sqlr_cuin);
				$row_cuin = mysqli_fetch_array($result_cuin);
				$nombreCuinProducto = $row_cuin[0];
				$cuinBienesServicios = $row[3];

				$sqlr_bienes = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[2]'";
				$result_bienes = mysqli_query($linkbd, $sqlr_bienes);
				$row_bienes = mysqli_fetch_array($result_bienes);

				$codigoProducto = $row[2];

				if($row_bienes[0] == ''){
					$sqlr_bienes = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[6]'";
					$result_bienes = mysqli_query($linkbd, $sqlr_bienes);
					$row_bienes = mysqli_fetch_array($result_bienes);
					$codigoProducto = $row[6];
				}

				if($nombreCuinProducto == ''){
					$nombreCuinProducto = $row_bienes[0];
					$cuinBienesServicios = $row[6];
				}

				$sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND D.productoservicio = ".$codigoProducto." AND D.medio_pago='".$row[1]."'";

				//$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND productoservicio = ".$codigoProducto." AND fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND medio_pago='".$row[1]."'";
				$res_cdp = mysqli_query($linkbd, $sqlr_cdp);
				
				$row_cdp = mysqli_fetch_array($res_cdp);

				$sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND D.productoservicio = ".$codigoProducto." AND D.medio_pago='".$row[1]."'";

				//$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='".$_POST['codigo'][$xx]."' AND productoservicio = ".$codigoProducto." AND fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND medio_pago='".$row[1]."'";
				$res_rp = mysqli_query($linkbd, $sqlr_rp);
				$row_rp = mysqli_fetch_array($res_rp);

				$sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '".$_POST['codigo'][$xx]."' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND   C.tipo_mov = '201' AND D.productoservicio = ".$codigoProducto." AND indicador_producto = '".$row[8]."' AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

				//$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='".$_POST['codigo'][$xx]."' AND productoservicio = ".$codigoProducto." AND fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND medio_pago='".$row[1]."'";
				$res_cxp = mysqli_query($linkbd, $sqlr_cxp);
				$row_cxp = mysqli_fetch_array($res_cxp);

				$sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '".$_POST['codigo'][$xx]."' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
				$res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
				$row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

				$valorCxp = $row_cxp[0] + $row_cxp_nom[0];

				$sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$codigoProducto." AND TD.fuente = '".$row[0]."' AND TD.indicador_producto = '".$row[8]."' AND TD.medio_pago='".$row[1]."'";

				//$sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '".$_POST['codigo'][$xx]."' AND TE.vigencia='$_POST[vigencia]' AND TD.vigencia='$_POST[vigencia]' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$codigoProducto." AND TD.fuente = '".$row[0]."' AND TD.indicador_producto = '".$row[8]."' AND TD.medio_pago='".$row[1]."'";
				$res_egreso = mysqli_query($linkbd, $sqlr_egreso);
				$row_egreso = mysqli_fetch_row($res_egreso);

				$sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '$cuenta'";
				$res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
				$row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

				$valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

				$sqlr_producto = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador='".$row[8]."'";
				$res_producto = mysqli_query($linkbd, $sqlr_producto);
				$row_producto = mysqli_fetch_array($res_producto);

				$sector = substr($row[8], 0, 2);
				$sqlr_sector = "SELECT nombre FROM ccpetsectores WHERE codigo=".$sector;
				$res_sector = mysqli_query($linkbd, $sqlr_sector);
				$row_sector = mysqli_fetch_array($res_sector);

				$sqlr_metapdm = "SELECT meta_pdm FROM ccpet_metapdm WHERE id_meta='".$row[9]."'";
				$res_metapdm = mysqli_query($linkbd, $sqlr_metapdm);
				$row_metapdm = mysqli_fetch_array($res_metapdm);

				$definitivo = $valor;
				$compromisoEnEjecucion = $row_rp[0] - $valorCxp;
				$saldo = $definitivo - $row_cdp[0];
				$cuentasPorPagar = $valorCxp - $valorEgreso;

				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValueExplicit ("A$i", $row[1], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("B$i", $_POST['unidad'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("C$i", $sector.' - '.$row_sector[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("D$i", $_POST['codigo'][$xx], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("E$i", $row[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("F$i", $row[8].' - '.$row_producto[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("G$i", $cuinBienesServicios, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("H$i", $nombreCuinProducto, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("I$i", $row[9].' - '.$row_metapdm[0], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("J$i", $valor, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("K$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("L$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("M$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("N$i", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("O$i", $definitivo, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("P$i", $row_cdp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("Q$i", $row_rp[0], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("R$i", $valorCxp, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("S$i", $compromisoEnEjecucion, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("T$i", $valorEgreso, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("U$i", $cuentasPorPagar, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("V$i", $saldo, PHPExcel_Cell_DataType :: TYPE_NUMERIC);
				$objPHPExcel->getActiveSheet()->getStyle("A$i:V$i")->applyFromArray($styleArray);
			}
		}
		$i++;
    }
		
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth('50');
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth('50');
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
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
	$objPHPExcel->getActiveSheet()->setTitle('EJECUCION');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="REPORTE EJECUCION GASTOS.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>