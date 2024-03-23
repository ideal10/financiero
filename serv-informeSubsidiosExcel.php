<?php
	require_once 'PHPExcel/Classes/PHPExcel.php';
    include '/PHPExcel/Classes/PHPExcel/IOFactory.php';
	require "comun.inc";
	require "funciones.inc";
    ini_set('max_execution_time',99999999);
    header("Content-type: application/json");
	session_start();
	$linkbd=conectar_v7();

    $principal = [];
    $principal = json_decode($_GET['text'], true);

	$objPHPExcel = new PHPExcel();
	
	$objPHPExcel->getProperties()
		->setCreator("IDEAL10")
		->setLastModifiedBy("IDEAL10")
		->setTitle("LECTURA ACUEDUCTO Y ALCANTARILLADO")
		->setSubject("SP")
		->setDescription("SP")
		->setKeywords("SP")
		->setCategory("SERVICIOS PUBLICOS");
	$objPHPExcel->getActiveSheet()->mergeCells('A1:H1');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'REPORTE DE SUBSIDIOS');
	$objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
	$objFont->setName('Courier New');
	$objFont->setSize(15);
	$objFont->setBold(true);
	$objFont->setUnderline(PHPExcel_Style_Font::UNDERLINE_SINGLE);
	$objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_BLACK);
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
	
	// $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
	// $objPHPExcel->setActiveSheetIndex(0)
    //     ->setCellValue('A2', 'Estrato')
    //     ->setCellValue('B2', 'Cantidad de usuarios')
    //     ->setCellValue('C2', 'Consumo m3')
    //     ->setCellValue('D2', 'Cargo fijo')
    //     ->setCellValue('E2', 'Consumo')
    //     ->setCellValue('F2', 'Subsidiado')
    //     ->setCellValue('G2', 'Contribución')
    //     ->setCellValue('H2', 'Saldo');     
	$i=2;
    $j=3;
    $cont = count($principal);
    $cont2 = count($principal[0][1]);
    
    // var_dump($principal[0][1]);

    for ($x=0; $x < $cont; $x++) { 
        
        $objPHPExcel->getActiveSheet()->mergeCells("A$i:H$i");
        $objPHPExcel->setActiveSheetIndex(0)->setCellValue("A$i", 'SERVICIO: '.$principal[$x][0]);
        $objFont=$objPHPExcel->getActiveSheet()->getStyle("A$i")->getFont();
        $objFont->setName('Courier New');
        // $objFont->setBold(true);
        // $objFont->setUnderline(PHPExcel_Style_Font::UNDERLINE_SINGLE);
        // $objFont->getColor()->setARGB( PHPExcel_Style_Color::COLOR_BLACK);
        // $objAlign=$objPHPExcel->getActiveSheet()->getStyle("A$i")->getAlignment(); 
        // $objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        // $objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
        // $objPHPExcel-> getActiveSheet ()
        //     -> getStyle ("A$i")	
        //     -> getFill ()
        //     -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        //     -> getStartColor ()
        //     -> setRGB ('A6E5F3');
        for ($y=0; $y < $cont2; $y++) { 
            echo($principal[$x][1][$y][$y] . "\n");
            // $objPHPExcel->getActiveSheet()->getStyle("A$j:H$j")->applyFromArray($borders);
            // $objPHPExcel->setActiveSheetIndex(0)
            //     ->setCellValue("A$j", 'Estrato')
            //     ->setCellValue("B$j", 'Cantidad de usuarios')
            //     ->setCellValue("C$j", 'Consumo m3')
            //     ->setCellValue("D$j", 'Cargo fijo')
            //     ->setCellValue("E$j", 'Consumo')
            //     ->setCellValue("F$j", 'Subsidiado')
            //     ->setCellValue("G$j", 'Contribución')
            //     ->setCellValue("H$j", 'Saldo');     
            // $j++;
        }

        $i++;
    }

	// $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
	// $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
	// $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
	// $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    // $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    // $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    // $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    // $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);

	$objPHPExcel->getActiveSheet()->setTitle('SP');
	//header('Content-Type: application/vnd.ms-excel');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="lecturaACyALC.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
	$objWriter->save('php://output');
	exit;
?>