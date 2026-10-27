<?php
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

	require "comun.inc";
	require "funciones.inc";
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");

	$objPHPExcel = new Spreadsheet();// Crea un nuevo objeto PHPExcel
	$objPHPExcel->getProperties()->setCreator("Ideal 10 SAS")
	   ->setLastModifiedBy("HAFR")
	   ->setTitle("Lista Liquidacion Predial")
	   ->setSubject("Liquidacion")
	   ->setDescription("Liastado de Liquidaciones")
	   ->setKeywords("Liquidacion")
	   ->setCategory("Tesoreria");
	$objPHPExcel->setActiveSheetIndex(0)
		->mergeCells('A1:S1')
		->mergeCells('A2:S2')
  		->setCellValue('A1', 'LIQUIDACION')
     	->setCellValue('A2', 'INFORMACION GENERAL');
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
		-> getStyle ('A3:S3')
		-> getAlignment ()
		-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A3:S3")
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
	$objPHPExcel->getActiveSheet()->getStyle('A1:S1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:S2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:S3')->applyFromArray($borders);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('A')->setWidth(12);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('B')->setWidth(11);
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ('B:C')
		-> getAlignment ()
		-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
	$objPHPExcel-> getActiveSheet()->getColumnDimension('C')->setWidth(10);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('D')->setWidth(20);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('E')->setWidth(55);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('F')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('G')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('H')->setWidth(5);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('I')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('J')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('K')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('L')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('M')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('N')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('O')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('P')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('Q')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('R')->setWidth(15);
	$objPHPExcel-> getActiveSheet()->getColumnDimension('S')->setWidth(15);
	$objWorksheet = $objPHPExcel->getActiveSheet();
	$objWorksheet->fromArray([mb_convert_encoding('No liquidacion', 'ISO-8859-1'),mb_convert_encoding('No Recibo caja', 'ISO-8859-1'),mb_convert_encoding('Vigencia', 'ISO-8859-1'),mb_convert_encoding('Codigo catastral', 'ISO-8859-1'),mb_convert_encoding('Tercero', 'ISO-8859-1'),mb_convert_encoding('Fecha', 'ISO-8859-1'),mb_convert_encoding('Avaluo', 'ISO-8859-1'),mb_convert_encoding('Tasa', 'ISO-8859-1'),mb_convert_encoding('Predial', 'ISO-8859-1'),mb_convert_encoding('Interes Predial', 'ISO-8859-1'),mb_convert_encoding('Bomberil', 'ISO-8859-1'),mb_convert_encoding('Interes Bomberil', 'ISO-8859-1'),mb_convert_encoding('Medio Ambiente', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Interes M. Amb.', 'UTF-8', 'ISO-8859-1'),mb_convert_encoding('Descuentos', 'ISO-8859-1'),mb_convert_encoding('Total', 'ISO-8859-1'),mb_convert_encoding('Estado', 'ISO-8859-1'),mb_convert_encoding('Fecha de pago', 'ISO-8859-1'),mb_convert_encoding('Descuento Intereses', 'ISO-8859-1')],NULL,'A3');


	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET['fecha1'],$fecha);
	$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];

	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET['fecha2'],$fecha);
	$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	$cont=4;

	$crit3 = '';
	$sqlrBase = "SELECT base FROM redglobal WHERE base = 'u657666394_alcaldiarosa'";
	$respBase = mysqli_query($linkbd, $sqlrBase);
	$rowBase = ($respBase ? mysqli_fetch_row($respBase) : null);
	if($rowBase[0]=='u657666394_alcaldiarosa'){
		$crit3=" and tesoliquidapredial.idpredial != 568 ";
	}
	$sqlr="select *from tesoliquidapredial,tesoliquidapredial_det, tesoreciboscaja where tesoliquidapredial.estado<>'' and tesoreciboscaja.fecha BETWEEN '$fechaf' AND '$fechaf2' and tesoreciboscaja.id_recaudo=tesoliquidapredial_det.idpredial and tesoreciboscaja.tipo='1' and tesoreciboscaja.estado!='N' and tesoliquidapredial.idpredial=tesoliquidapredial_det.idpredial $crit3 order by tesoliquidapredial.idpredial ASC";
	$resp = mysqli_query($linkbd, $sqlr);
	//echo $_POST[conanul]."hola";
	while ($row =($resp ? mysqli_fetch_assoc($resp) : null))
	{
		$scrit="";
		if($_GET['conanulados']!='S')
		{
			$scrit="AND estado='S'";
		}
		$sq="select id_recibos,estado, fecha from tesoreciboscaja where tipo='1' and id_recaudo='".$row['idpredial']."'".$scrit;
		$re = mysqli_query($linkbd, $sq);
		$row1 =($re ? mysqli_fetch_array($re) : null);
		$tercero=buscatercero($row['tercero']);

		$sq2="select avaluo from tesoprediosavaluos where codigocatastral='".$row['codigocatastral']."' and vigencia='".$row['vigliquidada']."'";
		$re2 = mysqli_query($linkbd, $sq2);
		$row2 =($re2 ? mysqli_fetch_array($re2) : null);
		if($row1[0]!='')
		{
			$predial = 0;
			$bomberil = 0;
			$ambiental = 0;

			$sqlrDesc = "SELECT descuentointpredial, descuentointbomberil, descuentointambiental FROM tesoliquidapredial_desc WHERE id_predial=".$row['idpredial']." AND vigencia=".$row['vigliquidada']."";
			$respDesc = mysqli_query($linkbd, $sqlrDesc);
			$rowDesc = ($respDesc ? mysqli_fetch_row($respDesc) : null);

			$intpredial = $row['intpredial']-$rowDesc[0];
			$intbomberil = $row['intbomb']-$rowDesc[1];
			$intambiental = $row['intmedioambiente']-$rowDesc[2];
			$tasa=$predial*1000/$row2[0];
			if(round($tasa)==0.0)
			{
				$tasa=$row['tasav'];
			}

            $descIntereses = $rowDesc[0] + $rowDesc[1] + $rowDesc[2];

			$objWorksheet->fromArray([$row['idpredial'],$row1[0],$row['vigliquidada'],"COD:".$row['codigocatastral'],$row['tercero']." - ".$tercero,$row['fecha'],$row2[0],round($tasa,2),$row['predial'],$intpredial,$row['bomberil'],$intbomberil,$row['medioambiente'],$intambiental,$row['descuentos'],$row['totaliquidavig'],$row1[1],$row1[2],$descIntereses],NULL,"A$cont");
			$objPHPExcel->getActiveSheet()->getStyle("A$cont:S$cont")->applyFromArray($borders);
			$objPHPExcel->getActiveSheet()->getStyle("H$cont:I$cont")->getNumberFormat()
			->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
			$objPHPExcel->getActiveSheet()->getStyle('A3:S3')->getAlignment()->applyFromArray(['vertical' => Alignment::VERTICAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('A4:S4')->getAlignment()->applyFromArray(['vertical' => Alignment::VERTICAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('A4')->getAlignment()->applyFromArray(['horizontal' => Alignment::HORIZONTAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('J:K')->getAlignment()->applyFromArray(['horizontal' => Alignment::HORIZONTAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('F3:H3')->getAlignment()->applyFromArray(['horizontal' => Alignment::HORIZONTAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('C3')->getAlignment()->applyFromArray(['horizontal' => Alignment::HORIZONTAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('A:S')->getAlignment()->applyFromArray(['vertical' => Alignment::VERTICAL_CENTER,]);
			$objPHPExcel->getActiveSheet()->getStyle('A')->getAlignment()->applyFromArray(['horizontal' => Alignment::HORIZONTAL_CENTER,]);
			$objPHPExcel-> getActiveSheet()-> getStyle ("A3:S3")-> getFont ()-> setBold ( true );

			$cont=$cont+1;
		}

	}
	$objPHPExcel->getActiveSheet()->setTitle('Listado 1');// Renombrar Hoja
	$objPHPExcel->setActiveSheetIndex(0);// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	// --------Cerrar--------
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Listado Liquidacion predial.xlsx"');
	header('Cache-Control: max-age=0');
	header ('Expires: Mon, 15 Dic 2015 09:31:00 GMT'); // Date in the past
	header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
	header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
	header ('Pragma: public'); // HTTP/1.0
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;

