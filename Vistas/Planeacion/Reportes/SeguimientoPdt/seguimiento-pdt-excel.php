<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = $data['data'];
    $arrVigencias = $data['vigencias'];
    $arrPeriodos = count(is_array($arrData ?? null) ? $arrData : []) > 0 ? $arrData[0]['meta']['periodos'] : [];
    $arrVigenciasSeleccionadas = [];

    foreach ($arrPeriodos as $p) {
        $periodo = array_values(array_filter(is_array($arrVigencias ?? null) ? $arrVigencias : [],function($e) use($p){
            return $e['periodo'] == $p;
        }))[0];
        $arrVigenciasSeleccionadas[] = $periodo;
    }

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
        "Acumulativo","Unidad","Meta cuatrenio"
    ];

    //Seguimiento físico

    foreach ($headers as $h) {
        $sheet->setCellValueByColumnAndRow($col, $fila1, $h);
        $sheet->mergeCellsByColumnAndRow($col, $fila1, $col, $fila2);
        $col++;
    }

    $inicioProgramacion = $col;
    
    foreach ($arrVigencias as $v) {
        $sheet->setCellValueByColumnAndRow($col, $fila2, $v['periodo']);
        $col++;
    }

    $sheet->setCellValueByColumnAndRow($inicioProgramacion, $fila1, "Programación");
    $sheet->mergeCellsByColumnAndRow($inicioProgramacion, $fila1, $col-1, $fila1);

    foreach ($arrVigenciasSeleccionadas as $vigencia) {

        $inicio = $col;

        // Título principal
        $totalSubCols = count(is_array($vigencia['fisico'] ?? null) ? $vigencia['fisico'] : []); // o financiero
        $sheet->setCellValueByColumnAndRow($inicio, $fila1, "Ejecución ".$vigencia['periodo']);
        $sheet->mergeCellsByColumnAndRow($inicio, $fila1, $inicio + $totalSubCols - 1, $fila1);

        // Subcolumnas
        foreach ($vigencia['fisico'] as $sub) {
            $sheet->setCellValueByColumnAndRow($col, $fila2, $sub);
            $col++;
        }
    }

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
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['meta']['codigo']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['meta']['nombre']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['meta']['tendencia']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['meta']['unidad']);
        $sheet->setCellValueByColumnAndRow($col++, $fila, $data['meta']['cantidad']);

        // Programación
        foreach ($data['meta']['cuatrenio'] as $vigencia) {
            $sheet->setCellValueByColumnAndRow($col++, $fila, $vigencia['cantidad']);
        }

        // Ejecución
        foreach ($data['meta']['cuatrenio_ejecucion'] as $vigencia) {
            $sheet->setCellValueByColumnAndRow($col++, $fila, $vigencia['ejecucion']);
            $sheet->setCellValueByColumnAndRow($col++, $fila, $vigencia['porcentaje'].'%');
            $sheet->setCellValueByColumnAndRow($col++, $fila, $vigencia['msg']);
            if ($vigencia['porcentaje'] == 100) {
                $sheet-> getStyleByColumnAndRow ($col-2, $fila)-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($success);
            }else if ($vigencia['porcentaje'] < 100 && $vigencia['porcentaje'] > 0) {
                $sheet->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($warning);
            }else if($vigencia['porcentaje'] > 100){
                $sheet-> getStyleByColumnAndRow ($col-2, $fila)-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($primary);
            }else{
                $sheet-> getStyleByColumnAndRow ($col-2, $fila)-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($danger);
            }
        }

        $sheet->getStyleByColumnAndRow($col-2, $fila)->getFont()->setBold(true);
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
        $sheet2->setCellValueByColumnAndRow($col, $fila1, $h);
        $sheet2->mergeCellsByColumnAndRow($col, $fila1, $col, $fila2);
        $col++;
    }

    $inicioProgramacion = $col;
    
    foreach ($arrVigencias as $v) {
        $sheet2->setCellValueByColumnAndRow($col, $fila2, $v['periodo']);
        $col++;
    }

    $sheet2->setCellValueByColumnAndRow($inicioProgramacion, $fila1, "Programación");
    $sheet2->mergeCellsByColumnAndRow($inicioProgramacion, $fila1, $col-1, $fila1);

    foreach ($arrVigenciasSeleccionadas as $vigencia) {

        $inicio = $col;

        // Título principal
        $totalSubCols = count(is_array($vigencia['financiero'] ?? null) ? $vigencia['financiero'] : []); // o financiero
        $sheet2->setCellValueByColumnAndRow($inicio, $fila1, "Ejecución ".$vigencia['periodo']);
        $sheet2->mergeCellsByColumnAndRow($inicio, $fila1, $inicio + $totalSubCols - 1, $fila1);

        // Subcolumnas
        foreach ($vigencia['financiero'] as $sub) {
            $sheet2->setCellValueByColumnAndRow($col, $fila2, $sub);
            $col++;
        }
    }

    $ultimaColumna = $sheet2->getHighestColumn();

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

    $sheet2->setCellValue('A1', $strModulo)->setCellValue('A2', $strTitulo);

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

    foreach ($arrData as $data) {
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
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['meta']['codigo']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['meta']['nombre']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['meta']['tendencia']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['meta']['unidad']);
        $sheet2->setCellValueByColumnAndRow($col++, $fila, $data['meta']['cantidad']);

        // Programación
        foreach ($data['meta']['cuatrenio'] as $vigencia) {
            $sheet2->setCellValueByColumnAndRow($col++, $fila, $vigencia['cantidad']);
        }

        // Ejecución
        foreach ($data['meta']['cuatrenio_ejecucion'] as $vigencia) {
            $sheet2->setCellValueByColumnAndRow($col++, $fila, $vigencia['estado_rubro']['compromisos']);
            $sheet2->setCellValueByColumnAndRow($col++, $fila, $vigencia['estado_rubro']['obligaciones']);
            $sheet2->setCellValueByColumnAndRow($col++, $fila, $vigencia['estado_rubro']['pagos']);
            $sheet2->setCellValueByColumnAndRow($col++, $fila, $vigencia['estado_rubro']['porcentaje'].'%');
            $sheet2->setCellValueByColumnAndRow($col++, $fila, $vigencia['estado_rubro']['msg']);

            $sheet2->getStyleByColumnAndRow($col-5, $fila)->getNumberFormat()->setFormatCode($formato);
            $sheet2->getStyleByColumnAndRow($col-4, $fila)->getNumberFormat()->setFormatCode($formato);
            $sheet2->getStyleByColumnAndRow($col-3, $fila)->getNumberFormat()->setFormatCode($formato);
            
            if ($vigencia['estado_rubro']['porcentaje'] == 100) {
                $sheet2-> getStyleByColumnAndRow ($col-2, $fila)-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet2->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($success);
            }else if ($vigencia['estado_rubro']['porcentaje'] < 100 && $vigencia['estado_rubro']['porcentaje'] > 0) {
                $sheet2->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($warning);
            }else if($vigencia['estado_rubro']['porcentaje'] > 100){
                $sheet2-> getStyleByColumnAndRow ($col-2, $fila)-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet2->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($primary);
            }else{
                $sheet2-> getStyleByColumnAndRow ($col-2, $fila)-> getFont ()-> getColor ()-> setRGB ($colores['white']['hex']);
                $sheet2->getStyleByColumnAndRow($col-2, $fila)->applyFromArray($danger);
            }
        }

        $sheet2->getStyleByColumnAndRow($col-2, $fila)->getFont()->setBold(true);
        $sheet2->getStyle("A$fila:".$ultimaColumna.$fila)->applyFromArray($borders);

        $fila++;
    }

    $ultimaColumnaIndex = PHPExcel_Cell::columnIndexFromString($ultimaColumna);
    for ($i = PHPExcel_Cell::columnIndexFromString('O') - 1; $i < $ultimaColumnaIndex; $i++) {
        $colLetter = PHPExcel_Cell::stringFromColumnIndex($i);
        $sheet2->getColumnDimension($colLetter)->setAutoSize(true);
    }

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
