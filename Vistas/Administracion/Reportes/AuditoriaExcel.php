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
        ->setTitle("Reporte Auditoria")
        ->setSubject("Reporte Auditoria")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("auditoria phpexcel")
        ->setCategory("reportes");
    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells('A1:I1')
        ->mergeCells('A2:I2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Modulo')
        ->setCellValue('B3', 'Opcion')
        ->setCellValue('C3', 'Funcion')
        ->setCellValue('D3', 'Usuario')
        ->setCellValue('E3', 'Rol')
        ->setCellValue('F3', 'Accion')
        ->setCellValue('G3', 'Consecutivo')
        ->setCellValue('H3', 'Fecha')
        ->setCellValue('I3', 'Ip');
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
        -> getStyle ("A3:I3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:I3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:I3")->getFont()->setBold(true);
    $row = 4;
    foreach ($arrData as $rowdata) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $rowdata['nombre'])
        ->setCellValue ("B$row", $rowdata['nom_opcion'])
        ->setCellValue ("C$row", $rowdata['nombre_funcion'])
        ->setCellValue ("D$row", $rowdata['nom_usu'])
        ->setCellValue ("E$row", $rowdata['nom_rol'])
        ->setCellValue ("F$row", $rowdata['accion'])
        ->setCellValue ("G$row", $rowdata['consecutivo'])
        ->setCellValue ("H$row", $rowdata['fecha'])
        ->setCellValue ("I$row", $rowdata['ip']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
    
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
