<?php
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = $data['data'];
    $arrDetalle = $arrData['detalle'];
    $strFecha = $arrData['fecha_formato'];
    $intConsecutivo = $arrData['consecutivo'];
    $strDescripcion = $arrData['descripcion'];
    $strTipo ="";
    $valor = 0;
    $colores = getColores();
    $formato = "#,##0.00";
    
    if($arrData['traslado'] > 0){
        $strTipo = "Traslado";
        $valor = $arrData['traslado'];
    }else if($arrData['adicion'] > 0){
        $strTipo = "Adición";
        $valor = $arrData['adicion'];
    }else{
        $strTipo = "Reducción";
        $valor = $arrData['reduccion'];
    }

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:D')->applyFromArray(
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
    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells('A1:D1')
        ->mergeCells('A2:D2')
        ->mergeCells('B3:D3')
        ->mergeCells('B4:D4')
        ->mergeCells('B5:D5')
        ->mergeCells('B6:D6')
        ->mergeCells('B7:D7')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo)
        ->setCellValue('A3', "Fecha")
        ->setCellValue('A4', "consecutivo")
        ->setCellValue('A5', "Modificación")
        ->setCellValue('A6', "Descripción")
        ->setCellValue('A7', "Valor")
        ->setCellValue('B3', $strFecha)
        ->setCellValue('B4', $intConsecutivo)
        ->setCellValue('B5', $strTipo)
        ->setCellValue('B6', $strDescripcion)
        ->setCellValue('B7', $valor);

    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A8', 'Rubro')
        ->setCellValue('B8', 'Descripción')
        ->setCellValue('C8', $arrData['traslado'] > 0 ? "Crédito" : "Ingreso")
        ->setCellValue('D8', $arrData['traslado'] > 0 ? "Contracrédito" : "Gasto");

    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($colores['gray_light']['hex']);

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
        -> getStyle ("A8:D8")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($colores['blue_light']['hex']);

    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );

    $objPHPExcel->getActiveSheet()->getStyle('A1:D1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:D2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:D3')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A4:D4')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A5:D5')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A6:D6')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A7:D7')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A8:D8')->applyFromArray($borders);

    $objPHPExcel-> getActiveSheet ()->getStyle ("A3")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $objPHPExcel-> getActiveSheet ()->getStyle ("A4")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $objPHPExcel-> getActiveSheet ()->getStyle ("A5")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $objPHPExcel-> getActiveSheet ()->getStyle ("A6")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $objPHPExcel-> getActiveSheet ()->getStyle ("A7")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $objPHPExcel-> getActiveSheet ()->getStyle ("A8")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    
    $objPHPExcel->getActiveSheet()->getStyle("B7")->getNumberFormat()->setFormatCode($formato);
    
    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(100);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);

    $totalGasto = 0;
    $totalIngreso = 0;
    $totalFuenteGasto = 0;
    $totalFuenteIngreso = 0;
    $fuentes = [];
    
    $row =9;
    foreach ($arrDetalle as $det) {
        $ingreso = $det['ingreso']['valor'];
        $gasto = $det['gasto']['valor'];

        $index = array_search($det['fuente']['codigo'], array_column($fuentes, 'codigo'));
        if ($index !== false) {
            $fuente = $fuentes[$index];
            $ingresoFuente = $ingreso +$fuente['ingreso'];
            $gastoFuente   = $gasto + $fuente['gasto'];

            $fuente['ingreso'] = $ingresoFuente;
            $fuente['gasto']  = $gastoFuente;
            $fuentes[$index] = $fuente;
        } else {
            $diferencia = floatval($e->ingreso->valor) - floatval($e->gasto->valor);
            $fuentes[] = [
                'codigo'     => $det['fuente']['codigo'],
                'nombre'     => $det['fuente']['nombre'],
                'ingreso'    => $ingreso,
                'gasto'      => $gasto,
            ];
        }

        $totalGasto+=$ingreso;
        $totalIngreso+=$gasto;

        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $det['rubro'])
        ->setCellValue ("B$row", $det['nombre_rubro'])
        ->setCellValue ("C$row", $ingreso)
        ->setCellValue ("D$row", $gasto);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:D$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("C$row:D$row")->getNumberFormat()->setFormatCode($formato);
        $row++;
    }

    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("A$row:B$row")
        ->setCellValue ("A$row", "Totales")
        ->setCellValue ("C$row", $totalIngreso)
        ->setCellValue ("D$row", $totalGasto);
    $objPHPExcel-> getActiveSheet ()->getStyle ("A$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $objPHPExcel->getActiveSheet()->getStyle("C$row:D$row")->getNumberFormat()->setFormatCode($formato);
    $objPHPExcel->getActiveSheet()->getStyle("A$row:D$row")->applyFromArray($borders);
    $row++;

    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("A$row:D$row")
        ->setCellValue ("A$row", "Control de fuentes");
    $objPHPExcel-> getActiveSheet ()->getStyle ("A$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $row++;

    foreach ($fuentes as $fuente) {
        $nombre = $fuente['codigo']."-".$fuente['nombre'];
        $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("A$row:B$row")
        ->setCellValue ("A$row", $nombre)
        ->setCellValue ("C$row", $fuente['gasto'])
        ->setCellValue ("D$row", $fuente['ingreso']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:D$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("C$row:D$row")->getNumberFormat()->setFormatCode($formato);

        $totalFuenteGasto+=$fuente['gasto'];
        $totalFuenteIngreso+=$fuente['ingreso'];

        $row++;
    }

    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells("A$row:B$row")
        ->setCellValue ("A$row", "Totales")
        ->setCellValue ("C$row", $totalFuenteIngreso)
        ->setCellValue ("D$row", $totalFuenteGasto);
    $objPHPExcel-> getActiveSheet ()->getStyle ("A$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
    $objPHPExcel->getActiveSheet()->getStyle("C$row:D$row")->getNumberFormat()->setFormatCode($formato);
    $objPHPExcel->getActiveSheet()->getStyle("A$row:D$row")->applyFromArray($borders);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
