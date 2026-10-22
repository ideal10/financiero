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
    $objPHPExcel->getActiveSheet()->getStyle('A:U')->applyFromArray(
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
        ->mergeCells('A1:V1')
        ->mergeCells('A2:V2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Nº')
        ->setCellValue('B3', 'Tipo de Documento')
        ->setCellValue('C3', 'Documento')
        ->setCellValue('D3', 'Nombre')
        ->setCellValue('E3', 'Actividad')
        ->setCellValue('F3', 'Dirección')
        ->setCellValue('G3', 'Telefono')
        ->setCellValue('H3', 'Liquidación')
        ->setCellValue('I3', 'Recibo de Caja')
        ->setCellValue('J3', 'Periodo Pagado')
        ->setCellValue('K3', 'Fecha Pago')
        ->setCellValue('L3', 'Valor Total')
        ->setCellValue('M3', 'Industria y Comercio')
        ->setCellValue('N3', 'Avisos y Tableros')
        ->setCellValue('O3', 'Bomberil')
        ->setCellValue('P3', 'Retenciones')
        ->setCellValue('Q3', 'Sanciones')
        ->setCellValue('R3', 'Intereses')
        ->setCellValue('S3', 'Descuentos')
        ->setCellValue('T3', 'Anticipo Vigencia Anterior')
        ->setCellValue('U3', 'Anticipo Vigencia Actual')
        ->setCellValue('V3', 'Pago Voluntario');
    
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($arrColores['primary']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ($arrColores['white']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A2")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ('000000');
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ('A1:A2')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A3:V3")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($arrColores['blue_light']['hex']);
    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );

    $objPHPExcel->getActiveSheet()->getStyle('A1:V1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:V2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:V3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:V3")->getFont()->setBold(true);

    $row = 4;
    foreach ($infoReporte['info_reporte'] as $item) {
        $fechaTimestamp = strtotime($item['fecha']);
        $fechaExcel = PHPExcel_Shared_Date::PHPToExcel($fechaTimestamp);
        $valor_total = (float) str_replace(['$', ',', ' '], '', $item['valor']);
        $valor_industria = (float) str_replace(['$', ',', ' '], '', $item['industria']);
        $valor_avisos = (float) str_replace(['$', ',', ' '], '', $item['avisos']);
        $valor_bomberil = (float) str_replace(['$', ',', ' '], '', $item['bomberil']);
        $valor_retenciones = (float) str_replace(['$', ',', ' '], '', $item['retenciones']);
        $valor_sanciones = (float) str_replace(['$', ',', ' '], '', $item['sanciones']);
        $valor_intereses = (float) str_replace(['$', ',', ' '], '', $item['intereses']);
        $valor_descuentos = (float) str_replace(['$', ',', ' '], '', $item['descuentos']);
        $valor_anticio_anterior = (float) str_replace(['$', ',', ' '], '', $item['anticio_anterior']);
        $valor_anticio_actual = (float) str_replace(['$', ',', ' '], '', $item['anticio_actual']);
        $valor_pago_voluntario = (float) str_replace(['$', ',', ' '], '', $item['pago_voluntario']);
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $row - 3)
        ->setCellValue("B$row", $item['tipo_documento'])
        ->setCellValue("C$row", $item['tercero'])
        ->setCellValue("D$row", $item['nombretercero'])
        ->setCellValue("E$row", $item['actividad'])
        ->setCellValue("F$row", $item['direccion'])
        ->setCellValue("G$row", $item['telefono'])
        ->setCellValue("H$row", $item['liquidacion'])
        ->setCellValue("I$row", $item['reciboCaja'])
        ->setCellValue("J$row", $item['ageliquidado'])
        ->setCellValue("K$row", $fechaExcel)
        ->setCellValue("L$row", $valor_total)
        ->setCellValue("M$row", $valor_industria)
        ->setCellValue("N$row", $valor_avisos)
        ->setCellValue("O$row", $valor_bomberil)
        ->setCellValue("P$row", $valor_retenciones)
        ->setCellValue("Q$row", $valor_sanciones)
        ->setCellValue("R$row", $valor_intereses)
        ->setCellValue("S$row", $valor_descuentos)
        ->setCellValue("T$row", $valor_anticio_anterior)
        ->setCellValue("U$row", $valor_anticio_actual)
        ->setCellValue("V$row", $valor_pago_voluntario);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:V$row")->applyFromArray($borders);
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
    $objPHPExcel->getActiveSheet()->getColumnDimension('i')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    
    $rango = 'L4:V' . ($row - 1);

    $objPHPExcel->getActiveSheet()->getStyle($rango)->getNumberFormat()->setFormatCode('"$"#,##0.00');

    $objPHPExcel->getActiveSheet()->getStyle($rango)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

    foreach (range('L', 'V') as $col) {
        $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);
    }


    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
