<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = $data['data'];
    $arrVigencias = $data['vigencias'];
    $arrPeriodos = count($arrData) > 0 ? $arrData[0]['meta']['periodos'] : [];
    $arrVigenciasSeleccionadas = [];

    $colores = getColores();

    $success = [
        'fill' => [
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['success']['hex']]
        ]
    ];

    $warning = [
        'fill' => [
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['warning']['hex']]
        ]
    ];

    $danger = [
        'fill' => [
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['danger']['hex']]
        ]
    ];

    $primary = [
        'fill' => [
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['primary']['hex']]
        ]
    ];

    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );

    $objPHPExcel = new PHPExcel();

    // Hoja 1
    $sheet = $objPHPExcel->getSheet(0);
    $sheet->setTitle('Seguimiento físico');

    // Hoja 2
    $objPHPExcel->createSheet();
    $sheet2 = $objPHPExcel->getSheet(1);
    $sheet2->setTitle('Seguimiento financiero');

    $fila1 = 3;
    $fila2 = 4;
    $fila3=5;
    
    $col = 0;

    // Columnas fijas
    $headers = [
        "Código sector","Sector","Código programa","Programa",
        "Código producto","Producto","Código indicador","Indicador",
        "BPIN","Proyecto","Código meta","Meta",
    ];

    $fuentes = $arrData['fuentes'];
    $totalFuentes = count($fuentes);

    //Seguimiento físico

    foreach ($headers as $h) {
        $sheet->setCellValueByColumnAndRow($col, $fila1, $h);
        $sheet->mergeCellsByColumnAndRow($col, $fila1, $col, $fila3);
        $col++;
    }

    //Apropiación
    foreach ($fuentes as $fuente) {
        $sheet->setCellValueByColumnAndRow($col, $fila3, $fuente);
        $col++;
    }

    $colFuente = $col-$totalFuentes;
    $sheet->mergeCellsByColumnAndRow($colFuente, $fila2, $col, $fila2);
    $sheet->setCellValueByColumnAndRow($colFuente, $fila2, "Apropiación");
    $col++;

    $sheet->mergeCellsByColumnAndRow($col, $fila2, $col, $fila3);
    $sheet->setCellValueByColumnAndRow($col, $fila2, "Total");
    $col++;


    //Compromisos
    foreach ($fuentes as $fuente) {
        $sheet->setCellValueByColumnAndRow($col, $fila3, $fuente);
        $col++;
    }

    $colFuente = $col-$totalFuentes;
    $sheet->mergeCellsByColumnAndRow($colFuente, $fila2, $col, $fila2);
    $sheet->setCellValueByColumnAndRow($colFuente, $fila2, "Compromisos");
    $col++;

    $sheet->setCellValueByColumnAndRow($col, $fila2, "Total");
    $sheet->mergeCellsByColumnAndRow($col, $fila2, $col, $fila3);
    $col++;

    $sheet->setCellValueByColumnAndRow($col, $fila2, "Avance");
    $sheet->mergeCellsByColumnAndRow($col, $fila2, $col, $fila3);
    $col++;

    //Obligaciones
    foreach ($fuentes as $fuente) {
        $sheet->setCellValueByColumnAndRow($col, $fila3, $fuente);
        $col++;
    }

    $colFuente = $col-$totalFuentes;
    $sheet->mergeCellsByColumnAndRow($colFuente, $fila2, $col, $fila2);
    $sheet->setCellValueByColumnAndRow($colFuente, $fila2, "Obligaciones");
    $col++;

    $sheet->setCellValueByColumnAndRow($col, $fila2, "Total");
    $sheet->mergeCellsByColumnAndRow($col, $fila2, $col, $fila3);
    $col++;

    $sheet->setCellValueByColumnAndRow($col, $fila2, "Avance");
    $sheet->mergeCellsByColumnAndRow($col, $fila2, $col, $fila3);
    $col++;

    $ultimaColumna = $sheet->getHighestColumn();

    $sheet->setCellValue('A1', $strModulo)
    ->setCellValue('A2', $strTitulo)
    ->mergeCells('A1:'.$ultimaColumna.'1')
    ->mergeCells('A2:'.$ultimaColumna.'2');

    $sheet->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray(
        array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
            )
        )
    );
    $sheet->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray(
        array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
            )
        )
    );

    $sheet->getStyle('A1:'.$ultimaColumna.'1')->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet->getStyle('A5:'.$ultimaColumna.'5')->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    
    $sheet->getStyle('A1:'.$ultimaColumna.'1')->getFont()->setBold(true);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->getFont()->setBold(true);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->getFont()->setBold(true);
    $sheet->getStyle('A5:'.$ultimaColumna.'5')->getFont()->setBold(true);

    $sheet->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray($borders);
    $sheet->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray($borders);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->applyFromArray($borders);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->applyFromArray($borders);
    $sheet->getStyle('A5:'.$ultimaColumna.'5')->applyFromArray($borders);


    $fila = 6;

    foreach ($arrData['data'] as $data) {
        /* $col = 0;

        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['sector']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['nombre_sector']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['programa_format']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['nombre_programa']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['producto_format']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['nombre_producto']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['indicador_format']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['nombre_indicador']);
        $sheet->setCellValueExplicitByColumnAndRow(
            $col++, 
            $fila, 
            $data['bpin'], 
            PHPExcel_Cell_DataType::TYPE_STRING
        );
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['objeto']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['meta']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['nombre_meta']);

        foreach ($data['fuentes'] as $fuente) {
            $sheet->setCellValueByColumnAndRow($col++, $fila, $fuente['cantidad_certificada']);
        }
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['total_cantidad_certificada']);

        foreach ($data['fuentes'] as $fuente) {
            $sheet->setCellValueByColumnAndRow($col++, $fila, $fuente['cantidad_compromisos']);
        }
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['total_cantidad_compromisos']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['total_avance_compromisos'].'%');

        foreach ($data['fuentes'] as $fuente) {
            $sheet->setCellValueByColumnAndRow($col++, $fila, $fuente['cantidad_obligaciones']);
        }
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['total_cantidad_obligaciones']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['total_avance_obligaciones'].'%');

        $sheet->getStyleByColumnAndRow($col-2, $fila)->getFont()->setBold(true);
        $sheet->getStyle("A$fila:".$ultimaColumna.$fila)->applyFromArray($borders);

        $fila++; */
    }

    foreach (range('L', $ultimaColumna) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
