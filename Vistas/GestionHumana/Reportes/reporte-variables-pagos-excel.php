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
        ->mergeCells('A1:I1')
        ->mergeCells('A2:I2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Nombre')
        ->setCellValue('B3', 'SeccióN')
        ->setCellValue('C3', 'CC')
        ->setCellValue('D3', 'Cuenta')
        ->setCellValue('E3', 'Proyecto')
        ->setCellValue('F3', 'Programatico')
        ->setCellValue('G3', 'Fuente')
        ->setCellValue('H3', 'Meta')
        ->setCellValue('I3', 'Valor');

    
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
        -> getStyle ("A3:I3")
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


    $objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:I3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:I3")->getFont()->setBold(true);

    $row = 4;
    $sheet = $objPHPExcel->getActiveSheet();

    foreach ($infoReporte['info_reporte'] as $item) {

        $valorOtros = (float) str_replace(['$', ',', ' '], '', $item['total_valor']);
        $sheet
        ->setCellValue("A$row", "{$item['auxCodigo']} - {$item['nombretipopago']}")
        ->setCellValue("B$row", $item['seccionPresu'])
        ->setCellValue("C$row", $item['centroCosto'])
        ->setCellValue("D$row", $item['cuentaPresu']);
        $sheet->setCellValueExplicit("E$row",(string) $item['proyecto'],PHPExcel_Cell_DataType::TYPE_STRING);
        $sheet
        ->setCellValue("F$row", $item['programatico'])
        ->setCellValue("G$row", $item['fuente'])
        ->setCellValue("H$row", $item['meta'])
        ->setCellValue("I$row", $valorOtros);

        $sheet->getStyle("A$row:I$row")->applyFromArray($borders);
        $row++;
    }

    foreach(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    foreach(['I'] as $col) {
        $range = $col . '4:' . $col . ($row - 1);
        $sheet->getStyle($range)->getNumberFormat()->setFormatCode('"$"#,##0.00');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
        $sheet->getColumnDimension($col)->setWidth(20);
    }
    
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
