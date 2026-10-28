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
        ->mergeCells('A1:H1')
        ->mergeCells('A2:H2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);

    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Código')
        ->setCellValue('B3', 'Concepto')
        ->setCellValue('C3', 'CC/NIT')
        ->setCellValue('D3', 'Nombre')
        ->setCellValue('E3', 'Fecha')
        ->setCellValue('F3', 'Medio de pago')
        ->setCellValue('G3', 'Total')
        ->setCellValue('H3', 'Esado');
    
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
        -> getStyle ("A3:H3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:H3")->getFont()->setBold(true);

    $row = 4;
    foreach ($infoReporte['info_reporte'] as $item) {
        $fechaTimestamp = strtotime($item['fecha']);
        $fechaExcel = PHPExcel_Shared_Date::PHPToExcel($fechaTimestamp);
        $valorNumerico = (float) str_replace(['$', ',', ' '], '', $item['valor']);
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $item['id_recaudo'])
        ->setCellValue("B$row", $item['concepto'])
        ->setCellValue("C$row", $item['tercero'])
        ->setCellValue("D$row", $item['nombre'])
        ->setCellValue("E$row", $item['fecha'])
        ->setCellValue("F$row", $item['medio_pago'])
        ->setCellValue("G$row", $item['total_format'])
        ->setCellValue("H$row", $item['estado']);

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

    /* $objPHPExcel->getActiveSheet()->getStyle('J4:J' . ($row - 1))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    $objPHPExcel->getActiveSheet()->getStyle('J4:J' . ($row - 1))->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getNumberFormat()->setFormatCode('"$"#,##0.00');
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
 */

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
