<?php
	$arrData = $data["data"];	
	$arrFechaInicial = explode("-",$_POST['fecha_inicial']);
	$arrFechaFinal = explode("-",$_POST['fecha_final']);
	$strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
	$strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
	$strDestino = $_POST["destino"];
	$strModulo = $data['modulo'];
	$strTitulo = $data['titulo_pagina'];
	$strDestino = $_POST["nombre_destino"];
	$arrDet = $arrData['data'];
	$strFileName = $data['nombre_archivo'];
	$colores = getColores();

	$objPHPExcel = new PHPExcel();
	$objPHPExcel->getActiveSheet()->getStyle('A:J')->applyFromArray(
		array(
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
				'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
			)
		)
	);

	$objPHPExcel->getProperties()
	->setCreator("IDEAL 10")
	->setLastModifiedBy("IDEAL 10")
	->setTitle("Exportar Excel con PHP")
	->setSubject("Documento de prueba")
	->setDescription("Documento generado con PHPExcel")
	->setKeywords("usuarios phpexcel")
	->setCategory("reportes");

	//----Cuerpo de Documento----
	$objPHPExcel->setActiveSheetIndex(0)
	->mergeCells('A1:H1')
	->mergeCells('A2:H2')
	->mergeCells('B3:H3')
	->mergeCells('B4:H4')
	->mergeCells('B5:H5')
	->mergeCells('B6:H6')
	->setCellValue('A1', $strModulo)
	->setCellValue('A2', $strTitulo)
	->setCellValue('A3', 'Fecha')
	->setCellValue('A4', 'Destino economico')
	->setCellValue('A5', 'Neto a pagar')
	->setCellValue('A6', 'Valor en letras')
	->setCellValue('B3', "Desde ".$strFechaInicial." Hasta ".$strFechaFinal)
	->setCellValue('B4', $strDestino)
	->setCellValue('B5', "$".number_format($arrData['total_valor'],0))
	->setCellValue('B6', $arrData['total_valor_letras']);

	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ($colores['blue_light']['hex']);
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A4")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ($colores['blue_light']['hex']);
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A5")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ($colores['blue_light']['hex']);
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A6")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ($colores['blue_light']['hex']);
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
	-> getStyle ('A4:j4')
	-> getAlignment ()
	-> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) );
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID);

	$borders = array(
		'borders' => array(
			'allborders' => array(
				'style' => PHPExcel_Style_Border::BORDER_THIN,
			'color' => array('argb' => 'FF000000'),
			)
		),
	);
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A7', 'Retenciones/ingresos')
	->setCellValue('B7', "Tercero")
	->setCellValue('C7', "Nombre")
	->setCellValue('D7', "No. documento")
	->setCellValue('E7', "Tipo documento")
	->setCellValue('F7', "Concepto")
	->setCellValue('G7', "Base")
	->setCellValue('H7', "Valor");
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A7:H7")
		-> getFill ()
		-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ($colores['blue_light']['hex']);

	
	$objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A4:H4')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A5:H5')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A6:H6')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A7:H7')->applyFromArray($borders);


	$objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
	$objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
	$objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
	$objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
	$objPHPExcel->getActiveSheet()->getStyle("A7:H7")->getFont()->setBold(true);

	$retencion = !empty($arrDet) ? $arrDet[0]['nombre_descuentos'] : "";
	$acumulador = 0;
	$baseTotalRete = 0;
	$cont = 0;
	$row = 8;
	$totalData = count(is_array($arrDet ?? null) ? $arrDet : []);

	$formato = "#,##0.00";
	foreach ($arrDet as $data) {
		if($retencion != $data['nombre_descuentos']){
			$objPHPExcel->setActiveSheetIndex(0)
			->mergeCells("A$row:F$row")
			->setCellValue("A$row", "Total de retencion/ingreso ".$retencion)
			->setCellValue("G$row", $baseTotalRete)
			->setCellValue("H$row", $acumulador);
			$acumulador = 0;
			$baseTotalRete = 0;
			$objPHPExcel-> getActiveSheet ()
			-> getStyle ("A$row:H$row")
			-> getFill ()
			-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
			-> getStartColor ()
			-> setRGB ($colores['blue_light']['hex']);
			$objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->getFont()->setBold(true);
			$objPHPExcel->setActiveSheetIndex(0)->getStyle("G$row:H$row")->getNumberFormat()->setFormatCode($formato);
			$objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
			$row++;
		}

		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$row", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$row", $data['tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$row", $data['nombre_tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$row", $data['bancos'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$row", $data['cuenta_bancos'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$row", $data['concepto'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$row", $data['cuentas'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$row", $data['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

		$objPHPExcel->setActiveSheetIndex(0)->getStyle("G$row:H$row")->getNumberFormat()->setFormatCode($formato);
		$objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);

		$row++;
		$retencion = $data['nombre_descuentos'];
		$acumulador += round($data['valor'],0);
		$baseTotalRete += round($data['cuentas'],0);
		$cont++;
		if($cont == $totalData){
			$objPHPExcel->setActiveSheetIndex(0)
			->mergeCells("A$row:F$row")
			->setCellValue("A$row", "Total de retencion/ingreso ".$retencion)
			->setCellValue("G$row", $baseTotalRete)
			->setCellValue("H$row", $acumulador);
			$acumulador = 0;
			$baseTotalRete = 0;
			$objPHPExcel-> getActiveSheet ()
			-> getStyle ("A$row:H$row")
			-> getFill ()
			-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
			-> getStartColor ()
			-> setRGB ($colores['blue_light']['hex']);
			$objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->getFont()->setBold(true);	
			$objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
			$objPHPExcel->setActiveSheetIndex(0)->getStyle("G$row:H$row")->getNumberFormat()->setFormatCode($formato);
			$row++;
		}

	}

	$objPHPExcel->setActiveSheetIndex(0)
	->mergeCells("A$row:F$row")
	->setCellValue("A$row", "Total")
	->setCellValue("G$row", $arrData['total_cuentas'])
	->setCellValue("H$row", $arrData['total_valor']);
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A$row:F$row")
	-> getFill ()
	-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ($colores['blue_light']['hex']);
	$objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->getFont()->setBold(true);
	$objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)->getStyle("G$row:H$row")->getNumberFormat()->setFormatCode($formato);

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);

	//----Guardar documento----
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
	$objWriter->save('php://output');
	
?>