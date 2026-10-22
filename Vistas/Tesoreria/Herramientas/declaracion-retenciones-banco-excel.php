<?php
	$arrData = $data["data"];	
	$arrFechaInicial = explode("-",$_POST['fecha_inicial']);
	$arrFechaFinal = explode("-",$_POST['fecha_final']);
	$strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
	$strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
	$strDestino = $_POST["nombre_destino"];
	$strModulo = $data['modulo'];
	$strTitulo = $data['titulo_pagina'];
	$arrDet = $data["banco"];

	$strFileName = $data['nombre_archivo'];
	$type = $_POST["type"];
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
	$formato = "#,##0.00";
	if($type == 1){

		$objPHPExcel->setActiveSheetIndex(0)
		->mergeCells('A1:E1')
		->mergeCells('A2:E2')
		->mergeCells('B3:E3')
		->mergeCells('B4:E4')
		->mergeCells('B5:E5')
		->mergeCells('B6:E6')
		->setCellValue('A1', $strModulo)
		->setCellValue('A2', $strTitulo)
		->setCellValue('A3', 'Fecha')
		->setCellValue('A4', 'Destino economico')
		->setCellValue('A5', 'Neto a pagar')
		->setCellValue('A6', 'Valor en letras')
		->setCellValue('B3', "Desde ".$strFechaInicial." Hasta ".$strFechaFinal)
		->setCellValue('B4', $strDestino)
		->setCellValue('B5', "$".number_format($arrData["data"]['total_valor'],0))
		->setCellValue('B6', $arrData["data"]['total_valor_letras']);
	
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
		-> getStyle ('A4:E4')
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
		->setCellValue('A6', 'Retenciones/ingresos')
		->setCellValue('B6', "Cuenta bancaria")
		->setCellValue('C6', "Banco")
		->setCellValue('D6', "Base")
		->setCellValue('E6', "Valor");
		$objPHPExcel-> getActiveSheet ()
			-> getStyle ("A6:E6")
			-> getFill ()
			-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
			-> getStartColor ()
			-> setRGB ($colores['blue_light']['hex']);
		$objPHPExcel->getActiveSheet()->getStyle("A6:E6")->getFont()->setBold(true);
		$objPHPExcel->getActiveSheet()->getStyle('A1:E1')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A2:E2')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A3:E3')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A4:E4')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A5:E5')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A6:E6')->applyFromArray($borders);
	
		$objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
		$objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
		$objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
	
		$retencion = !empty($arrDet) ? $arrDet[0]['nombre_descuentos'] : "";
		$acumulador = 0;
		$baseTotalRete = 0;
		$cont = 0;
		$row = 7;
		$totalData = count(is_array($arrDet ?? null) ? $arrDet : []);
		

		foreach ($arrDet as $data) {
			if($retencion != $data['nombre_descuentos']){
				$objPHPExcel->setActiveSheetIndex(0)
				->mergeCells("A$row:C$row")
				->setCellValue("A$row", "Total de retencion/ingreso ".$retencion)
				->setCellValue("D$row", $baseTotalRete)
				->setCellValue("E$row", $acumulador);

				$objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->getFont()->setBold(true);
				$objPHPExcel->setActiveSheetIndex(0)->getStyle("D$row:E$row")->getNumberFormat()->setFormatCode($formato);
				$objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->applyFromArray($borders);

				$acumulador = 0;
				$baseTotalRete = 0;
				$objPHPExcel-> getActiveSheet ()
				-> getStyle ("A$row:E$row")
				-> getFill ()
				-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
				-> getStartColor ()
				-> setRGB ($colores['blue_light']['hex']);
				$row++;
			}
	
			$objPHPExcel->setActiveSheetIndex(0)
			->setCellValueExplicit ("A$row", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("B$row", $data['cuenta_banco'], PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("C$row", $data['tercero_banco'], PHPExcel_Cell_DataType :: TYPE_STRING)
			->setCellValueExplicit ("D$row", $data['cuentas'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
			->setCellValueExplicit ("E$row", $data['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
			$objPHPExcel->setActiveSheetIndex(0)->getStyle("D$row:E$row")->getNumberFormat()->setFormatCode($formato);
			$objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->applyFromArray($borders);
	
			$retencion = $data['nombre_descuentos'];
			$acumulador += round($data['valor'],0);
			$baseTotalRete += round($data['cuentas'],0);
			if($cont == $totalData){
				$objPHPExcel->setActiveSheetIndex(0)
				->mergeCells("A$row:C$row")
				->setCellValue("A$row", "Total de retencion/ingreso ".$retencion)
				->setCellValue("D$row", $baseTotalRete)
				->setCellValue("E$row", $acumulador);

				$objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->getFont()->setBold(true);
				$objPHPExcel->setActiveSheetIndex(0)->getStyle("D$row:E$row")->getNumberFormat()->setFormatCode($formato);
				$objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->applyFromArray($borders);

				$acumulador = 0;
				$baseTotalRete = 0;
				$objPHPExcel-> getActiveSheet ()
				-> getStyle ("A$row:E$row")
				-> getFill ()
				-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
				-> getStartColor ()
				-> setRGB ($colores['blue_light']['hex']);
				$row++;
			}
			$row++;
			$cont++;
		}

		$objPHPExcel->setActiveSheetIndex(0)
		->mergeCells("A$row:C$row")
		->setCellValue("A$row", "Total")
		->setCellValue("D$row", $arrData["data"]['total_cuentas'])
		->setCellValue("E$row", $arrData["data"]['total_valor']);

		$objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->getFont()->setBold(true);
		$objPHPExcel->setActiveSheetIndex(0)->getStyle("D$row:E$row")->getNumberFormat()->setFormatCode($formato);
		$objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->applyFromArray($borders);

		$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A$row:E$row")
		-> getFill ()
		-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ($colores['blue_light']['hex']);
	
		$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
		$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
		$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
		$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
		$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	}else{
		$arrDet = $data['banco_det'];

		$objPHPExcel->setActiveSheetIndex(0)
		->mergeCells('A1:C1')
		->mergeCells('A2:C2')
		->mergeCells('B3:C3')
		->mergeCells('B4:C4')
		->mergeCells('B5:C5')
		->mergeCells('B6:C6')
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
		-> getStyle ('A4:C4')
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
		->setCellValue('A6', "Codigo")
		->setCellValue('B6', "Nombre")
		->setCellValue('C6', "Valor");

		$objPHPExcel-> getActiveSheet ()
			-> getStyle ("A6:C6")
			-> getFill ()
			-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
			-> getStartColor ()
			-> setRGB ($colores['blue_light']['hex']);

		$objPHPExcel->getActiveSheet()->getStyle("A6:C6")->getFont()->setBold(true);
		$objPHPExcel->getActiveSheet()->getStyle('A1:C1')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A2:C2')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A3:C3')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A4:C4')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A5:C5')->applyFromArray($borders);
		$objPHPExcel->getActiveSheet()->getStyle('A6:C6')->applyFromArray($borders);

		$objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
		$objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
		$objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);

		$total = 0;
		$row = 7;
		$totalData = count(is_array($arrDet ?? null) ? $arrDet : []);
		foreach ($arrDet as $data) {
			$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue("A$row", $data["cuenta"])
			->setCellValue("B$row", $data["nombre"])
			->setCellValue("C$row", $data["total"]);
			
			$objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->getFont()->setBold(true);
			$objPHPExcel->setActiveSheetIndex(0)->getStyle("C$row")->getNumberFormat()->setFormatCode($formato);
			$objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->applyFromArray($borders);

			$objPHPExcel-> getActiveSheet ()
			-> getStyle ("A$row:C$row")
			-> getFill ()
			-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
			-> getStartColor ()
			-> setRGB ($colores['blue_light']['hex']);
			$row++;

			foreach($data["detalle"] as $det){
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValueExplicit ("A$row", $det["sigla"]."-".$det["codigo"], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("B$row", $det['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("C$row", $det['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

				$objPHPExcel->setActiveSheetIndex(0)->getStyle("C$row")->getNumberFormat()->setFormatCode($formato);
				$objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->applyFromArray($borders);
				$row++;
			}

			$total+=$data["total"];
		}

		$objPHPExcel->setActiveSheetIndex(0)
		->mergeCells("A$row:B$row")
		->setCellValue("A$row", "Total")
		->setCellValue("C$row", $total);

		$objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->getFont()->setBold(true);
		$objPHPExcel->setActiveSheetIndex(0)->getStyle("C$row")->getNumberFormat()->setFormatCode($formato);
		$objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->applyFromArray($borders);

		$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A$row:C$row")
		-> getFill ()
		-> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ($colores['blue_light']['hex']);

		$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
		$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
		$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	}

	//----Guardar documento----
	header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
	$objWriter->save('php://output');
	
?>