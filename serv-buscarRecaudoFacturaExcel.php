<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;

	header("Content-Type: text/html;charset=utf-8");
    require "comun.inc";
	
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$intCodigoUsuario = $_GET['codigo'];
	$intNumeroFactura = $_GET['factura'];
	$intConsecutivo = $_GET['consecutivo'];
	$dateInicio = $_GET['dateInicio'];
	$dateFinal = $_GET['dateFinal'];
	$dateRange ="";
	$total=0;

	$linkbd = conectar_v7();
    $objPHPExcel = new Spreadsheet();
	$objPHPExcel->getActiveSheet()->getStyle('A:J')->applyFromArray(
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
	->mergeCells('A1:j1')
	->mergeCells('A2:j2')
	->setCellValue('A1', 'SERVICIOS PÚBLICOS')
	->setCellValue('A2', 'REPORTE DE RECAUDOS');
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
	-> getStyle ("A3:j3")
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
	$objPHPExcel->getActiveSheet()->getStyle('A1:j1')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A2:j2')->applyFromArray($borders);
	$objPHPExcel->getActiveSheet()->getStyle('A3:j3')->applyFromArray($borders);
	$objWorksheet = $objPHPExcel->getActiveSheet();

	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A3', 'Consecutivo de recaudo')
	->setCellValue('B3', 'Codigos de usuario')
	->setCellValue('C3', 'Nombre')
	->setCellValue('D3', 'Número de factura')
	->setCellValue('E3', 'Fecha de recaudo')
	->setCellValue('F3', 'Descuento')
	->setCellValue('G3', 'Medio de pago')
	->setCellValue('H3', 'Realiza')
	->setCellValue('I3', 'Estado')
	->setCellValue('J3', 'Valor de pago');

	
	if($dateInicio !="" && $dateFinal !=""){
		$arrFechaInicio = explode("/",$dateInicio);
		$arrFechaFinal = explode("/",$dateFinal);
		$dateInicio = ($legacyDate = date_create($arrFechaInicio[2]."-".$arrFechaInicio[1]."-".$arrFechaInicio[0])) instanceof \DateTimeInterface ? date_format($legacyDate,"Y-m-d") : false;
		$dateFinal = ($legacyDate = date_create($arrFechaFinal[2]."-".$arrFechaFinal[1]."-".$arrFechaFinal[0])) instanceof \DateTimeInterface ? date_format($legacyDate,"Y-m-d") : false;
		$dateRange = " AND fecha_recaudo >= '$dateInicio' AND fecha_recaudo <= '$dateFinal'";
	}
	$sql = "SELECT 
			codigo_recaudo as consecutivo,
			DATE_FORMAT(fecha_recaudo,'%d/%m/%Y') as fecha_recaudo,
			cod_usuario, 
			suscriptor as nombre,
			numero_factura,
			descuento_intereses as descuento,
			medio_pago,
			valor_pago,
			usuario as realiza,
			estado 
			FROM srv_recaudo_factura
			WHERE estado='ACTIVO' AND cod_usuario LIKE '$intCodigoUsuario%' AND numero_factura LIKE '$intNumeroFactura%'
			AND codigo_recaudo LIKE '$intConsecutivo%' $dateRange ORDER BY id ASC
	";
	$request = ($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
	$rowExcel = 4;
	
	foreach ($request as $data) {
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$rowExcel", $data['consecutivo'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$rowExcel", $data['cod_usuario'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$rowExcel", strtoupper($data['nombre']), DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$rowExcel", $data['numero_factura'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$rowExcel", $data['fecha_recaudo'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$rowExcel", $data['descuento'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$rowExcel", $data['medio_pago'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$rowExcel", strtoupper($data['realiza']), DataType :: TYPE_STRING)
		->setCellValueExplicit ("I$rowExcel", $data['estado'], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$rowExcel", (float) $data['valor_pago'], DataType :: TYPE_NUMERIC);
		$objPHPExcel->getActiveSheet()->getStyle("A$rowExcel:J$rowExcel")->applyFromArray($borders);
		$rowExcel++;
		$total+=$data['valor_pago'];
	}
	
	$objPHPExcel->setActiveSheetIndex(0)
	->mergeCells("A$rowExcel:I$rowExcel")
	->setCellValue("A$rowExcel", 'TOTAL')
	->setCellValue("J$rowExcel",$total);
	$objPHPExcel->getActiveSheet()->getStyle("A$rowExcel")->getFont()->setBold(true);
	$objPHPExcel->getActiveSheet()->getStyle("A$rowExcel:H$rowExcel")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
	$objPHPExcel->getActiveSheet()->getStyle("H4:H$rowExcel")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(20);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(40);
	$objPHPExcel->getActiveSheet()->getStyle('B4:B'.$objPHPExcel->getActiveSheet()->getHighestRow())->getAlignment()->setWrapText(true); 
	$objPHPExcel->getActiveSheet()->getStyle('C4:C'.$objPHPExcel->getActiveSheet()->getHighestRow())->getAlignment()->setWrapText(true); 
	$objPHPExcel->getActiveSheet()->getStyle('D4:D'.$objPHPExcel->getActiveSheet()->getHighestRow())->getAlignment()->setWrapText(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('Reporte recaudo');
	$objPHPExcel->setActiveSheetIndex(0);
	
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
	header('Content-Disposition: attachment;filename="reporte-recaudo.xlsx"');
	header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    die();
?>