<?php
/**
 * RETIRED: the report of unclassified collections builds its Excel on the
 * server from the filters of the last search at
 * tesoreria/informes/recaudos-por-clasificar
 * (Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReportSpreadsheet).
 * Nothing posts to this page any more, so it answers 410 Gone; the code below
 * is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php  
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
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd=conectar_v7();  
	$objPHPExcel = new Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
        ->setCreator("SPID")
        ->setLastModifiedBy("SPID")
        ->setTitle("Reporte Identificados")
        ->setSubject("Tesoreria")
        ->setDescription("Tesoreria")
        ->setKeywords("Tesoreria")
        ->setCategory("Tesoreria");
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:G1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'IDENTIFICADOS');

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
		-> getStyle ("A2:G2")	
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
	$objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A2', 'COMPROBANTE')
	->setCellValue('B2', 'CONCEPTO')
	->setCellValue('C2', 'TERCERO')
	->setCellValue('D2', 'CUENTA BANCARIA')
	->setCellValue('E2', 'FECHA')
	->setCellValue('F2', 'VALOR')
	->setCellValue('G2', 'ESTADO');
	
    $i=3;
    for($xx=0; $xx<count((array) $_POST['id_recaudo']); $xx++)
    {
        if($_POST['estadoComp'][$xx]=='POR IDENTIFICAR')
        {
            $objPHPExcel-> getActiveSheet ()
            -> getStyle ("G$i")
            -> getFill ()
            -> setFillType (Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('F85D3C');
        }
        else
        {
            $objPHPExcel-> getActiveSheet ()
            -> getStyle ("G$i")
            -> getFill ()
            -> setFillType (Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('45F93D');
        }
        $terceroI = "";
        $terceroI = buscatercero($_POST['tercero'][$xx]);
        //echo $fuenteRp." <br>";
        $objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A$i", $_POST['id_recaudo'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("B$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['concepto'][$xx]), DataType :: TYPE_STRING)
		->setCellValueExplicit ("C$i", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['tercero'][$xx]." - ".$terceroI), DataType :: TYPE_STRING)
		->setCellValueExplicit ("D$i", $_POST['ncuentaban'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("E$i", $_POST['fecha'][$xx], DataType :: TYPE_STRING)
		->setCellValueExplicit ("F$i", (float) $_POST['valor'][$xx], DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("G$i", $_POST['estadoComp'][$xx], DataType :: TYPE_STRING);
		$objPHPExcel->getActiveSheet()->getStyle("A$i:G$i")->applyFromArray($borders);
		$i++;
    }
		
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth('60');
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth('60');
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('IDENTIFICADOS');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="REPORTE IDENTIFICADOS.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>