<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Font;

	require "comun.inc";
	require "funciones.inc";
    require "Librerias/core/Helpers.php";
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();

	$objPHPExcel = new Spreadsheet();
	
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("Informe de recaudos")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:I1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', "Informe de recaudos");
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_BLACK);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(Alignment::VERTICAL_CENTER);
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:I2")
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")	
		-> getFill ()
		-> setFillType (Fill :: FILL_SOLID)
		-> getStartColor ()
		-> setRGB ('A6E5F3');
	$borders = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['argb' => 'FF000000'],
			]
		],
	];

	$objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A2', 'Tipo movimiento')
        ->setCellValue('B2', 'Número de recaudo')
		->setCellValue('C2', 'Número factura')
		->setCellValue('D2', 'Código usuario')
        ->setCellValue('E2', 'Fecha')
        ->setCellValue('F2', 'Medio de pago')
        ->setCellValue('G2', 'Valor de recaudo')
        ->setCellValue('H2', 'Valor contabilidad')
        ->setCellValue('I2', 'Diferencia');
    
    if ($_POST['fechaini'] != "" && $_POST['fechafin'] != "") {
        $fec = explode("/", $_POST['fechaini']);
        $fechaInicial = $fec[2].'-'.$fec[1].'-'.$fec[0];

        $fec = explode("/", $_POST['fechafin']);
        $fechaFinal = $fec[2].'-'.$fec[1].'-'.$fec[0];

		$medioPago = $_POST['medioPago'];
		$searchCaja = $medioPago != "" ? " AND caja.tipo_pago = '$medioPago'" : "";
		$searchAcuerdo = $medioPago != "" ? " AND acuerdo.medio_pago = '$medioPago'" : "";
		$searchAnticipo = $medioPago != "" ? " AND anticipo.recaudo_en = '$medioPago'" : "";
        
        $sql_recaudos = "SELECT caja.consecutivo, caja.fecha, caja.tipo_pago, caja.valor_pago, cliente.cod_usuario, caja.numero_factura
		FROM srvrecibo_caja caja 
		INNER JOIN srvclientes cliente ON caja.id_cliente = cliente.id
		WHERE caja.estado = 'S' AND caja.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchCaja ORDER BY caja.consecutivo ASC";
		$row_recaudos = ($legacyQueryResult = mysqli_query($linkbd, $sql_recaudos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
		
		$sql_acuerdos = "SELECT acuerdo.id, acuerdo.fecha, acuerdo.medio_pago, acuerdo.valor_abono, cliente.cod_usuario, acuerdo.numero_factura
		FROM srvacuerdos_pago acuerdo
		INNER JOIN srvclientes cliente ON acuerdo.id_cliente = cliente.id 
		WHERE (acuerdo.estado = 'S' OR acuerdo.estado = 'F') AND acuerdo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAcuerdo 
		ORDER BY acuerdo.id ASC";

		$row_acuerdos = ($legacyQueryResult = mysqli_query($linkbd, $sql_acuerdos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

		$sql_anticipos = "SELECT anticipo.id, anticipo.fecha, anticipo.recaudo_en, anticipo.valor_total, cliente.cod_usuario
		FROM srvrecaudo_anticipo anticipo
		INNER JOIN srvclientes cliente ON anticipo.id_cliente = cliente.id 
		WHERE (anticipo.estado = 'S' OR anticipo.estado = 'F') AND anticipo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAnticipo ORDER BY anticipo.id ASC";
		$row_anticipos = ($legacyQueryResult = mysqli_query($linkbd, $sql_anticipos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    }

    $i = 3;

    foreach ($row_recaudos as $recaudo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $recaudo[consecutivo] AND tipo_comp = 30 AND cuenta LIKE '11%'";
		$rowComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobante)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $diferencia = $recaudo["valor_pago"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Recaudo factura", DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $recaudo["consecutivo"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $recaudo["numero_factura"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $recaudo["cod_usuario"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", date('d-m-Y',strtotime($recaudo['fecha'])), DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $recaudo['tipo_pago'], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", (float) $recaudo['valor_pago'], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $rowComprobante['valor_total'], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", (float) $diferencia, DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);

        $i++;    
    }

    foreach ($row_acuerdos as $acuerdo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $acuerdo[id] AND tipo_comp = 39 AND cuenta LIKE '11%'";
		$rowComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobante)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $diferencia = $acuerdo["valor_abono"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Acuerdo de pago", DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $acuerdo["id"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", $acuerdo["numero_factura"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $acuerdo["cod_usuario"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", date('d-m-Y',strtotime($acuerdo['fecha'])), DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $acuerdo['medio_pago'], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", (float) $acuerdo['valor_abono'], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $rowComprobante['valor_total'], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", (float) $diferencia, DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);

        $i++;    
    }

    foreach ($row_anticipos as $anticipo) {
        $sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $anticipo[id] AND tipo_comp = 40 AND cuenta LIKE '11%'";
		$rowComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobante)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $diferencia = $anticipo["valor_total"] - $rowComprobante["valor_total"];

        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", "Recaudo por anticipo", DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", $anticipo["id"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", "N/A", DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $anticipo["cod_usuario"], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", date('d-m-Y',strtotime($anticipo['fecha'])), DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $anticipo['recaudo_en'], DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$i", (float) $anticipo['valor_total'], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$i", (float) $rowComprobante['valor_total'], DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$i", (float) $diferencia, DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);

        $i++;    
    }

	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="informe_recaudos.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
	$objWriter->save('php://output');
	exit;
?>