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
    $col = 0;

    // Columnas fijas
    $headers = [
        "Código sector","Sector","Código programa","Programa",
        "Código producto","Producto","Código indicador","Indicador",
        "BPIN","Proyecto","Código meta","Meta",
    ];

    $fuentes = $arrData['fuentes'];
    dep($fuentes);exit;

    //Seguimiento físico

    foreach ($headers as $h) {
        $sheet->setCellValueByColumnAndRow($col, $fila1, $h);
        $sheet->mergeCellsByColumnAndRow($col, $fila1, $col, $fila2);
        $col++;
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

    /* foreach ($arrData as $data) {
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
    } */

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
