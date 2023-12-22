<?php
	session_start();
	header("Cache-control: no-cache, no-store, must-revalidate");
	require __DIR__ . '/vendor/autoload.php';
    ini_set('max_execution_time',36000);
    $nombreTitulo = iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['nombreReporte']);
	$objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("$nombreTitulo")
		->setSubject("Contabilidad")
		->setDescription("Contabilidad")
		->setKeywords("Contabilidad")
        ->setCategory("Conciliacion");
        
    //PARTE VARIABLES PERSONALIZADAS PHP
    $abecedario=array("A","B","C","D","E","F","G","H","I","J","K","L","M","N","O","P","Q","R","S","T","U","V","W","X","Y","Z");
    $letra = intval($_POST['cantColum1'])-1;
    // FIN VARIABLES PERSONALIZADAS
	//----Cuerpo de Documento----
	
	$objPHPExcel->getActiveSheet()->mergeCells("A1:.'$abecedario[$letra]'.1");
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', "$nombreTitulo");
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
		-> getStyle ("A2:$abecedario[$letra]2")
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
    $objPHPExcel->getActiveSheet()->getStyle("A2:$abecedario[$letra]2")->applyFromArray($borders);
    
    for($x=0; $x<=$letra;$x++)
    {
        $nombre = "titulo_".$x;
        $objPHPExcel->setActiveSheetIndex(0)->setCellValue("$abecedario[$x]2", $_POST[$nombre][0]);
    }
    $i=3;
	for($ii=0;$_POST['registro_0'] != null && $ii<count($_POST['registro_0']);$ii++)
	{
        for($x=0; $x<=$letra;$x++)
        {
            $nombre_registro = "registro_".$x;
			$objPHPExcel->setActiveSheetIndex(0)->setCellValueExplicit("$abecedario[$x]$i",iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST[$nombre_registro][$ii]) , PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING);
            $objPHPExcel->getActiveSheet()->getStyle("A$i:$abecedario[$x]$i")->applyFromArray($borders);
        }
		$i++;
	}
    //----Propiedades de la hoja 1
    for($x=0; $x<=$letra;$x++)
    {
        $objPHPExcel->getActiveSheet()->getColumnDimension("$abecedario[$x]")->setAutoSize(true);
    }
	$objPHPExcel->getActiveSheet()->setTitle('IDEAL');
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="'.$_POST['nombreReporte'].'".xlsx"');
header('Cache-Control: max-age=0');
 
$objWriter=PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
$objWriter->save('php://output');
exit;

?>