<?php  
        require __DIR__ . '/vendor/autoload.php';
        require "comun.inc";
        require "funciones.inc";
        session_start();
        $linkbd=conectar_v7();  
        $objPHPExcel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        //----Propiedades----
        $objPHPExcel->getProperties()
                ->setCreator("SPID")
                ->setLastModifiedBy("SPID")
                ->setTitle("Exportar Excel con PHP")
                ->setSubject("Documento de prueba")
                ->setDescription("Documento generado con PHPExcel")
                ->setKeywords("usuarios phpexcel")
                ->setCategory("reportes");

        //----Cuerpo de Documento----
        $objPHPExcel->getActiveSheet()->mergeCells('A1:D1');
        $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A1', 'Archivos Maestros - Descuento Incentivo');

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
                ->setCellValue('A2', 'Codigo')
                ->setCellValue('B2', 'Nombre')
                ->setCellValue('C2', 'Ingreso')
                ->setCellValue('D2', 'Vigencia');

        $i=3;
        $estado="";
        $sqlr="select *from tesodescuentoincentivo,tesoingresos where tesodescuentoincentivo.ingreso=tesoingresos.codigo and tesoingresos.tipo='C' order by tesodescuentoincentivo.codigo";
        $resp = mysqli_query($linkbd,$sqlr);
        while ($row =mysqli_fetch_row($resp)) 
        {
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(0,$i,$row[14]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(1,$i,utf8_encode($row[15]));
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(2,$i,$row[17]);
        $objPHPExcel->getActiveSheet()->setCellValueByColumnAndRow(3,$i,$row[6]);
        $i+=1;
        }

        //----Propiedades de la hoja
        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
        $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);  
        $objPHPExcel->getActiveSheet()->setTitle('Descuento Incentivo');
        $objPHPExcel->setActiveSheetIndex(0);

        //----Guardar documento----
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="Teso-Arch-M-Descuento-Incentivo.xlsx"');
        header('Cache-Control: max-age=0');
        
        $objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
        $objWriter->save('php://output');
        exit;

?>