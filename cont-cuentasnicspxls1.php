<?php  
	require __DIR__ . '/vendor/autoload.php';
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    
	//----Propiedades----
	$objPHPExcel->getProperties()
        ->setCreator("IDEAL 10")
        ->setLastModifiedBy("IDEAL 10")
        ->setTitle("Catalogo de Cuentas NICSP")
        ->setSubject("Contabilidad")
        ->setDescription("Contabilidad")
        ->setKeywords("Contabilidad")
        ->setCategory("Contabilidad");
        
	//----Cuerpo de Documento----
	$objPHPExcel->getActiveSheet()->mergeCells('A1:F1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'NICSP');

	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New'); 
	$objFont->setSize(15); 
	$objFont->setBold(true); 
	$objFont->setUnderline(PhpOffice\PhpSpreadsheet\Style\Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK);

	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER); 
	$objAlign->setVertical(PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER); 
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A2:F2")	
        -> getFill ()
        -> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
	$objPHPExcel-> getActiveSheet ()
		-> getStyle ("A1")	
        -> getFill ()
        -> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('A6E5F3');
	$borders = array(
      'borders' => array(
        'allborders' => array(
          'style' => PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
          'color' => array('argb' => 'FF000000'),
        )
      ),
    );
	$objPHPExcel->getActiveSheet()->getStyle('A2:F2')->applyFromArray($borders);
	$objPHPExcel->setActiveSheetIndex(0)
	->setCellValue('A2', 'Item')
	->setCellValue('B2', 'CUENTA')
	->setCellValue('C2', 'DESCRIPCION')
	->setCellValue('D2', 'TIPO')
	->setCellValue('E2', 'ESTADO')
	->setCellValue('F2', 'NATURALEZA');
	
	$xx=3;
    for($i=0; $i<count($_POST['item']); $i++)
    {
		$objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit ("A$xx", $_POST['item'][$i], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("B$xx", $_POST['cuenta'][$i], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$xx", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['descripcion'][$i]), PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("D$xx", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['tipo'][$i]), PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$xx", iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['estado'][$i]), PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$xx", $_POST['naturaleza'][$i], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING);
        $objPHPExcel->getActiveSheet()->getStyle("A$xx:F$xx")->applyFromArray($borders);
            
		$xx++;
    }
		
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth('60');
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->setTitle('CUENTAS NICPS');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="CATALOGO CUENTAS NICSP.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xls');
$objWriter->save('php://output');
exit;

?>
