<?php  
    require __DIR__ . '/vendor/autoload.php';
    require "comun.inc";
    require "funciones.inc";
    session_start();
    $linkbd=conectar_v7();  
    $objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

    //----Propiedades----
    $objPHPExcel->getProperties()
            ->setCreator("IDEAL10")
            ->setLastModifiedBy("IDEAL10")
            ->setTitle("Exportar Excel con PHP")
            ->setSubject("Documento de prueba")
            ->setDescription("Documento generado con PHPExcel")
            ->setKeywords("usuarios phpexcel")
            ->setCategory("reportes");

    //----Cuerpo de Documento----
    $objPHPExcel->getActiveSheet()->mergeCells('A1:K1');
    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A1', 'Estratificación');

    $objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
    $objFont->setName('Courier New'); 
    $objFont->setSize(15); 
    $objFont->setBold(true); 
    $objFont->setUnderline(PhpOffice\PhpSpreadsheet\Style\Font::UNDERLINE_SINGLE);
    $objFont->getColor()->setARGB( PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK);

    $objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
    $objAlign->setHorizontal(PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER); 
    $objAlign->setVertical(PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER); 

    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A2', 'Item')
                ->setCellValue('B2', 'Codigo Catastral')
                ->setCellValue('C2', 'Avaluo')
                ->setCellValue('D2', 'Documento')
                ->setCellValue('E2', 'Propietario')
                ->setCellValue('F2', 'Direccion')
                ->setCellValue('G2', 'Ha')
                ->setCellValue('H2', 'Mt2')
                ->setCellValue('I2', 'Area Cons')
                ->setCellValue('J2', 'Tipo')
                ->setCellValue('K2', 'Estratos o Rangos Avaluo');

    $con=4;
    while ($_POST['codcath'] != null && $con<count($_POST['codcath'])+4) 
    {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A".$con, $con-3)
        ->setCellValueExplicit("B".$con, $_POST['codcath'][$con-4], PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING)
        ->setCellValue("C".$con, $_POST['avaluoh'][$con-4])
        ->setCellValue("D".$con, $_POST['documeh'][$con-4])
        ->setCellValue("E".$con, $_POST['propieh'][$con-4])
        ->setCellValue("F".$con, $_POST['direcch'][$con-4])
        ->setCellValue("G".$con, $_POST['hah'][$con-4])
        ->setCellValue("H".$con, $_POST['mt2h'][$con-4])
        ->setCellValue("I".$con, $_POST['areconh'][$con-4])
        ->setCellValue("J".$con, $_POST['tipoh'][$con-4])
        ->setCellValue("K".$con, $_POST['estrath'][$con-4]);
        $objPHPExcel->getActiveSheet()->getStyle('E'.$con)->getAlignment()->applyFromArray(array('vertical' => PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,));
        $con=$con+1;
    }

    //----Propiedades de la hoja

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->setTitle('Teso-Estratificacion');
    $objPHPExcel->setActiveSheetIndex(0);



    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Teso-Estratificacion.xlsx"');
    header('Cache-Control: max-age=0');
    
    $objWriter=PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    exit;

?>