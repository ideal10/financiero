<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $strSituacion = $_POST['situacion'] != "" ? $_POST['situacion'] : "Todo";
    $strFechaInicial = implode("/",array_reverse(explode("-",$_POST['fecha_inicial'])));
    $strFechaFinal = implode("/",array_reverse(explode("-",$_POST['fecha_final'])));
    $arrData = json_decode($_POST['data'],true);
    $arrSecciones = array_column(json_decode($_POST['secciones'],true),"seleccionado");
    $arrDependencias = array_column(json_decode($_POST['dependencias'],true),"seleccionado");
    $arrVigencias = array_column(json_decode($_POST['vigencia'],true),"seleccionado");
    $arrTipos = array_column(json_decode($_POST['tipo_cuentas'],true),"seleccionado");
    $arrClasificadores = array_column(json_decode($_POST['clasificadores'],true),"seleccionado");
    
    $strSecciones = !empty($arrSecciones) ? implode(", ",$arrSecciones) : "Todo";
    $strDependencias = !empty($arrDependencias) ? implode(", ",$arrDependencias) : "Todo";
    $strVigencias = !empty($arrVigencias) ? implode(", ",$arrVigencias) : "Todo";
    $strTipos = !empty($arrTipos) ? implode(", ",$arrTipos) : "Todo";
    $strClasificadores = !empty($arrClasificadores) ? implode(", ",$arrClasificadores) : "Ninguno";
    $colores = getColores();

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getProperties()
    ->setCreator("IDEAL 10")
    ->setLastModifiedBy("IDEAL 10")
    ->setTitle("Exportar Excel con PHP")
    ->setSubject("Documento de prueba")
    ->setDescription("Documento generado con PHPExcel")
    ->setKeywords("usuarios phpexcel")
    ->setCategory("reportes");

        $objPHPExcel->getActiveSheet()->getStyle('A:AN')->applyFromArray(
            array(
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                )
            )
        );
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells('A1:AN1')
            ->mergeCells('A2:AN2')
            ->mergeCells('A11:AN11')
            ->mergeCells('B3:AN3')
            ->mergeCells('B4:AN4')
            ->mergeCells('B5:AN5')
            ->mergeCells('B6:AN6')
            ->mergeCells('B7:AN7')
            ->mergeCells('B8:AN8')
            ->mergeCells('B9:AN9')
            ->setCellValue('A1', $strModulo)
            ->setCellValue('A2', $strTitulo)
            ->setCellValue('A3', "Fecha")
            ->setCellValue('A4', "Situacion")
            ->setCellValue('A5', "Secciones")
            ->setCellValue('A6', "Dependencias")
            ->setCellValue('A7', "Vigencias del gasto")
            ->setCellValue('A8', "Tipos")
            ->setCellValue('A9', "Clasificadores")
            ->setCellValue('A10', 'Rubro')
            ->setCellValue('B10', 'Descripción')
            ->setCellValue('C10', 'Fuente')
            ->setCellValue('D10', 'Situación')
            ->setCellValue('E10', 'Inicial')
            ->setCellValue('F10', 'Adición anterior')
            ->setCellValue('G10', 'Adición actual')
            ->setCellValue('H10', 'Reducción anterior')
            ->setCellValue('I10', 'Reducción actual')
            ->setCellValue('J10', 'Crédito anterior')
            ->setCellValue('K10', 'Crédito actual')
            ->setCellValue('L10', 'Contracrédito anterior')
            ->setCellValue('M10', 'Contracrédito actual')
            ->setCellValue('N10', 'Definitivo')
            ->setCellValue('O10', 'Disponibilidad anterior')
            ->setCellValue('P10', 'Disponibilidad liberada anterior')
            ->setCellValue('Q10', 'Disponibilidad actual')
            ->setCellValue('R10', 'Disponibilidad liberada actual')
            ->setCellValue('S10', 'Disponibilidad total')
            ->setCellValue('T10', 'Disponibilidad liberada total')
            ->setCellValue('U10', 'Disponibilidad definitiva')
            ->setCellValue('V10', '% disponibilidad')
            ->setCellValue('W10', 'Saldo por disponer')
            ->setCellValue('X10', 'Compromisos anterior')
            ->setCellValue('Y10', 'Compromisos liberados anterior')
            ->setCellValue('Z10', 'Compromisos actual')
            ->setCellValue('AA10', 'Compromisos liberados actual')
            ->setCellValue('AB10', 'Compromisos total')
            ->setCellValue('AC10', 'Compromisos liberados total')
            ->setCellValue('AD10', 'Compromisos definitiva')
            ->setCellValue('AE10', '%  compromisos')
            ->setCellValue('AF10', 'Saldo por comprometer')
            ->setCellValue('AG10', 'Obligaciones anteriores')
            ->setCellValue('AH10', 'Obligaciones actuales')
            ->setCellValue('AI10', 'Obligaciones totales')
            ->setCellValue('AJ10', 'Compromisos por ejecutar')
            ->setCellValue('AK10', 'Pagos anteriores')
            ->setCellValue('AL10', 'Pagos actuales')
            ->setCellValue('AM10', 'Pagos totales')
            ->setCellValue('AN10', 'Cuentas por pagar')
            ->setCellValue('A11', "Total general")
            ->setCellValue('B3', "Desde $strFechaInicial hasta $strFechaFinal")
            ->setCellValue('B4', $strSituacion)
            ->setCellValue('B5', $strSecciones)
            ->setCellValue('B6', $strDependencias)
            ->setCellValue('B7', $strVigencias)
            ->setCellValue('B8', $strTipos)
            ->setCellValue('B9', $strClasificadores);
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
        $borders = array(
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                'color' => array('argb' => 'FF000000'),
                )
            ),
        );

        $objPHPExcel-> getActiveSheet ()->getStyle ("A1")->getFont()->getColor()->setRGB($colores['white']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A3")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A4")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A5")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A6")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A7")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A8")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A9")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A10")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A10:AN10")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A11:AN11")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle('A1:AN1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:AN2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:AN3')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A4:AN4')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A5:AN5')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A6:AN6')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A7:AN7')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A8:AN8')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A9:AN9')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A10:AN10')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A11:AN11')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A12:AN12')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A7")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A8")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A9")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A10:AN10")->getFont()->setBold(true);
        $row = 12;
        $formato = "#,##0.00";
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", '')
        ->setCellValue("E$row", $arrData['gastos']['inicial'])
        ->setCellValue("F$row", $arrData['gastos']['adicion_anterior'])
        ->setCellValue("G$row", $arrData['gastos']['adicion'])
        ->setCellValue("H$row", $arrData['gastos']['reduccion_anterior'])
        ->setCellValue("I$row", $arrData['gastos']['reduccion'])
        ->setCellValue("J$row", $arrData['gastos']['credito_anterior'])
        ->setCellValue("K$row", $arrData['gastos']['credito'])
        ->setCellValue("L$row", $arrData['gastos']['contracredito_anterior'])
        ->setCellValue("M$row", $arrData['gastos']['contracredito'])
        ->setCellValue("N$row", $arrData['gastos']['definitivo'])
        ->setCellValue("O$row", $arrData['gastos']['disponibilidad_anterior'])
        ->setCellValue("P$row", $arrData['gastos']['disponibilidad_liberados_anterior'])
        ->setCellValue("Q$row", $arrData['gastos']['disponibilidad'])
        ->setCellValue("R$row", $arrData['gastos']['disponibilidad_liberados'])
        ->setCellValue("S$row", $arrData['gastos']['total_disponibilidad'])
        ->setCellValue("T$row", $arrData['gastos']['total_disponibilidad_liberado'])
        ->setCellValue("U$row", $arrData['gastos']['total_disponibilidad_definitivo'])
        ->setCellValue("V$row", $arrData['gastos']['porcentaje_apropiado'])
        ->setCellValue("W$row", $arrData['gastos']['saldo_por_apropiar'])
        ->setCellValue("X$row", $arrData['gastos']['compromisos_anterior'])
        ->setCellValue("Y$row", $arrData['gastos']['compromisos_liberados_anterior'])
        ->setCellValue("Z$row", $arrData['gastos']['compromisos'])
        ->setCellValue("AA$row", $arrData['gastos']['compromisos_liberados'])
        ->setCellValue("AB$row", $arrData['gastos']['total_compromisos'])
        ->setCellValue("AC$row", $arrData['gastos']['total_compromisos_liberado'])
        ->setCellValue("AD$row", $arrData['gastos']['total_compromisos_definitivo'])
        ->setCellValue("AE$row", $arrData['gastos']['porcentaje_ejecucion'])
        ->setCellValue("AF$row", $arrData['gastos']['saldo_por_comprometer'])
        ->setCellValue("AG$row", $arrData['gastos']['obligacion_anterior'])
        ->setCellValue("AH$row", $arrData['gastos']['obligacion'])
        ->setCellValue("AI$row", $arrData['gastos']['total_obligaciones'])
        ->setCellValue("AJ$row", $arrData['gastos']['saldo_por_obligar'])
        ->setCellValue("AK$row", $arrData['gastos']['pagos_anterior'])
        ->setCellValue("AL$row", $arrData['gastos']['pagos'])
        ->setCellValue("AM$row", $arrData['gastos']['total_pagos'])
        ->setCellValue("AN$row", $arrData['gastos']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
    
        $row = 13;
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos funcionamiento')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", '')
        ->setCellValue("E$row", $arrData['funcionamiento']['inicial'])
        ->setCellValue("F$row", $arrData['funcionamiento']['adicion_anterior'])
        ->setCellValue("G$row", $arrData['funcionamiento']['adicion'])
        ->setCellValue("H$row", $arrData['funcionamiento']['reduccion_anterior'])
        ->setCellValue("I$row", $arrData['funcionamiento']['reduccion'])
        ->setCellValue("J$row", $arrData['funcionamiento']['credito_anterior'])
        ->setCellValue("K$row", $arrData['funcionamiento']['credito'])
        ->setCellValue("L$row", $arrData['funcionamiento']['contracredito_anterior'])
        ->setCellValue("M$row", $arrData['funcionamiento']['contracredito'])
        ->setCellValue("N$row", $arrData['funcionamiento']['definitivo'])
        ->setCellValue("O$row", $arrData['funcionamiento']['disponibilidad_anterior'])
        ->setCellValue("P$row", $arrData['funcionamiento']['disponibilidad_liberados_anterior'])
        ->setCellValue("Q$row", $arrData['funcionamiento']['disponibilidad'])
        ->setCellValue("R$row", $arrData['funcionamiento']['disponibilidad_liberados'])
        ->setCellValue("S$row", $arrData['funcionamiento']['total_disponibilidad'])
        ->setCellValue("T$row", $arrData['funcionamiento']['total_disponibilidad_liberado'])
        ->setCellValue("U$row", $arrData['funcionamiento']['total_disponibilidad_definitivo'])
        ->setCellValue("V$row", $arrData['funcionamiento']['porcentaje_apropiado'])
        ->setCellValue("W$row", $arrData['funcionamiento']['saldo_por_apropiar'])
        ->setCellValue("X$row", $arrData['funcionamiento']['compromisos_anterior'])
        ->setCellValue("Y$row", $arrData['funcionamiento']['compromisos_liberados_anterior'])
        ->setCellValue("Z$row", $arrData['funcionamiento']['compromisos'])
        ->setCellValue("AA$row", $arrData['funcionamiento']['compromisos_liberados'])
        ->setCellValue("AB$row", $arrData['funcionamiento']['total_compromisos'])
        ->setCellValue("AC$row", $arrData['funcionamiento']['total_compromisos_liberado'])
        ->setCellValue("AD$row", $arrData['funcionamiento']['total_compromisos_definitivo'])
        ->setCellValue("AE$row", $arrData['funcionamiento']['porcentaje_ejecucion'])
        ->setCellValue("AF$row", $arrData['funcionamiento']['saldo_por_comprometer'])
        ->setCellValue("AG$row", $arrData['funcionamiento']['obligacion_anterior'])
        ->setCellValue("AH$row", $arrData['funcionamiento']['obligacion'])
        ->setCellValue("AI$row", $arrData['funcionamiento']['total_obligaciones'])
        ->setCellValue("AJ$row", $arrData['funcionamiento']['saldo_por_obligar'])
        ->setCellValue("AK$row", $arrData['funcionamiento']['pagos_anterior'])
        ->setCellValue("AL$row", $arrData['funcionamiento']['pagos'])
        ->setCellValue("AM$row", $arrData['funcionamiento']['total_pagos'])
        ->setCellValue("AN$row", $arrData['funcionamiento']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
    
        $row = 14;
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos inversión')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", '')
        ->setCellValue("E$row", $arrData['inversion']['inicial'])
        ->setCellValue("F$row", $arrData['inversion']['adicion_anterior'])
        ->setCellValue("G$row", $arrData['inversion']['adicion'])
        ->setCellValue("H$row", $arrData['inversion']['reduccion_anterior'])
        ->setCellValue("I$row", $arrData['inversion']['reduccion'])
        ->setCellValue("J$row", $arrData['inversion']['credito_anterior'])
        ->setCellValue("K$row", $arrData['inversion']['credito'])
        ->setCellValue("L$row", $arrData['inversion']['contracredito_anterior'])
        ->setCellValue("M$row", $arrData['inversion']['contracredito'])
        ->setCellValue("N$row", $arrData['inversion']['definitivo'])
        ->setCellValue("O$row", $arrData['inversion']['disponibilidad_anterior'])
        ->setCellValue("P$row", $arrData['inversion']['disponibilidad_liberados_anterior'])
        ->setCellValue("Q$row", $arrData['inversion']['disponibilidad'])
        ->setCellValue("R$row", $arrData['inversion']['disponibilidad_liberados'])
        ->setCellValue("S$row", $arrData['inversion']['total_disponibilidad'])
        ->setCellValue("T$row", $arrData['inversion']['total_disponibilidad_liberado'])
        ->setCellValue("U$row", $arrData['inversion']['total_disponibilidad_definitivo'])
        ->setCellValue("V$row", $arrData['inversion']['porcentaje_apropiado'])
        ->setCellValue("W$row", $arrData['inversion']['saldo_por_apropiar'])
        ->setCellValue("X$row", $arrData['inversion']['compromisos_anterior'])
        ->setCellValue("Y$row", $arrData['inversion']['compromisos_liberados_anterior'])
        ->setCellValue("Z$row", $arrData['inversion']['compromisos'])
        ->setCellValue("AA$row", $arrData['inversion']['compromisos_liberados'])
        ->setCellValue("AB$row", $arrData['inversion']['total_compromisos'])
        ->setCellValue("AC$row", $arrData['inversion']['total_compromisos_liberado'])
        ->setCellValue("AD$row", $arrData['inversion']['total_compromisos_definitivo'])
        ->setCellValue("AE$row", $arrData['inversion']['porcentaje_ejecucion'])
        ->setCellValue("AF$row", $arrData['inversion']['saldo_por_comprometer'])
        ->setCellValue("AG$row", $arrData['inversion']['obligacion_anterior'])
        ->setCellValue("AH$row", $arrData['inversion']['obligacion'])
        ->setCellValue("AI$row", $arrData['inversion']['total_obligaciones'])
        ->setCellValue("AJ$row", $arrData['inversion']['saldo_por_obligar'])
        ->setCellValue("AK$row", $arrData['inversion']['pagos_anterior'])
        ->setCellValue("AL$row", $arrData['inversion']['pagos'])
        ->setCellValue("AM$row", $arrData['inversion']['total_pagos'])
        ->setCellValue("AN$row", $arrData['inversion']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
    
        $row = 15;
        $arrSecciones = $arrData['datos'];
        $arrFuentes = getFuentesCcpet();
        foreach ($arrSecciones as $seccion) {
    
            $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:AN$row")
            ->setCellValue("A$row", "Sección: $seccion[codigo] - $seccion[nombre]");
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
            $row++;
    
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", '')
            ->setCellValue("E$row", $seccion['gastos']['inicial'])
            ->setCellValue("F$row", $seccion['gastos']['adicion_anterior'])
            ->setCellValue("G$row", $seccion['gastos']['adicion'])
            ->setCellValue("H$row", $seccion['gastos']['reduccion_anterior'])
            ->setCellValue("I$row", $seccion['gastos']['reduccion'])
            ->setCellValue("J$row", $seccion['gastos']['credito_anterior'])
            ->setCellValue("K$row", $seccion['gastos']['credito'])
            ->setCellValue("L$row", $seccion['gastos']['contracredito_anterior'])
            ->setCellValue("M$row", $seccion['gastos']['contracredito'])
            ->setCellValue("N$row", $seccion['gastos']['definitivo'])
            ->setCellValue("O$row", $seccion['gastos']['disponibilidad_anterior'])
            ->setCellValue("P$row", $seccion['gastos']['disponibilidad_liberados_anterior'])
            ->setCellValue("Q$row", $seccion['gastos']['disponibilidad'])
            ->setCellValue("R$row", $seccion['gastos']['disponibilidad_liberados'])
            ->setCellValue("S$row", $seccion['gastos']['total_disponibilidad'])
            ->setCellValue("T$row", $seccion['gastos']['total_disponibilidad_liberado'])
            ->setCellValue("U$row", $seccion['gastos']['total_disponibilidad_definitivo'])
            ->setCellValue("V$row", $seccion['gastos']['porcentaje_apropiado'])
            ->setCellValue("W$row", $seccion['gastos']['saldo_por_apropiar'])
            ->setCellValue("X$row", $seccion['gastos']['compromisos_anterior'])
            ->setCellValue("Y$row", $seccion['gastos']['compromisos_liberados_anterior'])
            ->setCellValue("Z$row", $seccion['gastos']['compromisos'])
            ->setCellValue("AA$row", $seccion['gastos']['compromisos_liberados'])
            ->setCellValue("AB$row", $seccion['gastos']['total_compromisos'])
            ->setCellValue("AC$row", $seccion['gastos']['total_compromisos_liberado'])
            ->setCellValue("AD$row", $seccion['gastos']['total_compromisos_definitivo'])
            ->setCellValue("AE$row", $seccion['gastos']['porcentaje_ejecucion'])
            ->setCellValue("AF$row", $seccion['gastos']['saldo_por_comprometer'])
            ->setCellValue("AG$row", $seccion['gastos']['obligacion_anterior'])
            ->setCellValue("AH$row", $seccion['gastos']['obligacion'])
            ->setCellValue("AI$row", $seccion['gastos']['total_obligaciones'])
            ->setCellValue("AJ$row", $seccion['gastos']['saldo_por_obligar'])
            ->setCellValue("AK$row", $seccion['gastos']['pagos_anterior'])
            ->setCellValue("AL$row", $seccion['gastos']['pagos'])
            ->setCellValue("AM$row", $seccion['gastos']['total_pagos'])
            ->setCellValue("AN$row", $seccion['gastos']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
    
            $row++;
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos funcionamiento')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", '')
            ->setCellValue("E$row", $seccion['funcionamiento']['inicial'])
            ->setCellValue("F$row", $seccion['funcionamiento']['adicion_anterior'])
            ->setCellValue("G$row", $seccion['funcionamiento']['adicion'])
            ->setCellValue("H$row", $seccion['funcionamiento']['reduccion_anterior'])
            ->setCellValue("I$row", $seccion['funcionamiento']['reduccion'])
            ->setCellValue("J$row", $seccion['funcionamiento']['credito_anterior'])
            ->setCellValue("K$row", $seccion['funcionamiento']['credito'])
            ->setCellValue("L$row", $seccion['funcionamiento']['contracredito_anterior'])
            ->setCellValue("M$row", $seccion['funcionamiento']['contracredito'])
            ->setCellValue("N$row", $seccion['funcionamiento']['definitivo'])
            ->setCellValue("O$row", $seccion['funcionamiento']['disponibilidad_anterior'])
            ->setCellValue("P$row", $seccion['funcionamiento']['disponibilidad_liberados_anterior'])
            ->setCellValue("Q$row", $seccion['funcionamiento']['disponibilidad'])
            ->setCellValue("R$row", $seccion['funcionamiento']['disponibilidad_liberados'])
            ->setCellValue("S$row", $seccion['funcionamiento']['total_disponibilidad'])
            ->setCellValue("T$row", $seccion['funcionamiento']['total_disponibilidad_liberado'])
            ->setCellValue("U$row", $seccion['funcionamiento']['total_disponibilidad_definitivo'])
            ->setCellValue("V$row", $seccion['funcionamiento']['porcentaje_apropiado'])
            ->setCellValue("W$row", $seccion['funcionamiento']['saldo_por_apropiar'])
            ->setCellValue("X$row", $seccion['funcionamiento']['compromisos_anterior'])
            ->setCellValue("Y$row", $seccion['funcionamiento']['compromisos_liberados_anterior'])
            ->setCellValue("Z$row", $seccion['funcionamiento']['compromisos'])
            ->setCellValue("AA$row", $seccion['funcionamiento']['compromisos_liberados'])
            ->setCellValue("AB$row", $seccion['funcionamiento']['total_compromisos'])
            ->setCellValue("AC$row", $seccion['funcionamiento']['total_compromisos_liberado'])
            ->setCellValue("AD$row", $seccion['funcionamiento']['total_compromisos_definitivo'])
            ->setCellValue("AE$row", $seccion['funcionamiento']['porcentaje_ejecucion'])
            ->setCellValue("AF$row", $seccion['funcionamiento']['saldo_por_comprometer'])
            ->setCellValue("AG$row", $seccion['funcionamiento']['obligacion_anterior'])
            ->setCellValue("AH$row", $seccion['funcionamiento']['obligacion'])
            ->setCellValue("AI$row", $seccion['funcionamiento']['total_obligaciones'])
            ->setCellValue("AJ$row", $seccion['funcionamiento']['saldo_por_obligar'])
            ->setCellValue("AK$row", $seccion['funcionamiento']['pagos_anterior'])
            ->setCellValue("AL$row", $seccion['funcionamiento']['pagos'])
            ->setCellValue("AM$row", $seccion['funcionamiento']['total_pagos'])
            ->setCellValue("AN$row", $seccion['funcionamiento']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
    
            $row++;
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos inversión')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", '')
            ->setCellValue("E$row", $seccion['inversion']['inicial'])
            ->setCellValue("F$row", $seccion['inversion']['adicion_anterior'])
            ->setCellValue("G$row", $seccion['inversion']['adicion'])
            ->setCellValue("H$row", $seccion['inversion']['reduccion_anterior'])
            ->setCellValue("I$row", $seccion['inversion']['reduccion'])
            ->setCellValue("J$row", $seccion['inversion']['credito_anterior'])
            ->setCellValue("K$row", $seccion['inversion']['credito'])
            ->setCellValue("L$row", $seccion['inversion']['contracredito_anterior'])
            ->setCellValue("M$row", $seccion['inversion']['contracredito'])
            ->setCellValue("N$row", $seccion['inversion']['definitivo'])
            ->setCellValue("O$row", $seccion['inversion']['disponibilidad_anterior'])
            ->setCellValue("P$row", $seccion['inversion']['disponibilidad_liberados_anterior'])
            ->setCellValue("Q$row", $seccion['inversion']['disponibilidad'])
            ->setCellValue("R$row", $seccion['inversion']['disponibilidad_liberados'])
            ->setCellValue("S$row", $seccion['inversion']['total_disponibilidad'])
            ->setCellValue("T$row", $seccion['inversion']['total_disponibilidad_liberado'])
            ->setCellValue("U$row", $seccion['inversion']['total_disponibilidad_definitivo'])
            ->setCellValue("V$row", $seccion['inversion']['porcentaje_apropiado'])
            ->setCellValue("W$row", $seccion['inversion']['saldo_por_apropiar'])
            ->setCellValue("X$row", $seccion['inversion']['compromisos_anterior'])
            ->setCellValue("Y$row", $seccion['inversion']['compromisos_liberados_anterior'])
            ->setCellValue("Z$row", $seccion['inversion']['compromisos'])
            ->setCellValue("AA$row", $seccion['inversion']['compromisos_liberados'])
            ->setCellValue("AB$row", $seccion['inversion']['total_compromisos'])
            ->setCellValue("AC$row", $seccion['inversion']['total_compromisos_liberado'])
            ->setCellValue("AD$row", $seccion['inversion']['total_compromisos_definitivo'])
            ->setCellValue("AE$row", $seccion['inversion']['porcentaje_ejecucion'])
            ->setCellValue("AF$row", $seccion['inversion']['saldo_por_comprometer'])
            ->setCellValue("AG$row", $seccion['inversion']['obligacion_anterior'])
            ->setCellValue("AH$row", $seccion['inversion']['obligacion'])
            ->setCellValue("AI$row", $seccion['inversion']['total_obligaciones'])
            ->setCellValue("AJ$row", $seccion['inversion']['saldo_por_obligar'])
            ->setCellValue("AK$row", $seccion['inversion']['pagos_anterior'])
            ->setCellValue("AL$row", $seccion['inversion']['pagos'])
            ->setCellValue("AM$row", $seccion['inversion']['total_pagos'])
            ->setCellValue("AN$row", $seccion['inversion']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
    
            $row++;
    
            $dependencias = $seccion['dependencias'];
            foreach($dependencias as $dependencia){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:AN$row")
                ->setCellValue("A$row", "Dependencia: $dependencia[codigo] - $dependencia[nombre]");
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
                $row++;
    
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", '')
                ->setCellValue("E$row", $dependencia['gastos']['inicial'])
                ->setCellValue("F$row", $dependencia['gastos']['adicion_anterior'])
                ->setCellValue("G$row", $dependencia['gastos']['adicion'])
                ->setCellValue("H$row", $dependencia['gastos']['reduccion_anterior'])
                ->setCellValue("I$row", $dependencia['gastos']['reduccion'])
                ->setCellValue("J$row", $dependencia['gastos']['credito_anterior'])
                ->setCellValue("K$row", $dependencia['gastos']['credito'])
                ->setCellValue("L$row", $dependencia['gastos']['contracredito_anterior'])
                ->setCellValue("M$row", $dependencia['gastos']['contracredito'])
                ->setCellValue("N$row", $dependencia['gastos']['definitivo'])
                ->setCellValue("O$row", $dependencia['gastos']['disponibilidad_anterior'])
                ->setCellValue("P$row", $dependencia['gastos']['disponibilidad_liberados_anterior'])
                ->setCellValue("Q$row", $dependencia['gastos']['disponibilidad'])
                ->setCellValue("R$row", $dependencia['gastos']['disponibilidad_liberados'])
                ->setCellValue("S$row", $dependencia['gastos']['total_disponibilidad'])
                ->setCellValue("T$row", $dependencia['gastos']['total_disponibilidad_liberado'])
                ->setCellValue("U$row", $dependencia['gastos']['total_disponibilidad_definitivo'])
                ->setCellValue("V$row", $dependencia['gastos']['porcentaje_apropiado'])
                ->setCellValue("W$row", $dependencia['gastos']['saldo_por_apropiar'])
                ->setCellValue("X$row", $dependencia['gastos']['compromisos_anterior'])
                ->setCellValue("Y$row", $dependencia['gastos']['compromisos_liberados_anterior'])
                ->setCellValue("Z$row", $dependencia['gastos']['compromisos'])
                ->setCellValue("AA$row", $dependencia['gastos']['compromisos_liberados'])
                ->setCellValue("AB$row", $dependencia['gastos']['total_compromisos'])
                ->setCellValue("AC$row", $dependencia['gastos']['total_compromisos_liberado'])
                ->setCellValue("AD$row", $dependencia['gastos']['total_compromisos_definitivo'])
                ->setCellValue("AE$row", $dependencia['gastos']['porcentaje_ejecucion'])
                ->setCellValue("AF$row", $dependencia['gastos']['saldo_por_comprometer'])
                ->setCellValue("AG$row", $dependencia['gastos']['obligacion_anterior'])
                ->setCellValue("AH$row", $dependencia['gastos']['obligacion'])
                ->setCellValue("AI$row", $dependencia['gastos']['total_obligaciones'])
                ->setCellValue("AJ$row", $dependencia['gastos']['saldo_por_obligar'])
                ->setCellValue("AK$row", $dependencia['gastos']['pagos_anterior'])
                ->setCellValue("AL$row", $dependencia['gastos']['pagos'])
                ->setCellValue("AM$row", $dependencia['gastos']['total_pagos'])
                ->setCellValue("AN$row", $dependencia['gastos']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
                $row++;
    
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos funcionamiento')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", '')
                ->setCellValue("E$row", $dependencia['funcionamiento']['inicial'])
                ->setCellValue("F$row", $dependencia['funcionamiento']['adicion_anterior'])
                ->setCellValue("G$row", $dependencia['funcionamiento']['adicion'])
                ->setCellValue("H$row", $dependencia['funcionamiento']['reduccion_anterior'])
                ->setCellValue("I$row", $dependencia['funcionamiento']['reduccion'])
                ->setCellValue("J$row", $dependencia['funcionamiento']['credito_anterior'])
                ->setCellValue("K$row", $dependencia['funcionamiento']['credito'])
                ->setCellValue("L$row", $dependencia['funcionamiento']['contracredito_anterior'])
                ->setCellValue("M$row", $dependencia['funcionamiento']['contracredito'])
                ->setCellValue("N$row", $dependencia['funcionamiento']['definitivo'])
                ->setCellValue("O$row", $dependencia['funcionamiento']['disponibilidad_anterior'])
                ->setCellValue("P$row", $dependencia['funcionamiento']['disponibilidad_liberados_anterior'])
                ->setCellValue("Q$row", $dependencia['funcionamiento']['disponibilidad'])
                ->setCellValue("R$row", $dependencia['funcionamiento']['disponibilidad_liberados'])
                ->setCellValue("S$row", $dependencia['funcionamiento']['total_disponibilidad'])
                ->setCellValue("T$row", $dependencia['funcionamiento']['total_disponibilidad_liberado'])
                ->setCellValue("U$row", $dependencia['funcionamiento']['total_disponibilidad_definitivo'])
                ->setCellValue("V$row", $dependencia['funcionamiento']['porcentaje_apropiado'])
                ->setCellValue("W$row", $dependencia['funcionamiento']['saldo_por_apropiar'])
                ->setCellValue("X$row", $dependencia['funcionamiento']['compromisos_anterior'])
                ->setCellValue("Y$row", $dependencia['funcionamiento']['compromisos_liberados_anterior'])
                ->setCellValue("Z$row", $dependencia['funcionamiento']['compromisos'])
                ->setCellValue("AA$row", $dependencia['funcionamiento']['compromisos_liberados'])
                ->setCellValue("AB$row", $dependencia['funcionamiento']['total_compromisos'])
                ->setCellValue("AC$row", $dependencia['funcionamiento']['total_compromisos_liberado'])
                ->setCellValue("AD$row", $dependencia['funcionamiento']['total_compromisos_definitivo'])
                ->setCellValue("AE$row", $dependencia['funcionamiento']['porcentaje_ejecucion'])
                ->setCellValue("AF$row", $dependencia['funcionamiento']['saldo_por_comprometer'])
                ->setCellValue("AG$row", $dependencia['funcionamiento']['obligacion_anterior'])
                ->setCellValue("AH$row", $dependencia['funcionamiento']['obligacion'])
                ->setCellValue("AI$row", $dependencia['funcionamiento']['total_obligaciones'])
                ->setCellValue("AJ$row", $dependencia['funcionamiento']['saldo_por_obligar'])
                ->setCellValue("AK$row", $dependencia['funcionamiento']['pagos_anterior'])
                ->setCellValue("AL$row", $dependencia['funcionamiento']['pagos'])
                ->setCellValue("AM$row", $dependencia['funcionamiento']['total_pagos'])
                ->setCellValue("AN$row", $dependencia['funcionamiento']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
                $row++;
    
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos inversión')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", '')
                ->setCellValue("E$row", $dependencia['inversion']['inicial'])
                ->setCellValue("F$row", $dependencia['inversion']['adicion_anterior'])
                ->setCellValue("G$row", $dependencia['inversion']['adicion'])
                ->setCellValue("H$row", $dependencia['inversion']['reduccion_anterior'])
                ->setCellValue("I$row", $dependencia['inversion']['reduccion'])
                ->setCellValue("J$row", $dependencia['inversion']['credito_anterior'])
                ->setCellValue("K$row", $dependencia['inversion']['credito'])
                ->setCellValue("L$row", $dependencia['inversion']['contracredito_anterior'])
                ->setCellValue("M$row", $dependencia['inversion']['contracredito'])
                ->setCellValue("N$row", $dependencia['inversion']['definitivo'])
                ->setCellValue("O$row", $dependencia['inversion']['disponibilidad_anterior'])
                ->setCellValue("P$row", $dependencia['inversion']['disponibilidad_liberados_anterior'])
                ->setCellValue("Q$row", $dependencia['inversion']['disponibilidad'])
                ->setCellValue("R$row", $dependencia['inversion']['disponibilidad_liberados'])
                ->setCellValue("S$row", $dependencia['inversion']['total_disponibilidad'])
                ->setCellValue("T$row", $dependencia['inversion']['total_disponibilidad_liberado'])
                ->setCellValue("U$row", $dependencia['inversion']['total_disponibilidad_definitivo'])
                ->setCellValue("V$row", $dependencia['inversion']['porcentaje_apropiado'])
                ->setCellValue("W$row", $dependencia['inversion']['saldo_por_apropiar'])
                ->setCellValue("X$row", $dependencia['inversion']['compromisos_anterior'])
                ->setCellValue("Y$row", $dependencia['inversion']['compromisos_liberados_anterior'])
                ->setCellValue("Z$row", $dependencia['inversion']['compromisos'])
                ->setCellValue("AA$row", $dependencia['inversion']['compromisos_liberados'])
                ->setCellValue("AB$row", $dependencia['inversion']['total_compromisos'])
                ->setCellValue("AC$row", $dependencia['inversion']['total_compromisos_liberado'])
                ->setCellValue("AD$row", $dependencia['inversion']['total_compromisos_definitivo'])
                ->setCellValue("AE$row", $dependencia['inversion']['porcentaje_ejecucion'])
                ->setCellValue("AF$row", $dependencia['inversion']['saldo_por_comprometer'])
                ->setCellValue("AG$row", $dependencia['inversion']['obligacion_anterior'])
                ->setCellValue("AH$row", $dependencia['inversion']['obligacion'])
                ->setCellValue("AI$row", $dependencia['inversion']['total_obligaciones'])
                ->setCellValue("AJ$row", $dependencia['inversion']['saldo_por_obligar'])
                ->setCellValue("AK$row", $dependencia['inversion']['pagos_anterior'])
                ->setCellValue("AL$row", $dependencia['inversion']['pagos'])
                ->setCellValue("AM$row", $dependencia['inversion']['total_pagos'])
                ->setCellValue("AN$row", $dependencia['inversion']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
                $row++;
                
                $detalle = $dependencia['detalle'];
                foreach($detalle as $det){
                    $rubro = "";
                    $nombre = $det['nombre'];
                    $fuente ="";
                    $sector ="";
                    $programa="";
                    $producto="";
                    if($det['tipo']=="C"){
                        $fuente = array_values(array_filter($arrFuentes,function($e)use($det){return $det['fuente'] ==$e['codigo'];}))[0];
                        $fuente = $fuente['codigo']." - ".$fuente['nombre'];
                        if(isset($det['bpim'])){
                            $sector =$det['sector'];
                            $programa=$det['programa'];
                            $producto=$det['producto'];
                            $nombre = "$det[tipo_inversion]: $det[nombre]";
                        }
                    }else{
                        $nombre = isset($det['tipo_inversion']) ? "$det[tipo_inversion]: $det[nombre]" : $nombre; 
                    }
                    $resaltar = $data['objeto']->validarPresupuesto(
                        $det['definitivo'],
                        $det['total_disponibilidad_definitivo'],
                        $det['total_compromisos_definitivo'],
                        $det['total_obligaciones'],
                        $det['total_pagos'],
                        $det['definitivo']-$det['total_disponibilidad_definitivo']
                    );
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue("A$row", $det['rubro'])
                    ->setCellValue("B$row", $nombre)
                    ->setCellValue("C$row", $fuente)
                    ->setCellValue("D$row", $det['medio_pago'])
                    ->setCellValue("E$row", $det['inicial'])
                    ->setCellValue("F$row", $det['adicion_anterior'])
                    ->setCellValue("G$row", $det['adicion'])
                    ->setCellValue("H$row", $det['reduccion_anterior'])
                    ->setCellValue("I$row", $det['reduccion'])
                    ->setCellValue("J$row", $det['credito_anterior'])
                    ->setCellValue("K$row", $det['credito'])
                    ->setCellValue("L$row", $det['contracredito_anterior'])
                    ->setCellValue("M$row", $det['contracredito'])
                    ->setCellValue("N$row", $det['definitivo'])
                    ->setCellValue("O$row", $det['disponibilidad_anterior'])
                    ->setCellValue("P$row", $det['disponibilidad_liberados_anterior'])
                    ->setCellValue("Q$row", $det['disponibilidad'])
                    ->setCellValue("R$row", $det['disponibilidad_liberados'])
                    ->setCellValue("S$row", $det['total_disponibilidad'])
                    ->setCellValue("T$row", $det['total_disponibilidad_liberado'])
                    ->setCellValue("U$row", $det['total_disponibilidad_definitivo'])
                    ->setCellValue("V$row", $det['porcentaje_apropiado'])
                    ->setCellValue("W$row", $det['saldo_por_apropiar'])
                    ->setCellValue("X$row", $det['compromisos_anterior'])
                    ->setCellValue("Y$row", $det['compromisos_liberados_anterior'])
                    ->setCellValue("Z$row", $det['compromisos'])
                    ->setCellValue("AA$row", $det['compromisos_liberados'])
                    ->setCellValue("AB$row", $det['total_compromisos'])
                    ->setCellValue("AC$row", $det['total_compromisos_liberado'])
                    ->setCellValue("AD$row", $det['total_compromisos_definitivo'])
                    ->setCellValue("AE$row", $det['porcentaje_ejecucion'])
                    ->setCellValue("AF$row", $det['saldo_por_comprometer'])
                    ->setCellValue("AG$row", $det['obligacion_anterior'])
                    ->setCellValue("AH$row", $det['obligacion'])
                    ->setCellValue("AI$row", $det['total_obligaciones'])
                    ->setCellValue("AJ$row", $det['saldo_por_obligar'])
                    ->setCellValue("AK$row", $det['pagos_anterior'])
                    ->setCellValue("AL$row", $det['pagos'])
                    ->setCellValue("AM$row", $det['total_pagos'])
                    ->setCellValue("AN$row", $det['saldo_por_pagar']);
                    $objPHPExcel->getActiveSheet()->getStyle("E$row:AN$row")->getNumberFormat()->setFormatCode($formato);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:AN$row")->applyFromArray($borders);
                    if($det['tipo']=="C"){
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['white']['hex']);
                        if($resaltar){
                            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['warning']['hex']);
                        }
                    }else{
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AN$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['gray_light']['hex']);
                    }
                    $row++;
                }
            }
        }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('X')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Y')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Z')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AA')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AB')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AC')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AD')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AE')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AF')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AG')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AH')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AI')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AJ')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AK')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AL')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AM')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('AN')->setAutoSize(true);
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
