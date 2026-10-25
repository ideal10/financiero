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

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:C')->applyFromArray(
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
    ->mergeCells('A1:I1')
    ->mergeCells('A2:I2')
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
    -> getStyle ('A3:I3')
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
    ->mergeCells('A4:I4')
    ->mergeCells('B3:I3')
    ->setCellValue('B3', "Desde ".$strFechaInicial." hasta ".$strFechaFinal);

    $objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()
        ->getStyle("A3")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);
    
    $objPHPExcel->getActiveSheet()
    ->getStyle("A4:I4")
    ->getFill()
    ->setFillType(Fill :: FILL_SOLID)
    ->getStartColor()
    ->setRGB($colores['blue_light']['hex']);

    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);

    $objPHPExcel->getActiveSheet()->getStyle("A3:I3")->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle("A4:I4")->applyFromArray($borders);

    $formato = "#,##0.00";
    $row = 5;
    foreach ($arrData as $cab) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("B$row:I$row")
        ->setCellValue("A$row", "Rubro")
        ->setCellValue("B$row", $cab["codigo"]);

        $objPHPExcel->getActiveSheet()
        ->getStyle("A$row:I$row")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->getFont()->setBold(true);
        $row++;

        $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("B$row:I$row")
        ->setCellValue("A$row", "Descripcion")
        ->setCellValue("B$row", $cab["nombre"]);

        $objPHPExcel->getActiveSheet()
        ->getStyle("A$row:H$row")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->getFont()->setBold(true);
        $row++;

        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", "Tipo")
        ->setCellValue("B$row", "Banco")
        ->setCellValue("C$row", "Cuenta contable")
        ->setCellValue("D$row", "Tercero")
        ->setCellValue("E$row", "Orden")
        ->setCellValue("F$row", "Fecha orden")
        ->setCellValue("G$row", "Egreso")
        ->setCellValue("H$row", "Fecha egreso")
        ->setCellValue("I$row", "Valor");

        $objPHPExcel->getActiveSheet()
        ->getStyle("A$row:I$row")
        ->getFill()
        ->setFillType(Fill :: FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->getFont()->setBold(true);
        $row++;

        $detalle = $cab['detalle'];
        foreach ($detalle as $det) {
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", $det['tipo'])
            ->setCellValue("B$row", $det['banco_cuenta']."-".$det['banco_nombre'])
            ->setCellValue("C$row", $det['cuenta_contable']."-".$det['cuenta_contable_nombre'])
            ->setCellValue("D$row", $det['tercero_documento']."-".$det['tercero_nombre'])
            ->setCellValue("E$row", $det['id_orden'])
            ->setCellValue("F$row", $det['fecha_orden'])
            ->setCellValue("G$row", $det['id_egreso'])
            ->setCellValue("H$row", $det['fecha'])
            ->setCellValue("I$row", $det['valor']);

            $objPHPExcel->setActiveSheetIndex(0)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
            $row++;
        }

        //Total bruto
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:H$row")
            ->setCellValue("A$row", "Total")
            ->setCellValue("I$row", $cab['total']);

        $objPHPExcel->setActiveSheetIndex(0)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->getFont()->setBold(true);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    
?>