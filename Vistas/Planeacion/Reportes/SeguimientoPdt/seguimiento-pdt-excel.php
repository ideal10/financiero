<?php
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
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

    foreach ($arrPeriodos as $p) {
        $periodo = array_first(is_array($arrVigencias) ? array_filter($arrVigencias,fn($e) => $e['periodo'] == $p) : []);
        $arrVigenciasSeleccionadas[] = $periodo;
    }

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
        "Acumulativo","Unidad","Meta cuatrenio"
    ];

    //Seguimiento físico

    foreach ($headers as $h) {
        $sheet->setCellValue([$col + 1, $fila1], $h);
        $sheet->mergeCells([$col + 1, $fila1, $col + 1, $fila2]);
        $col++;
    }

    $inicioProgramacion = $col;
    
    foreach ($arrVigencias as $v) {
        $sheet->setCellValue([$col + 1, $fila2], $v['periodo']);
        $col++;
    }

    $sheet->setCellValue([$inicioProgramacion + 1, $fila1], "Programación");
    $sheet->mergeCells([$inicioProgramacion + 1, $fila1, $col, $fila1]);

    foreach ($arrVigenciasSeleccionadas as $vigencia) {

        $inicio = $col;

        // Título principal
        $totalSubCols = count(is_countable($vigencia['fisico']) ? $vigencia['fisico'] : (array) $vigencia['fisico']); // o financiero
        $sheet->setCellValue([$inicio + 1, $fila1], "Ejecución ".$vigencia['periodo']);
        $sheet->mergeCells([$inicio + 1, $fila1, $inicio + $totalSubCols, $fila1]);

        // Subcolumnas
        foreach ($vigencia['fisico'] as $sub) {
            $sheet->setCellValue([$col + 1, $fila2], $sub);
            $col++;
        }
    }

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


    $fila = 5;

    foreach ($arrData as $data) {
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
        $sheet->setCellValue([$col++ + 1, $fila], $data['meta']['codigo']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['meta']['nombre']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['meta']['tendencia']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['meta']['unidad']);
        $sheet->setCellValue([$col++ + 1, $fila], $data['meta']['cantidad']);

        // Programación
        foreach ($data['meta']['cuatrenio'] as $vigencia) {
            $sheet->setCellValue([$col++ + 1, $fila], $vigencia['cantidad']);
        }

        // Ejecución
        foreach ($data['meta']['cuatrenio_ejecucion'] as $vigencia) {
            $sheet->setCellValue([$col++ + 1, $fila], $vigencia['ejecucion']);
            $sheet->setCellValue([$col++ + 1, $fila], $vigencia['porcentaje'].'%');
            $sheet->setCellValue([$col++ + 1, $fila], $vigencia['msg']);
            if ($vigencia['porcentaje'] == 100) {
                $sheet->getStyle([$col - 1, $fila])-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet->getStyle([$col - 1, $fila])->applyFromArray($success);
            }else if ($vigencia['porcentaje'] < 100 && $vigencia['porcentaje'] > 0) {
                $sheet->getStyle([$col - 1, $fila])->applyFromArray($warning);
            }else if($vigencia['porcentaje'] > 100){
                $sheet->getStyle([$col - 1, $fila])-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet->getStyle([$col - 1, $fila])->applyFromArray($primary);
            }else{
                $sheet->getStyle([$col - 1, $fila])-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet->getStyle([$col - 1, $fila])->applyFromArray($danger);
            }
        }

        $sheet->getStyle([$col - 1, $fila])->getFont()->setBold(true);
        $sheet->getStyle("A$fila:".$ultimaColumna.$fila)->applyFromArray($borders);

        $fila++;
    }

    foreach (range('O', $ultimaColumna) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }


    //Seguimiento financiero
    $formato = "#,##0.00";
    $fila1 = 3;
    $fila2 = 4;
    $col = 0;

    foreach ($headers as $h) {
        $sheet2->setCellValue([$col + 1, $fila1], $h);
        $sheet2->mergeCells([$col + 1, $fila1, $col + 1, $fila2]);
        $col++;
    }

    $inicioProgramacion = $col;
    
    foreach ($arrVigencias as $v) {
        $sheet2->setCellValue([$col + 1, $fila2], $v['periodo']);
        $col++;
    }

    $sheet2->setCellValue([$inicioProgramacion + 1, $fila1], "Programación");
    $sheet2->mergeCells([$inicioProgramacion + 1, $fila1, $col, $fila1]);

    foreach ($arrVigenciasSeleccionadas as $vigencia) {

        $inicio = $col;

        // Título principal
        $totalSubCols = count(is_countable($vigencia['financiero']) ? $vigencia['financiero'] : (array) $vigencia['financiero']); // o financiero
        $sheet2->setCellValue([$inicio + 1, $fila1], "Ejecución ".$vigencia['periodo']);
        $sheet2->mergeCells([$inicio + 1, $fila1, $inicio + $totalSubCols, $fila1]);

        // Subcolumnas
        foreach ($vigencia['financiero'] as $sub) {
            $sheet2->setCellValue([$col + 1, $fila2], $sub);
            $col++;
        }
    }

    $ultimaColumna = $sheet2->getHighestColumn();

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

    $sheet2->setCellValue('A1', $strModulo)->setCellValue('A2', $strTitulo);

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

    foreach ($arrData as $data) {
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
        $sheet2->setCellValue([$col++ + 1, $fila], $data['meta']['codigo']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['meta']['nombre']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['meta']['tendencia']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['meta']['unidad']);
        $sheet2->setCellValue([$col++ + 1, $fila], $data['meta']['cantidad']);

        // Programación
        foreach ($data['meta']['cuatrenio'] as $vigencia) {
            $sheet2->setCellValue([$col++ + 1, $fila], $vigencia['cantidad']);
        }

        // Ejecución
        foreach ($data['meta']['cuatrenio_ejecucion'] as $vigencia) {
            $sheet2->setCellValue([$col++ + 1, $fila], $vigencia['estado_rubro']['compromisos']);
            $sheet2->setCellValue([$col++ + 1, $fila], $vigencia['estado_rubro']['obligaciones']);
            $sheet2->setCellValue([$col++ + 1, $fila], $vigencia['estado_rubro']['pagos']);
            $sheet2->setCellValue([$col++ + 1, $fila], $vigencia['estado_rubro']['porcentaje'].'%');
            $sheet2->setCellValue([$col++ + 1, $fila], $vigencia['estado_rubro']['msg']);

            $sheet2->getStyle([$col - 4, $fila])->getNumberFormat()->setFormatCode($formato);
            $sheet2->getStyle([$col - 3, $fila])->getNumberFormat()->setFormatCode($formato);
            $sheet2->getStyle([$col - 2, $fila])->getNumberFormat()->setFormatCode($formato);
            
            if ($vigencia['estado_rubro']['porcentaje'] == 100) {
                $sheet2->getStyle([$col - 1, $fila])-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet2->getStyle([$col - 1, $fila])->applyFromArray($success);
            }else if ($vigencia['estado_rubro']['porcentaje'] < 100 && $vigencia['estado_rubro']['porcentaje'] > 0) {
                $sheet2->getStyle([$col - 1, $fila])->applyFromArray($warning);
            }else if($vigencia['estado_rubro']['porcentaje'] > 100){
                $sheet2->getStyle([$col - 1, $fila])-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet2->getStyle([$col - 1, $fila])->applyFromArray($primary);
            }else{
                $sheet2->getStyle([$col - 1, $fila])-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet2->getStyle([$col - 1, $fila])->applyFromArray($danger);
            }
        }

        $sheet2->getStyle([$col - 1, $fila])->getFont()->setBold(true);
        $sheet2->getStyle("A$fila:".$ultimaColumna.$fila)->applyFromArray($borders);

        $fila++;
    }

    $ultimaColumnaIndex = Coordinate::columnIndexFromString($ultimaColumna);
    for ($i = Coordinate::columnIndexFromString('O') - 1; $i < $ultimaColumnaIndex; $i++) {
        $colLetter = Coordinate::stringFromColumnIndex($i + 1);
        $sheet2->getColumnDimension($colLetter)->setAutoSize(true);
    }

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
