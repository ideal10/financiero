<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = $data['data'];
    $arrVigencias = $data['vigencias'];
    $arrPeriodos = count(is_array($arrData ?? null) ? $arrData : []) > 0 ? $arrData[0]['meta']['periodos'] : [];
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
    
    $col = 0;

    // Columnas fijas
    $headers = [
        "Código sector","Sector","Código programa","Programa",
        "Código producto","Producto","Código indicador","Indicador",
        "BPIN","Proyecto","Código meta","Meta",
    ];

    $fuentes = $arrData['fuentes'];
    $totalFuentes = count(is_array($fuentes ?? null) ? $fuentes : []);

    //Seguimiento físico

    foreach ($headers as $h) {
        $sheet->setCellValueByColumnAndRow($col, $fila1, $h);
        $sheet->mergeCellsByColumnAndRow($col, $fila1, $col, $fila2);

        $sheet2->setCellValueByColumnAndRow($col, $fila1, $h);
        $sheet2->mergeCellsByColumnAndRow($col, $fila1, $col, $fila2);

        $col++;
    }

    //Apropiación
    foreach ($fuentes as $fuente) {
        $sheet->setCellValueByColumnAndRow($col, $fila2, $fuente);
        $sheet2->setCellValueByColumnAndRow($col, $fila2, $fuente);
        $col++;
    }

    $colFuente = $col-$totalFuentes;
    $sheet->mergeCellsByColumnAndRow($colFuente, $fila1, $col-1, $fila1);
    $sheet->setCellValueByColumnAndRow($colFuente, $fila1, "Apropiación");

    $sheet2->mergeCellsByColumnAndRow($colFuente, $fila1, $col-1, $fila1);
    $sheet2->setCellValueByColumnAndRow($colFuente, $fila1, "Apropiación");

    $col++;

    $sheet->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);
    $sheet->setCellValueByColumnAndRow($col-1, $fila1, "Total");

    $sheet2->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);
    $sheet2->setCellValueByColumnAndRow($col-1, $fila1, "Total");


    //Compromisos
    foreach ($fuentes as $fuente) {
        $sheet->setCellValueByColumnAndRow($col, $fila2, $fuente);
        $sheet2->setCellValueByColumnAndRow($col, $fila2, $fuente);
        $col++;
    }
    
    $colFuente = $col-$totalFuentes;
    $sheet->mergeCellsByColumnAndRow($colFuente, $fila1, $col-1, $fila1);
    $sheet->setCellValueByColumnAndRow($colFuente, $fila1, "Compromisos");

    $sheet2->mergeCellsByColumnAndRow($colFuente, $fila1, $col-1, $fila1);
    $sheet2->setCellValueByColumnAndRow($colFuente, $fila1, "Compromisos");

    $col++;
    
    $sheet->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);
    $sheet->setCellValueByColumnAndRow($col-1, $fila1, "Total");

    $sheet2->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);
    $sheet2->setCellValueByColumnAndRow($col-1, $fila1, "Total");
    $col++;

    $sheet->setCellValueByColumnAndRow($col-1, $fila1, "Avance");
    $sheet->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);

    $sheet2->setCellValueByColumnAndRow($col-1, $fila1, "Avance");
    $sheet2->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);

    //Obligaciones
    foreach ($fuentes as $fuente) {
        $sheet->setCellValueByColumnAndRow($col, $fila2, $fuente);
        $sheet2->setCellValueByColumnAndRow($col, $fila2, $fuente);
        $col++;
    }

    $colFuente = $col-$totalFuentes;
    $sheet->mergeCellsByColumnAndRow($colFuente, $fila1, $col-1, $fila1);
    $sheet->setCellValueByColumnAndRow($colFuente, $fila1, "Obligaciones");

    $sheet2->mergeCellsByColumnAndRow($colFuente, $fila1, $col-1, $fila1);
    $sheet2->setCellValueByColumnAndRow($colFuente, $fila1, "Obligaciones");
    $col++;

    $sheet->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);
    $sheet->setCellValueByColumnAndRow($col-1, $fila1, "Total");

    $sheet2->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);
    $sheet2->setCellValueByColumnAndRow($col-1, $fila1, "Total");
    $col++;

    $sheet->setCellValueByColumnAndRow($col-1, $fila1, "Avance");
    $sheet->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);

    $sheet2->setCellValueByColumnAndRow($col-1, $fila1, "Avance");
    $sheet2->mergeCellsByColumnAndRow($col-1, $fila1, $col-1, $fila2);
    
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

    $sheet2->setCellValue('A1', $strModulo)
    ->setCellValue('A2', $strTitulo)
    ->mergeCells('A1:'.$ultimaColumna.'1')
    ->mergeCells('A2:'.$ultimaColumna.'2');

    $sheet2->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray(
        array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
            )
        )
    );
    $sheet2->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray(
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
    
    $sheet->getStyle('A1:'.$ultimaColumna.'1')->getFont()->setBold(true);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->getFont()->setBold(true);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->getFont()->setBold(true);

    $sheet->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray($borders);
    $sheet->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray($borders);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->applyFromArray($borders);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->applyFromArray($borders);

    $sheet2->getStyle('A1:'.$ultimaColumna.'1')->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet2->getStyle('A3:'.$ultimaColumna.'3')->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet2->getStyle('A4:'.$ultimaColumna.'4')->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    
    $sheet2->getStyle('A1:'.$ultimaColumna.'1')->getFont()->setBold(true);
    $sheet2->getStyle('A3:'.$ultimaColumna.'3')->getFont()->setBold(true);
    $sheet2->getStyle('A4:'.$ultimaColumna.'4')->getFont()->setBold(true);

    $sheet2->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray($borders);
    $sheet2->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray($borders);
    $sheet2->getStyle('A3:'.$ultimaColumna.'3')->applyFromArray($borders);
    $sheet2->getStyle('A4:'.$ultimaColumna.'4')->applyFromArray($borders);


    $fila = 5;

    foreach ($arrData['data'] as $data) {
        $col = 0;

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

        $fila++;
    }


    //Seguimiento financiero
    $formato = "#,##0.00";
    $fila = 5;
    foreach ($arrData['data'] as $data) {
        $col = 0;

        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['sector']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['nombre_sector']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['programa_format']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['nombre_programa']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['producto_format']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['nombre_producto']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['indicador_format']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['nombre_indicador']);
        $sheet2->setCellValueExplicitByColumnAndRow(
            $col++, 
            $fila, 
            $data['bpin'], 
            PHPExcel_Cell_DataType::TYPE_STRING
        );
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['objeto']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['meta']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['nombre_meta']);

        foreach ($data['fuentes'] as $fuente) {
            $sheet2->setCellValueByColumnAndRow($col, $fila, $fuente['valor_certificado']);
            $sheet2->getStyleByColumnAndRow($col, $fila)->getNumberFormat()->setFormatCode($formato);
            $col++;
        }

        $sheet2->setCellValueByColumnAndRow($col, $fila, $data['total_valor_certificado']);
        $sheet2->getStyleByColumnAndRow($col, $fila)->getNumberFormat()->setFormatCode($formato);
        $col++;

        foreach ($data['fuentes'] as $fuente) {
            $sheet2->setCellValueByColumnAndRow($col, $fila, $fuente['valor_compromisos']);
            $sheet2->getStyleByColumnAndRow($col, $fila)->getNumberFormat()->setFormatCode($formato);
            $col++;
        }

        $sheet2->setCellValueByColumnAndRow($col, $fila, $data['total_valor_compromisos']);
        $sheet2->getStyleByColumnAndRow($col, $fila)->getNumberFormat()->setFormatCode($formato);
        $col++;
        $sheet2->setCellValueByColumnAndRow($col, $fila, $data['total_avance_compromisos'].'%');
        $col++;

        foreach ($data['fuentes'] as $fuente) {
            $sheet2->setCellValueByColumnAndRow($col, $fila, $fuente['valor_obligaciones']);
            $sheet2->getStyleByColumnAndRow($col, $fila)->getNumberFormat()->setFormatCode($formato);
            $col++;
        }

        $sheet2->setCellValueByColumnAndRow($col, $fila, $data['total_valor_obligaciones']);
        $sheet2->getStyleByColumnAndRow($col, $fila)->getNumberFormat()->setFormatCode($formato);
        $col++;
        $sheet2->setCellValueByColumnAndRow($col, $fila, $data['total_avance_obligaciones'].'%');
        $col++;

        $sheet2->getStyle("A$fila:".$ultimaColumna.$fila)->applyFromArray($borders);

        $fila++;
    }

    foreach (range('M', $ultimaColumna) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
        $sheet2->getColumnDimension($col)->setAutoSize(true);
    }


    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
