<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;


    require "comun.inc";
    require "funciones.inc";
	require "funcionesSP.inc.php";
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd = conectar_v7();
    $objPHPExcel = new Spreadsheet();
	$objPHPExcel->getActiveSheet()->getStyle('A:I')->applyFromArray(
		[
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_CENTER,
				'vertical' => Alignment::VERTICAL_CENTER
			]
		]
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
	->mergeCells('A1:I1')
	->mergeCells('A2:I2')
	->setCellValue('A1', 'PLANEACIÓN ESTRATÉGICA')
	->setCellValue('A2', 'REPORTE PLAN ANUAL DE ADQUISICIONES');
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
	-> getStyle ('A3:j3')
	-> getAlignment ()
	-> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A2")
	-> getFill ()
	-> setFillType (Fill :: FILL_SOLID)
	-> getStartColor ()
	-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
	-> getStyle ("A3:I3")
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
	$objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:I3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();

	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A3', 'Codigo')
	->setCellValue('B3', 'Descripción')
	->setCellValue('C3', 'Duración estimada')
	->setCellValue('D3', 'Modalidad selección')
	->setCellValue('E3', 'Fuente')
	->setCellValue('F3', 'Valor estimado')
    ->setCellValue('G3', 'Valor estimado vigente actual')
	->setCellValue('H3', 'Codigos UNSPSC')
	->setCellValue('I3', 'Responsable');

	$sql="SELECT * FROM contraplancompras WHERE vigencia='".vigencia_usuarios($_SESSION['cedulausu'])."' $crit1 $crit2  ORDER BY id ASC";
	$request = mysqli_query($linkbd,$sql);
	$row = $request instanceof \mysqli_result ? mysqli_fetch_all(($request), MYSQLI_ASSOC) : [];
	$cont = 0;
	$rowExcel = 4;

	foreach ($row as $value) {
		$modalidad = (($legacyQueryResult = mysqli_query($linkbd,"SELECT nombre FROM plan_modalidad_seleccion WHERE codigo='$value[modalidad]'")) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null)[0];
		$fuente = (($legacyQueryResult = mysqli_query($linkbd,"SELECT nombre FROM plan_fuentes_paa WHERE codigo='$value[fuente]'")) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null)[0];
		$duracion = "$value[duracionest] meses y $value[dias] dias";
		// Normalizar responsable: eliminar saltos de línea y colapsar espacios múltiples
		$responsable = $value['contacto_respon'];
		$responsable = str_replace(["\r", "\n"], ' ', $responsable);
		$responsable = preg_replace('/\s+/', ' ', $responsable);
		$responsable = trim($responsable);

		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$rowExcel", $value['codplan'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$rowExcel", $value['descripcion'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$rowExcel", $duracion, DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$rowExcel", "$value[modalidad] - $modalidad", DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$rowExcel", "$value[fuente] - $fuente", DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$rowExcel", number_format((float) ($value['valortotalest'] ?? 0), 2), DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$rowExcel", number_format((float) ($value['valorestvigactual'] ?? 0), 2), DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$rowExcel", str_replace('-',"\n",$value['codigosunspsc']), DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$rowExcel", $responsable, DataType :: TYPE_STRING);

		$objPHPExcel->getActiveSheet()->getStyle("A$rowExcel:I$rowExcel")->applyFromArray($borders);
		$cont++;
		$rowExcel++;
	}


    //----Propiedades de la hoja
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(50);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getStyle('H4:H'.$objPHPExcel->getActiveSheet()->getHighestRow())->getAlignment()->setWrapText(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('Plan anual');
	$objPHPExcel->setActiveSheetIndex(0);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="reporte-plan-anual.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    die();

?>
