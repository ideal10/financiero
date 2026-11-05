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
        ->mergeCells('A1:J1')
        ->mergeCells('A2:J2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Nombre')
        ->setCellValue('B3', 'Sector')
        ->setCellValue('C3', 'SeccióN')
        ->setCellValue('D3', 'CC')
        ->setCellValue('E3', 'Cuenta')
        ->setCellValue('F3', 'Proyecto')
        ->setCellValue('G3', 'Programatico')
        ->setCellValue('H3', 'Fuente')
        ->setCellValue('I3', 'Meta')
        ->setCellValue('J3', 'Valor');

    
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
        -> getStyle ("A3:J3")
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


    $objPHPExcel->getActiveSheet()->getStyle('A1:J1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:J2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:J3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:J3")->getFont()->setBold(true);

    $row = 4;
    $sheet = $objPHPExcel->getActiveSheet();

    foreach ($infoReporte['info_reporte'] as $item) {

        $valorOtros = (float) str_replace(['$', ',', ' '], '', $item['total_valor']);
        $sheet
        ->setCellValue("A$row", "{$item['auxCodigo']} - {$item['nombretipopago']}")
        ->setCellValue("B$row", $item['nombreSector'])
        ->setCellValue("C$row", $item['seccionPresu'])
        ->setCellValue("D$row", $item['centroCosto'])
        ->setCellValue("E$row", $item['cuentaPresu']);
        $sheet->setCellValueExplicit("F$row",(string) $item['proyecto'],PHPExcel_Cell_DataType::TYPE_STRING);
        $sheet
        ->setCellValue("G$row", $item['programatico'])
        ->setCellValue("H$row", $item['fuente'])
        ->setCellValue("I$row", $item['meta'])
        ->setCellValue("J$row", $valorOtros);

        $sheet->getStyle("A$row:J$row")->applyFromArray($borders);
        $row++;
    }

    foreach(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'] as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    foreach(['J'] as $col) {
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
