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
        ->mergeCells('A1:G1')
        ->mergeCells('A2:G2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Documento')
        ->setCellValue('B3', 'Funcionario')
        ->setCellValue('C3', 'Salud')
        ->setCellValue('D3', 'Pensión')
        ->setCellValue('E3', 'Fondo solidaridad')
        ->setCellValue('F3', 'Retención')
        ->setCellValue('G3', 'Otros');
    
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
        -> getStyle ("A3:G3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:G1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:G3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:G3")->getFont()->setBold(true);

    $row = 4;
    foreach ($infoReporte['info_reporte'] as $item) {

        $valorSalud = (float) str_replace(['$', ',', ' '], '', $item['descuento_salud']);
        $valorPension = (float) str_replace(['$', ',', ' '], '', $item['descuento_pension']);
        $valorFondo = (float) str_replace(['$', ',', ' '], '', $item['descuento_fondo']);
        $valorRetencion = (float) str_replace(['$', ',', ' '], '', $item['descuento_retencion']);
        $valorOtros = (float) str_replace(['$', ',', ' '], '', $item['otros_descuentos']);
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $item['cedulanit'])
        ->setCellValue("B$row", $item['nombretercero'])
        ->setCellValue("C$row", $valorSalud)
        ->setCellValue("D$row", $valorPension)
        ->setCellValue("E$row", $valorFondo)
        ->setCellValue("F$row", $valorRetencion)
        ->setCellValue("G$row", $valorOtros);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:G$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    foreach(['C', 'D', 'E', 'F', 'G'] as $col) {
        $range = $col . '4:' . $col . ($row - 1);
        $objPHPExcel->getActiveSheet()->getStyle($range)->getNumberFormat()->setFormatCode('"$"#,##0.00');
        $objPHPExcel->getActiveSheet()->getStyle($range)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
    }
    
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
