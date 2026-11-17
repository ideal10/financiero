<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = $data['data'];
    $arrVigencias = $data['vigencias'];
    $arrPeriodos = count(is_countable($arrData) ? $arrData : (array) $arrData) > 0 ? $arrData[0]['meta']['periodos'] : [];
    $arrVigenciasSeleccionadas = [];

    $colores = getColores();

    $success = [
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['success']['hex']]
        ]
    ];

    $warning = [
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['warning']['hex']]
        ]
    ];

    $danger = [
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['danger']['hex']]
        ]
    ];

    $primary = [
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => $colores['primary']['hex']]
        ]
    ];

    $borders = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
            ]
        ],
    ];

    $objPHPExcel = new Spreadsheet();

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
    $totalFuentes = count(is_countable($fuentes) ? $fuentes : (array) $fuentes);

    //Seguimiento físico

    foreach ($headers as $h) {
        $sheet->setCellValue([$col + 1, $fila1], $h);
        $sheet->mergeCells([$col + 1, $fila1, $col + 1, $fila2]);

        $sheet2->setCellValue([$col + 1, $fila1], $h);
        $sheet2->mergeCells([$col + 1, $fila1, $col + 1, $fila2]);

        $col++;
    }

    //Apropiación
    foreach ($fuentes as $fuente) {
        $sheet->setCellValue([$col + 1, $fila2], $fuente);
        $sheet2->setCellValue([$col + 1, $fila2], $fuente);
        $col++;
    }

    $colFuente = $col-$totalFuentes;
    $sheet->mergeCells([$colFuente + 1, $fila1, $col, $fila1]);
    $sheet->setCellValue([$colFuente + 1, $fila1], "Apropiación");

    $sheet2->mergeCells([$colFuente + 1, $fila1, $col, $fila1]);
    $sheet2->setCellValue([$colFuente + 1, $fila1], "Apropiación");

    $col++;

    $sheet->mergeCells([$col, $fila1, $col, $fila2]);
    $sheet->setCellValue([$col, $fila1], "Total");

    $sheet2->mergeCells([$col, $fila1, $col, $fila2]);
    $sheet2->setCellValue([$col, $fila1], "Total");


    //Compromisos
    foreach ($fuentes as $fuente) {
        $sheet->setCellValue([$col + 1, $fila2], $fuente);
        $sheet2->setCellValue([$col + 1, $fila2], $fuente);
        $col++;
    }
    
    $colFuente = $col-$totalFuentes;
    $sheet->mergeCells([$colFuente + 1, $fila1, $col, $fila1]);
    $sheet->setCellValue([$colFuente + 1, $fila1], "Compromisos");

    $sheet2->mergeCells([$colFuente + 1, $fila1, $col, $fila1]);
    $sheet2->setCellValue([$colFuente + 1, $fila1], "Compromisos");

    $col++;
    
    $sheet->mergeCells([$col, $fila1, $col, $fila2]);
    $sheet->setCellValue([$col, $fila1], "Total");

    $sheet2->mergeCells([$col, $fila1, $col, $fila2]);
    $sheet2->setCellValue([$col, $fila1], "Total");
    $col++;

    $sheet->setCellValue([$col, $fila1], "Avance");
    $sheet->mergeCells([$col, $fila1, $col, $fila2]);

    $sheet2->setCellValue([$col, $fila1], "Avance");
    $sheet2->mergeCells([$col, $fila1, $col, $fila2]);

    //Obligaciones
    foreach ($fuentes as $fuente) {
        $sheet->setCellValue([$col + 1, $fila2], $fuente);
        $sheet2->setCellValue([$col + 1, $fila2], $fuente);
        $col++;
    }

    $colFuente = $col-$totalFuentes;
    $sheet->mergeCells([$colFuente + 1, $fila1, $col, $fila1]);
    $sheet->setCellValue([$colFuente + 1, $fila1], "Obligaciones");

    $sheet2->mergeCells([$colFuente + 1, $fila1, $col, $fila1]);
    $sheet2->setCellValue([$colFuente + 1, $fila1], "Obligaciones");
    $col++;

    $sheet->mergeCells([$col, $fila1, $col, $fila2]);
    $sheet->setCellValue([$col, $fila1], "Total");

    $sheet2->mergeCells([$col, $fila1, $col, $fila2]);
    $sheet2->setCellValue([$col, $fila1], "Total");
    $col++;

    $sheet->setCellValue([$col, $fila1], "Avance");
    $sheet->mergeCells([$col, $fila1, $col, $fila2]);

    $sheet2->setCellValue([$col, $fila1], "Avance");
    $sheet2->mergeCells([$col, $fila1, $col, $fila2]);
    
    $ultimaColumna = $sheet->getHighestColumn();

    $sheet->setCellValue('A1', $strModulo)
    ->setCellValue('A2', $strTitulo)
    ->mergeCells('A1:'.$ultimaColumna.'1')
    ->mergeCells('A2:'.$ultimaColumna.'2');

    $sheet->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray(
        [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]
    );
    $sheet->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray(
        [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]
    );

    $sheet2->setCellValue('A1', $strModulo)
    ->setCellValue('A2', $strTitulo)
    ->mergeCells('A1:'.$ultimaColumna.'1')
    ->mergeCells('A2:'.$ultimaColumna.'2');

    $sheet2->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray(
        [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]
    );
    $sheet2->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray(
        [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]
    );

    $sheet->getStyle('A1:'.$ultimaColumna.'1')->getFill ()->setFillType(Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->getFill ()->setFillType(Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->getFill ()->setFillType(Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    
    $sheet->getStyle('A1:'.$ultimaColumna.'1')->getFont()->setBold(true);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->getFont()->setBold(true);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->getFont()->setBold(true);

    $sheet->getStyle('A1:'.$ultimaColumna.'1')->applyFromArray($borders);
    $sheet->getStyle('A2:'.$ultimaColumna.'2')->applyFromArray($borders);
    $sheet->getStyle('A3:'.$ultimaColumna.'3')->applyFromArray($borders);
    $sheet->getStyle('A4:'.$ultimaColumna.'4')->applyFromArray($borders);

    $sheet2->getStyle('A1:'.$ultimaColumna.'1')->getFill ()->setFillType(Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet2->getStyle('A3:'.$ultimaColumna.'3')->getFill ()->setFillType(Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $sheet2->getStyle('A4:'.$ultimaColumna.'4')->getFill ()->setFillType(Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    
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

        $sheet->setCellValue([$col++ + 1, $fila], $data['sector']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['nombre_sector']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['programa_format']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['nombre_programa']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['producto_format']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['nombre_producto']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['indicador_format']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['nombre_indicador']);
        $sheet->setCellValueExplicit(
            [$col++ + 1, $fila],
            $data['bpin'], 
            DataType::TYPE_STRING
        );
        $sheet->setCellValue([$col++ + 1, $fila], $data['objeto']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['meta']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['nombre_meta']);
    

        foreach ($data['fuentes'] as $fuente) {
            $sheet->setCellValue([$col++ + 1, $fila], $fuente['cantidad_certificada']);
        }
        $sheet->setCellValue([$col++ + 1, $fila], $data['total_cantidad_certificada']);

        foreach ($data['fuentes'] as $fuente) {
            $sheet->setCellValue([$col++ + 1, $fila], $fuente['cantidad_compromisos']);
        }
        $sheet->setCellValue([$col++ + 1, $fila], $data['total_cantidad_compromisos']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['total_avance_compromisos'].'%');

        foreach ($data['fuentes'] as $fuente) {
            $sheet->setCellValue([$col++ + 1, $fila], $fuente['cantidad_obligaciones']);
        }
        $sheet->setCellValue([$col++ + 1, $fila], $data['total_cantidad_obligaciones']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['total_avance_obligaciones'].'%');

        $sheet->getStyle([$col - 1, $fila])->getFont()->setBold(true);
        $sheet->getStyle("A$fila:".$ultimaColumna.$fila)->applyFromArray($borders);

        $fila++;
    }


    //Seguimiento financiero
    $formato = "#,##0.00";
    $fila = 5;
    foreach ($arrData['data'] as $data) {
        $col = 0;

        $sheet2->setCellValue([$col++ + 1, $fila], $data['sector']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['nombre_sector']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['programa_format']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['nombre_programa']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['producto_format']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['nombre_producto']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['indicador_format']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['nombre_indicador']);
        $sheet2->setCellValueExplicit(
            [$col++ + 1, $fila],
            $data['bpin'], 
            DataType::TYPE_STRING
        );
        $sheet2->setCellValue([$col++ + 1, $fila], $data['objeto']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['meta']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['nombre_meta']);

        foreach ($data['fuentes'] as $fuente) {
            $sheet2->setCellValue([$col + 1, $fila], $fuente['valor_certificado']);
            $sheet2->getStyle([$col + 1, $fila])->getNumberFormat()->setFormatCode($formato);
            $col++;
        }

        $sheet2->setCellValue([$col + 1, $fila], $data['total_valor_certificado']);
        $sheet2->getStyle([$col + 1, $fila])->getNumberFormat()->setFormatCode($formato);
        $col++;

        foreach ($data['fuentes'] as $fuente) {
            $sheet2->setCellValue([$col + 1, $fila], $fuente['valor_compromisos']);
            $sheet2->getStyle([$col + 1, $fila])->getNumberFormat()->setFormatCode($formato);
            $col++;
        }

        $sheet2->setCellValue([$col + 1, $fila], $data['total_valor_compromisos']);
        $sheet2->getStyle([$col + 1, $fila])->getNumberFormat()->setFormatCode($formato);
        $col++;
        $sheet2->setCellValue([$col + 1, $fila], $data['total_avance_compromisos'].'%');
        $col++;

        foreach ($data['fuentes'] as $fuente) {
            $sheet2->setCellValue([$col + 1, $fila], $fuente['valor_obligaciones']);
            $sheet2->getStyle([$col + 1, $fila])->getNumberFormat()->setFormatCode($formato);
            $col++;
        }

        $sheet2->setCellValue([$col + 1, $fila], $data['total_valor_obligaciones']);
        $sheet2->getStyle([$col + 1, $fila])->getNumberFormat()->setFormatCode($formato);
        $col++;
        $sheet2->setCellValue([$col + 1, $fila], $data['total_avance_obligaciones'].'%');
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
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
