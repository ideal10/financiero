<?php 
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;


    $colores = getColores();
    $arrData = $data['data'];
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrFechaInicial = explode("-",$data['fecha_inicial']);
    $arrFechaFinal = explode("-",$data['fecha_final']);
    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
    $strTercero = strClean($data['tercero']);
    $strEgreso = strClean($data['egreso']);

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:T')->applyFromArray(
        [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]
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
    ->mergeCells('A1:K1')
    ->mergeCells('A2:K2')
    ->setCellValue('A1', $strModulo)
    ->setCellValue('A2', $strTitulo);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A1")
    -> getFill ()
    -> setFillType (Fill :: FILL_SOLID)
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
    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ('A3:K3')
    -> getAlignment ()
    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A2")
    -> getFill ()
    -> setFillType (Fill :: FILL_SOLID);

    $borders = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
            ]
        ],
    ];
    $objPHPExcel->setActiveSheetIndex(0)
    ->setCellValue('A3', "Fecha")
    ->setCellValue('A4', "No Egreso")
    ->setCellValue('A5', "Tercero")
    ->mergeCells('B3:K3')
    ->mergeCells('B4:K4')
    ->mergeCells('B5:K5')
    ->setCellValue('B3', "Desde ".$strFechaInicial." hasta ".$strFechaFinal)
    ->setCellValue('B4', $strEgreso)
    ->setCellValue('B5', $strTercero);

    $objPHPExcel->getActiveSheet()->getStyle('A1:K1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:K2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:K3')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A4:K4')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A5:K5')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()
        ->getStyle("A3")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

    $objPHPExcel->getActiveSheet()
        ->getStyle("A4")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

    $objPHPExcel->getActiveSheet()
        ->getStyle("A5")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);

    $objPHPExcel->getActiveSheet()->getStyle("A3:K3")->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle("A4:K4")->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle("A5:K5")->applyFromArray($borders);

    $formato = "#,##0.00";
    $row = 6;
    foreach ($arrData as $cab) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", 'Egreso')
        ->setCellValue("B$row", "Fecha Egreso")
        ->setCellValue("C$row", "Obligación")
        ->setCellValue("D$row", "Fecha obligación")
        ->setCellValue("E$row", "Cuenta")
        ->setCellValue("F$row", "Tercero")
        ->setCellValue("G$row", "Objeto")
        ->setCellValue("H$row", "Compromiso")
        ->setCellValue("I$row", "Fecha del Rp")
        ->setCellValue("J$row", "Contrato")
        ->setCellValue("K$row", "Valor del Rp");

        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->getFont()->setBold(true);

        $objPHPExcel->getActiveSheet()
        ->getStyle("A$row:K$row")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);
        $row++;

        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $cab['id_egreso'])
        ->setCellValue("B$row", $cab['fecha'])
        ->setCellValue("C$row", $cab['id_orden'])
        ->setCellValue("D$row", $cab['fecha_obligacion'])
        ->setCellValue("E$row", $cab['cuenta_contable']."-".$cab['nombre_cuenta_contable'])
        ->setCellValue("F$row", $cab['tercero']."-".$cab['nombre_tercero'])
        ->setCellValue("G$row", $cab['concepto'])
        ->setCellValue("H$row", $cab['rp'])
        ->setCellValue("I$row", $cab['fecha_rp'])
        ->setCellValue("J$row", $cab['contrato_rp'])
        ->setCellValue("K$row", $cab['valor_rp']);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
        $objPHPExcel->setActiveSheetIndex(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
        $row++;

        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:K$row")
            ->setCellValue("A$row", "Detalle");
        $objPHPExcel->getActiveSheet()
        ->getStyle("A$row:K$row")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_water']['hex']);
        
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->getFont()->setBold(true);
        $row++;

        $detalle = $cab['detalle'];
        foreach ($detalle as $det) {
            $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:E$row")
            ->mergeCells("F$row:J$row")
            ->setCellValue("A$row", $det['codigo'])
            ->setCellValue("F$row", $det['nombre'])
            ->setCellValue("K$row", $det['valor']);

            $objPHPExcel->setActiveSheetIndex(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
            $row++;
        }

        //Total bruto
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:J$row")
            ->setCellValue("A$row", "Total bruto")
            ->setCellValue("K$row", $cab['valor_bruto']);

        $objPHPExcel->setActiveSheetIndex(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->getFont()->setBold(true);
        $row++;


        //Total retención
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:J$row")
            ->setCellValue("A$row", "Total retención")
            ->setCellValue("K$row", $cab['valor_retencion']);
            
        $objPHPExcel->setActiveSheetIndex(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->getFont()->setBold(true);
        $row++;

        //Total retención
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:J$row")
            ->setCellValue("A$row", "Total neto")
            ->setCellValue("K$row", $cab['valor_neto']);
            
        $objPHPExcel->setActiveSheetIndex(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->getFont()->setBold(true);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    
?>