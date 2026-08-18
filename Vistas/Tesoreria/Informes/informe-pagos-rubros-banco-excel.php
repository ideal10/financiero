<?php 

    $colores = getColores();
    $arrData = $data['data'];
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrFechaInicial = explode("-",$data['fecha_inicial']);
    $arrFechaFinal = explode("-",$data['fecha_final']);
    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:C')->applyFromArray(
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

    //----Cuerpo de Documento----
    $objPHPExcel->setActiveSheetIndex(0)
    ->mergeCells('A1:C1')
    ->mergeCells('A2:C2')
    ->setCellValue('A1', $strModulo)
    ->setCellValue('A2', $strTitulo);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A1")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A1:A2")
    -> getFont ()
    -> setBold ( true )
    -> setName ( 'Verdana' )
    -> setSize ( 10 )
    -> getColor ()
    -> setRGB ($colores['black']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ('A1:A2')
    -> getAlignment ()
    -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ('A3:C3')
    -> getAlignment ()
    -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) );
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A2")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID);

    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );
    $objPHPExcel->setActiveSheetIndex(0)
    ->setCellValue('A3', "Fecha")
    ->mergeCells('B3:C3')
    ->setCellValue('B3', "Desde ".$strFechaInicial." hasta ".$strFechaFinal);

    $objPHPExcel->getActiveSheet()->getStyle('A1:C1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:C2')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()
        ->getStyle("A3")
        ->getFill()
        ->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);
    
    $objPHPExcel->getActiveSheet()
    ->getStyle("A4:C4")
    ->getFill()
    ->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)
    ->getStartColor()
    ->setRGB($colores['blue_light']['hex']);

    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);

    $objPHPExcel->getActiveSheet()->getStyle("A3:C3")->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle("A4:C4")->applyFromArray($borders);

    $formato = "#,##0.00";
    $row = 5;
    foreach ($arrData as $cab) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("A$row:C$row")
        ->setCellValue("A$row", $cab["cuenta"]."-".$cab["nombre"]);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->getFont()->setBold(true);

        $objPHPExcel->getActiveSheet()
        ->getStyle("A$row:C$row")
        ->getFill()
        ->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);
        $row++;

        $detalle = $cab['detalle'];
        foreach ($detalle as $det) {
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", $det['rubro'])
            ->setCellValue("B$row", $det['nombre_rubro'])
            ->setCellValue("C$row", $det['valor']);

            $objPHPExcel->setActiveSheetIndex(0)->getStyle("C$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->applyFromArray($borders);
            $row++;
        }

        //Total bruto
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:B$row")
            ->setCellValue("A$row", "Total")
            ->setCellValue("C$row", $cab['total']);

        $objPHPExcel->setActiveSheetIndex(0)->getStyle("C$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:C$row")->getFont()->setBold(true);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
    
?>