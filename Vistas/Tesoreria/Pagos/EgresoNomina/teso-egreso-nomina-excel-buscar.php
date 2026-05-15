<?php

    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = json_decode($_POST['data'],true);
    $objPHPExcel = new PHPExcel();
 
    $objPHPExcel->getActiveSheet()->getStyle('A:H')->applyFromArray(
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
        ->setCellValue('A3', 'Código')
        ->setCellValue('B3', 'Nómina aprobada')
        ->setCellValue('C3', 'CC/NIT')
        ->setCellValue('D3', 'Nombre')
        ->setCellValue('E3', 'Banco')
        ->setCellValue('F3', 'Cuenta')
        ->setCellValue('G3', 'Concepto')
        ->setCellValue('H3', 'Fecha')
        ->setCellValue('I3', 'Total')
        ->setCellValue('J3', 'Estado');
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('C8C8C8');
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:A2")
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
        -> setRGB ('99ddff');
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
    foreach ($arrData as $data) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $data['id_egreso'])
        ->setCellValue ("B$row", $data['id_orden'])
        ->setCellValue ("C$row", $data['tercero'])
        ->setCellValue ("D$row", $data['nombre'])
        ->setCellValue ("E$row", $data['banco'])
        ->setCellValue ("F$row", $data['cuentabanco'])
        ->setCellValue ("G$row", $data['concepto'])
        ->setCellValue ("H$row", $data['fecha'])
        ->setCellValue ("I$row", $data['valorpago'])
        ->setCellValue ("J$row", $data['estado']['nombre']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:J$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
