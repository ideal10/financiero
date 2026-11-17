<?php
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Font;

	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require"comun.inc";
	require"funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$listantr = !empty($_POST['lista_ntr']) ? unserialize($_POST['lista_ntr']) : [];
	$listasector = !empty($_POST['lista_sector']) ? unserialize($_POST['lista_sector']) : [];
	$listaproyecto = !empty($_POST['lista_proyecto']) ? unserialize($_POST['lista_proyecto']) : [];
	$listafuente = !empty($_POST['lista_fuente']) ? unserialize($_POST['lista_fuente']) : [];
	$listarubro = !empty($_POST['lista_rubro']) ? unserialize($_POST['lista_rubro']) : [];
	$listacsf = !empty($_POST['lista_csf']) ? unserialize($_POST['lista_csf']) : [];
	$listassf = !empty($_POST['lista_ssf']) ? unserialize($_POST['lista_ssf']) : [];
	$listasumcsf = !empty($_POST['lista_sumcsf']) ? unserialize($_POST['lista_sumcsf']) : [];
	$listasumssf = !empty($_POST['lista_sumssf']) ? unserialize($_POST['lista_sumssf']) : [];
	$linkbd=conectar_v7();
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("Reporte")
		->setSubject("Presupuesto")
		->setDescription("Presupuesto")
		->setKeywords("Presupuesto")
		->setCategory("Presupuesto");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:I1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'REPORTE GESTION DE PROYECTOS POR SECTOR');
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
			->setCellValue('A2', 'No')
			->setCellValue('B2', 'SECTOR')
			->setCellValue('C2', 'PROYECTO')
			->setCellValue('D2', 'FUENTE')
			->setCellValue('E2', 'RUBRO')
			->setCellValue('F2', 'VALOR CSF')
			->setCellValue('G2', 'VALOR SSF')
			->setCellValue('H2', 'VALOR TOTAL CSF')
			->setCellValue('I2', 'VALOR TOTAL CFF');
	$posi=3;
	for($ii=0;$ii<count (is_countable($listantr) ? $listantr : (array) $listantr);$ii++)
	{
		$fposi=$posi +$listantr[$ii] -1;
		$objPHPExcel->getActiveSheet()->mergeCells("A$posi:A$fposi");
		$objPHPExcel->getActiveSheet()->mergeCells("B$posi:B$fposi");
		$objPHPExcel->getActiveSheet()->mergeCells("H$posi:H$fposi");
		$objPHPExcel->getActiveSheet()->mergeCells("I$posi:I$fposi");
		$objAlign=$objPHPExcel->getActiveSheet()->getStyle("A$posi")->getAlignment();
		$objAlign->setHorizontal(Alignment::HORIZONTAL_CENTER);
		$objAlign->setVertical(Alignment::VERTICAL_CENTER);
		$objAlign=$objPHPExcel->getActiveSheet()->getStyle("B$posi")->getAlignment();
		$objAlign->setVertical(Alignment::VERTICAL_CENTER);
		$objAlign=$objPHPExcel->getActiveSheet()->getStyle("H$posi")->getAlignment();
		$objAlign->setVertical(Alignment::VERTICAL_CENTER);
		$objAlign=$objPHPExcel->getActiveSheet()->getStyle("I$posi")->getAlignment();
		$objAlign->setVertical(Alignment::VERTICAL_CENTER);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$posi", $ii, DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$posi", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$listasector[$ii]), DataType :: TYPE_STRING)
		->setCellValueExplicit ("H$posi", (float) round ($listasumcsf[$ii],0,\RoundingMode::HalfAwayFromZero), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("I$posi", (float) round ($listasumssf[$ii],0,\RoundingMode::HalfAwayFromZero), DataType :: TYPE_NUMERIC);
		$posi=$listantr[$ii]+$posi;
	}
	$i=3;
	for($ii=0;$ii<count (is_countable($listaproyecto) ? $listaproyecto : (array) $listaproyecto);$ii++)
	{
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("C$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$listaproyecto[$ii]), DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$listafuente[$ii]), DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$listarubro[$ii]), DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", (float) round ($listacsf[$ii],0,\RoundingMode::HalfAwayFromZero), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", (float) round ($listassf[$ii],0,\RoundingMode::HalfAwayFromZero), DataType :: TYPE_NUMERIC);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:I$i")->applyFromArray($borders);
		
		$i++;
	}
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true); 

	$objPHPExcel->getActiveSheet()->setTitle('Reporte');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Reporte Sectores.xlsx"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;

?>