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
    $objPHPExcel->getActiveSheet()->mergeCells('A1:D1');
    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A1', 'Archivos Maestros - Retenciones Pagos');

    $objFont=$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont();
    $objFont->setName('Courier New'); 
    $objFont->setSize(15); 
    $objFont->setBold(true); 
    $objFont->setUnderline(PhpOffice\PhpSpreadsheet\Style\Font::UNDERLINE_SINGLE);
    $objFont->getColor()->setARGB(PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK);

    $objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
    $objAlign->setHorizontal(PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER); 
    $objAlign->setVertical(PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER); 

    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A2', 'Codigo')
                ->setCellValue('B2', 'Nombre')
                ->setCellValue('C2', 'Tipo')
                ->setCellValue('D2', 'Estado');

    $sqlr="select * from tesoretenciones order by tesoretenciones.codigo ";
    $resp = mysqli_query($linkbd,$sqlr);
    $i=3;
    while ($row =mysqli_fetch_row($resp)){
        if($row[3]=="S"){
            $Tipo="SIMPLE";
        }else if($row[3]=="C"){
            $Tipo="COMPUESTO";
        }

        if($row[4]=="S"){
            $estado="ACTIVO";
        }else if($row[4]=="N"){
            $estado="INACTIVO";
        }
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(0,$i,$row[1]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(1,$i,utf8_encode($row[2]));
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(2,$i,$Tipo);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(3,$i,$estado);
        
        $i+=1;
                    
    }
                

    //----Propiedades de la hoja
    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->setTitle('Retenciones-Pagos');
    $objPHPExcel->setActiveSheetIndex(0);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Teso-ArchM-Retenciones-Pagos.xlsx"');
    header('Cache-Control: max-age=0');
    
    $objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    exit;

?>