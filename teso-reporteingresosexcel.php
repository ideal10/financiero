<?php  
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Font;

	require 'comun.inc';
	require 'funciones.inc';
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $listaRecibos = unserialize($_POST['lista_recibos']);
	$listaNumero = unserialize($_POST['lista_numero']);
	$listaNombre = unserialize($_POST['lista_nombre']);
	$listaConcepto = unserialize($_POST['lista_concepto']);
	$listaFecha = unserialize($_POST['lista_fecha']);	
	$listaUsuario = unserialize($_POST['lista_usuario']);
	$listaValor = unserialize($_POST['lista_valor']);
	$listaLiquidacion = unserialize($_POST['lista_liquidacion']);
	$listaTipo = unserialize($_POST['lista_tipo']);
	$listaEstado = unserialize($_POST['lista_estado']);

	$objPHPExcel = new Spreadsheet();
	$objPHPExcel->getProperties()
		->setCreator("IDEAL")
		->setLastModifiedBy("IDEAL")
		->setTitle("Reporte General de Ingresos")
		->setSubject("Tesoreria")
		->setDescription("Tesoreria")
		->setKeywords("Tesoreria")
		->setCategory("Reporte Ingresos");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:J1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'Ingresos');
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('SansSerif');
	$objFont->setSize(8); 
	$objFont->setBold(true);
	$objFont->setUnderline(Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( Color::COLOR_BLACK);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER); 
	$objAlign->setVertical(Alignment::VERTICAL_CENTER); 
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:J2")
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:J2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
		->setCellValue('A2', 'No Recibo')
		->setCellValue('B2', 'No Ingresos')
		->setCellValue('C2', 'Nombre Ingreso')
		->setCellValue('D2', 'Concepto')
		->setCellValue('E2', 'Fecha')
		->setCellValue('F2', 'Usuario')
		->setCellValue('G2', 'Valor')
		->setCellValue('H2', 'No Liquidación')
		->setCellValue('I2', 'Tipo')
		->setCellValue('J2', 'ESTADO');
	$i=3;
    for($ii=0;$ii<count(is_array($listaRecibos ?? null) ? $listaRecibos : []);$ii++){
        $valor = str_replace(['.', ','], '', $listaValor[$ii]);
        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", (float) $listaRecibos[$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("B$i", (float) $listaNumero[$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("C$i", $listaNombre[$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $listaConcepto[$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $listaFecha[$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", $listaUsuario[$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("G$i", (float) $valor, DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("H$i", (float) $listaLiquidacion[$ii], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("I$i", $listaTipo[$ii], DataType :: TYPE_STRING)
		->setCellValueExplicit ("J$i", $listaEstado[$ii], DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:J$i")->applyFromArray($borders);

        $objPHPExcel->getActiveSheet()
            ->getStyle("G$i")
            ->getNumberFormat()
            ->setFormatCode('#,##0.00');
        $i++;
    }
	
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(40);
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(30);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('INGRESOS');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="REPORTE GENERAL INGRESOS.xls"');
header('Cache-Control: max-age=0');
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>