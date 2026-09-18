<?php
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $con = new Mysql();     
    $strFileName = $data['nombre_archivo'];
    $infoReporte = json_decode($data['data'], true);
    $strTitulo = "{$data['titulo_pagina']} Periodo: {$infoReporte['fecha_inicial']} al {$infoReporte['fecha_final']} ";
    
    $strModulo = "{$data['modulo']}";
    

    $arrColores = getColores();

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:E')->applyFromArray(
        array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
            )
        )
    );
    $objPHPExcel->getProperties()
        ->setCreator("IDEAL 10")
        ->setLastModifiedBy("IDEAL 10")
        ->setTitle("Exportar Excel con PHP")
        ->setSubject("Documento de prueba")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("usuarios phpexcel")
        ->setCategory("reportes");
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A1', 'Nº')
        ->setCellValue('B1', 'Tipo de Documento')
        ->setCellValue('C1', 'Documento')
        ->setCellValue('D1', 'Nombre')
        ->setCellValue('E1', 'Actividad')
        ->setCellValue('F1', 'Dirección')
        ->setCellValue('G1', 'Telefono')
        ->setCellValue('H1', 'Recibo de Caja')
        ->setCellValue('I1', 'Periodo Pagado')
        ->setCellValue('J1', 'Fecha Pago')
        ->setCellValue('K1', 'Valor')
        ->setCellValue('L1', 'Dirección')
        ->setCellValue('M1', 'Telefono')
        ->setCellValue('N1', 'Recibo de Caja')
        ->setCellValue('O1', 'Periodo Pagado')
        ->setCellValue('P1', 'Fecha Pago')
        ->setCellValue('Q1', 'Valor');
    
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:Q1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($arrColores['primary']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:Q1")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ($arrColores['white']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ('A1:A2')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );

    $objPHPExcel->getActiveSheet()->getStyle('A1:K1')->applyFromArray($borders);

    $row = 2;
    foreach ($infoReporte['info_reporte'] as $item) {
        $fechaTimestamp = strtotime($item['fecha']);
        $fechaExcel = PHPExcel_Shared_Date::PHPToExcel($fechaTimestamp);
        $valorNumerico = (float) str_replace(['$', ',', ' '], '', $item['valor']);
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $row - 3)
        ->setCellValue("B$row", $item['tipo_documento'])
        ->setCellValue("C$row", $item['tercero'])
        ->setCellValue("D$row", $item['nombretercero'])
        ->setCellValue("E$row", $item['actividad'])
        ->setCellValue("F$row", $item['direccion'])
        ->setCellValue("G$row", $item['telefono'])
        ->setCellValue("H$row", $item['reciboCaja'])
        ->setCellValue("I$row", $item['ageliquidado'])
        ->setCellValue("J$row", $fechaExcel)
        ->setCellValue("K$row", $valorNumerico);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(40);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(90);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getStyle('J4:J' . ($row - 1))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    $objPHPExcel->getActiveSheet()->getStyle('J4:J' . ($row - 1))->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getNumberFormat()->setFormatCode('"$"#,##0.00');
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);


    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
