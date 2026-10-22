<?php
    $arrDetalle = $data['data'];
    $filtros = $data['filtros'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $strNombreArchivo = $data['nombre_archivo'];

    $strCuenta = $filtros['cuenta'];
    $strNombreCuenta = "";
    $strFuente = $filtros['fuente'];
    $strNombreFuente = "";
    $strFechaIniObj = !empty($filtros['fecha_inicial']) ? date_create($filtros['fecha_inicial']) : false;
    $strFechaFinObj = !empty($filtros['fecha_final']) ? date_create($filtros['fecha_final']) : false;
    $strFechaInicial = $strFechaIniObj !== false ? date_format($strFechaIniObj,"d/m/Y") : "";
    $strFechaFinal = $strFechaFinObj !== false ? date_format($strFechaFinObj,"d/m/Y") : "";
    $intVigencia = $filtros['vigencia_gasto'];
    $strSeccion = $filtros['dependencia'];
    $strPago = $filtros['medio_pago'];
    $strBpim = $filtros['proyecto']['codigo'];
    $strProgramatico = $filtros['proyecto']['indicador'];
    $strNombreBpim = "";
    $strNombreProgramatico = "";
    $strCellProgramatico ="";

    $colores = getColores();

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:G')->applyFromArray(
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
    ->mergeCells('A1:G1')
    ->mergeCells('A2:G2')
    ->mergeCells('B3:G3')
    ->mergeCells('B4:G4')
    ->mergeCells('B5:G5')
    ->mergeCells('B6:G6')
    ->mergeCells('B7:G7')
    ->mergeCells('B8:G8')
    ->mergeCells('B9:G9')
    ->mergeCells('B10:G10')
    ->setCellValue('A1', $strModulo)
    ->setCellValue('A2', $strTitulo)
    ->setCellValue('A3', 'Fecha')
    ->setCellValue('A4', 'Cuenta')
    ->setCellValue('A5', 'Bpin')
    ->setCellValue('A6', "Indicador")
    ->setCellValue('A7', 'Fuente')
    ->setCellValue('A8', 'Medio de pago')
    ->setCellValue('A9', 'Vigencia de gasto')
    ->setCellValue('A10', 'Dependencia')
    ->setCellValue('B3', "Desde ".$strFechaInicial." Hasta ".$strFechaFinal)
    ->setCellValue('B4', $strCuenta."-".$strNombreCuenta)
    ->setCellValueExplicit('B5', $strBpim."-".$strNombreBpim,PHPExcel_Cell_DataType :: TYPE_STRING)
    ->setCellValueExplicit('B6', $strProgramatico."-".$strNombreProgramatico,PHPExcel_Cell_DataType :: TYPE_STRING)
    ->setCellValue('B7', $strFuente."-".$strNombreFuente)
    ->setCellValue('B8', $strPago)
    ->setCellValue('B9', $intVigencia)
    ->setCellValue('B10', $strSeccion);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A3")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A4")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A5")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A6")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A7")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A8")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A9")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A10")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A1")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ($colores['primary']['hex']);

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
    -> getStyle ('A4:j4')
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
    ->setCellValue('A11', 'Tipo comprobante')
    ->setCellValue('B11', "Consecutivo")
    ->setCellValue('C11', "Tercero")
    ->setCellValue('D11', "Objeto")
    ->setCellValue('E11', "Fecha")
    ->setCellValue('F11', "Estado")
    ->setCellValue('G11', "Valor");
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A11:G11")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($colores['blue_light']['hex']);

    $objPHPExcel->getActiveSheet()->getStyle("A11:G11")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle('A1:G1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:G3')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A4:G4')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A5:G5')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A6:G6')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A7:G7')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A8:G8')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A9:G9')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A10:G10')->applyFromArray($borders);


    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A7")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A8")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A9")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A10")->getFont()->setBold(true);

    $objPHPExcel->getActiveSheet()->getStyle("A1")->getFont()->getColor()->setRGB($colores['white']['hex']);

    $row = 12;
    $formato = "#,##0.00";
    foreach ($arrDetalle as $det) {
        $strFecha = !empty($det['fecha']) ? date_create($det['fecha']) : false;
        $strFechaFormat = $strFecha !== false ? date_format($strFecha,"d/m/Y") : ($det['fecha'] ?? "");
        if($det['tipo'] == "T"){
            $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A$row:G$row")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ($colores['blue_light']['hex']);
        }
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit ("A$row", $det['comprobante'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("B$row", $det['tipo'] == "T" ? "" : $det['consecutivo'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$row", $det['tipo'] == "T" ? "" : $det['tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("D$row", $det['tipo'] == "T" ? "" : $det['objeto'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$row", $det['tipo'] == "T" ? "" : $strFechaFormat, PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("F$row", $det['tipo'] == "T" ? "" : $det['estado'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$row", $det['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getActiveSheet()->getStyle("G$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:G$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
    die();
?>