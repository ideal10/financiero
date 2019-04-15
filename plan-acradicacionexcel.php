<?php 
	require_once '/PHPExcel/Classes/PHPExcel.php';// Incluir la libreria PHPExcel
	include '/PHPExcel/Classes/PHPExcel/IOFactory.php';// PHPExcel_IOFactory
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd=conectar_bd();	
	if($_POST[nomdep]!=''){$titulos="$_POST[nomdep]";}
	else{$titulos="INFORMACION GENERAL";}
	$objPHPExcel = new PHPExcel();// Crea un nuevo objeto PHPExcel
	$objPHPExcel->getProperties()->setCreator("G&C Tecnoinversiones SAS")
	   ->setLastModifiedBy("HAFR")
	   ->setTitle("Lista Documentos Radicados")
	   ->setSubject("Planeacion Extrategica")
	   ->setDescription("Planeacion Extrategica")
	   ->setKeywords("Planeacion Extrategica")
	   ->setCategory("Planeacion Extrategica");
	$objPHPExcel->setActiveSheetIndex(0)
		->mergeCells('A1:H1')
		->mergeCells('A2:H2')
  		->setCellValue('A1', 'LISTA DE DOCUMENTOS RADICADOS')
     	->setCellValue('A2', $titulos);
	$objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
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
		-> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) ); 
	$objPHPExcel-> getActiveSheet ()	
		-> getStyle ('A3:H3')
		-> getAlignment ()
		-> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) ); 
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A3:H3")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2335FF');
	$borders = array(
      'borders' => array(
        'allborders' => array(
          'style' => PHPExcel_Style_Border::BORDER_THIN,
          'color' => array('argb' => 'FF000000'),
        )
      ),
    );
	$objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('A')->setWidth(12); 
	$objPHPExcel-> getActiveSheet()->getColumnDimension('B')->setWidth(14);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('C')->setWidth(14);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('D')->setWidth(14);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('E')->setWidth(40);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('F')->setWidth(45);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('G')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('H')->setWidth(11);
	$objWorksheet = $objPHPExcel->getActiveSheet();
	$objWorksheet->fromArray(array(utf8_encode('Radicación'),"Fecha \nRadicado","Fecha \nVencimiento",'Fecha Respuesta','Tercero',utf8_encode('Descripción'),'Estado','Concluida'),NULL,'A3');
	
	if ($_POST[fechaini]!="" && $_POST[fechafin]!="")
	{$cond3=" AND TB1.fechar BETWEEN CAST('$_POST[fechaini]' AS DATE) AND CAST('$_POST[fechafin]' AS DATE)";}
	if($_POST[dependencias]!="")
	{
		$cond2=" AND EXISTS(SELECT TB2.estado FROM planacresponsables TB2, planaccargos TB3 WHERE TB1.numeror=TB2.codradicacion AND TB3.codcargo=TB2.codcargo AND TB3.dependencia='$_POST[dependencias]' AND TB2.codigo=(SELECT MAX(TB4.codigo) FROM planacresponsables TB4 WHERE TB2.codradicacion=TB4.codradicacion AND (TB4.estado='AR' OR TB4.estado='AC' OR TB4.estado='AN')))";
	}
	if($_POST[numero]!=""){$cond1="AND concat_ws(' ', TB1.codigobarras,TB1.idtercero) LIKE '%$_POST[numero]%'";}
	if($_POST[ntercero]!=""){$cond4="AND EXISTS(SELECT TB4.estado FROM terceros TB4 WHERE TB1.idtercero=TB4.cedulanit AND concat_ws(' ', TB4.nombre1,TB4.nombre2,TB4.apellido1,TB4.apellido2,TB4.razonsocial,TB4.cedulanit) LIKE '%$_POST[ntercero]%')";}
	if($_POST[tradicacion]!=""){$cond5="AND tipor='$_POST[tradicacion]'";}
	switch ($_POST[proceso]) 
	{
		case '':	$presqlr="SELECT TB1.* FROM planacradicacion TB1  WHERE TB1.tipot='0' $cond2 $cond1 $cond3 $cond4 $cond5 ORDER BY TB1.numeror DESC";break;
		case 'LN':
		case 'AC':
		case 'AN':	$presqlr="SELECT TB1.* FROM planacradicacion TB1 WHERE TB1.tipot='0' AND TB1.estado='$_POST[proceso]' $cond2 $cond1 $cond3 $cond4 $cond5 ORDER BY TB1.numeror DESC";break;
		case 'AV':	$presqlr="SELECT TB1.* FROM planacradicacion TB1  WHERE TB1.tipot='0' AND EXISTS (SELECT TB2.codigo FROM planacresponsables TB2 WHERE TB2.codradicacion=TB1.numeror $cond2 $cond1 $cond3 $cond4 $cond5 AND ((TB2.fechares > TB1.fechalimite AND TB1.estado='AC') OR (TB1.estado='AN' AND TB1.fechalimite <= CURDATE()))) ORDER BY TB1.numeror DESC";break;
		case 'DL': $presqlr="SELECT TB1.* FROM planacradicacion TB1 WHERE TB1.tipot='0' AND TB1.estado2='3' $cond2 $cond1 $cond3 $cond4 $cond5 ORDER BY TB1.numeror";break;
	}
	ini_set('max_execution_time', 7200);
	$sqlr="$presqlr";
	$resp=mysql_query($sqlr,$linkbd);
	$cont=4;
	while ($row =mysql_fetch_row($resp)) 
	{
		$tercero=strtoupper(utf8_encode(buscatercero($row[7])));
		$descripcion=strtoupper(utf8_encode($row[8]));
		$fechar=date("d-m-Y",strtotime($row[2]));
		$fechav=date("d-m-Y",strtotime($row[6]));
		$fechactual=date("d-m-Y");
		$tmp = explode('-',$fechav);
		$fcpv=gregoriantojd($tmp[1],$tmp[0],$tmp[2]);
		$tmp = explode('-',$fechactual);
		$fcpa=gregoriantojd($tmp[1],$tmp[0],$tmp[2]);
		switch($row[20])
		{
			case "AC":
				if($row[6]!="0000-00-00")
				{
					$sqlac="SELECT fechares FROM planacresponsables WHERE estado='AC' AND codradicacion='$row[0]'";
					$rowac=mysql_fetch_row(mysql_query($sqlac,$linkbd));
					$fechares=explode("-",date('d-m-Y',strtotime($rowac[0])));
					if($fcpv <= gregoriantojd($fechares[1],$fechares[0],$fechares[2])){$imgsem="Vencida";}
					else{$imgsem="Contestada";}
					$imgcon="SI";
					$mfechares=date('d-m-Y',strtotime($rowac[0]));
				}
				else
				{
					$imgcon="src='imagenes/confirm3.png' title='Concluida'";
					$imgsem="Contestada";
					$mfechares="Sin Limite";
					$fechav="Sin Limite";
				}
				break;
			case "LS":
				$imgsem="Revisados";
				$imgcon="SI";
				$mfechares="Solo Lectura";
				$fechav="Sin Limite";
				break;
			case "LN":
				$sqlec="SELECT usuariocon FROM planacresponsables WHERE estado='LN' AND codradicacion='$row[0]'";
				$reslec = mysql_query($sqlec,$linkbd);
				$nlec = mysql_num_rows($reslec);
				if ($nlec==0)
				{
					$imgsem="Revisados";
					$imgcon="SI";
				}
				else
				{
					$imgsem="Pendiantes";
					$imgcon="NO";
				}
				$mfechares="Solo Lectura";
				$fechav="Sin Limite";
				break;
			case "AN": 
				if($row[6]!="0000-00-00")
				{
					if ($fcpv <= $fcpa){$imgsem="Vencida";}
					else {$imgsem="Sin Responder";}
				}
				else
				{
					$imgsem="Sin Responder";
					$fechav="Sin Limite";
				}
				$imgcon="NO";
				$mfechares="00-00-000";
				break;
		}
		$varad = "=\"".$row[1]."\"";
		$objWorksheet->fromArray(array($varad,$fechar,$fechav,$mfechares,utf8_encode($tercero),utf8_encode($descripcion),$imgsem,$imgcon),NULL,"A$cont");
		$objPHPExcel->getActiveSheet()->getStyle("A$cont:H$cont")->applyFromArray($borders);
		$objPHPExcel->getActiveSheet ()->getStyle("E$cont:F$cont")->getAlignment()->setWrapText(true);
		$objPHPExcel-> getActiveSheet ()	
		-> getStyle ("A$cont:H$cont")
		-> getAlignment ()
		-> applyFromArray (array ( 'vertical'  =>  PHPExcel_Style_Alignment :: VERTICAL_TOP ,) );  
		$cont=$cont+1;	
	}
	$objPHPExcel->getActiveSheet()->setTitle('Listado 1');// Renombrar Hoja
	$objPHPExcel->setActiveSheetIndex(0);// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	// --------Cerrar--------
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Listado Documentos Radicados.xlsx"');
	header('Cache-Control: max-age=0');
	header ('Expires: Mon, 15 Dic 2015 09:31:00 GMT'); // Date in the past
	header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
	header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
	header ('Pragma: public'); // HTTP/1.0
	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$objWriter->save('php://output');
	exit;
?>
