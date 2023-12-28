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
            ->setTitle("Exportar Excel con PHP")
            ->setSubject("Documento de prueba")
            ->setDescription("Documento generado con PHPExcel")
            ->setKeywords("usuarios phpexcel")
            ->setCategory("reportes");

    //----Cuerpo de Documento----
    $objPHPExcel->getActiveSheet()->mergeCells('A1:E1');
    $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A1', 'Traslados - Traslados bancos');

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
    -> getStyle ("A1")
    -> getFill ()
    -> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('C8C8C8');

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A2:E2")
    -> getFill ()
    -> setFillType (PhpOffice\PhpSpreadsheet\Style\Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('99CCFF');

    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );
    $objPHPExcel->getActiveSheet()->getStyle('A1:E1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:E2')->applyFromArray($borders);

    $objPHPExcel->setActiveSheetIndex(0)
    ->setCellValue('A2', 'No Traslad.')
    ->setCellValue('B2', 'Fecha')
    ->setCellValue('C2', 'Concepto traslado')
    ->setCellValue('D2', 'Valor')
    ->setCellValue('E2', 'Estado')
    ;

    $i = 3;

    for($x = 0; $_POST['nTrasladE'] != null && $x < count($_POST['nTrasladE']); $x++ )
    {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit ("A$i", $_POST['nTrasladE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("B$i", $_POST['fechaE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$i", $_POST['conceptoTrasladoE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("D$i", $_POST['valorE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$i", $_POST['estadoE'][$x], PhpOffice\PhpSpreadsheet\Cell\DataType :: TYPE_STRING)
        ;
        $i++;
    }

    //----Propiedades de la hoja
    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
    $objPHPExcel->getActiveSheet()->setTitle('Traslados bancos');
    $objPHPExcel->setActiveSheetIndex(0);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Teso-Traslados-Bancos.xlsx"');
    header('Cache-Control: max-age=0');
    
    $objWriter=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    exit;

?>