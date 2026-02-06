<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $strSituacion = $_POST['situacion'] != "" ? $_POST['situacion'] : "Todo";
    $strFechaInicial = implode("/",array_reverse(explode("-",$_POST['fecha_inicial'])));
    $strFechaFinal = implode("/",array_reverse(explode("-",$_POST['fecha_final'])));
    $arrData = $data['data'];
    $arrSecciones = array_column(json_decode($_POST['secciones_filtro'],true),"seleccionado");
    $arrDependencias = array_column(json_decode($_POST['dependencias_filtro'],true),"seleccionado");
    $arrVigencias = array_column(json_decode($_POST['vigencia_filtro'],true),"seleccionado");
    $arrTipos = array_column(json_decode($_POST['tipo_cuentas_filtro'],true),"seleccionado");
    $arrClasificadores = array_column(json_decode($_POST['clasificadores_filtro'],true),"seleccionado");
    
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

        $objPHPExcel->getActiveSheet()->getStyle('A:AM')->applyFromArray(
            array(
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                )
            )
        );
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells('A1:AM1')
            ->mergeCells('A2:AM2')
            ->mergeCells('A11:AM11')
            ->mergeCells('B3:AM3')
            ->mergeCells('B4:AM4')
            ->mergeCells('B5:AM5')
            ->mergeCells('B6:AM6')
            ->mergeCells('B7:AM7')
            ->mergeCells('B8:AM8')
            ->mergeCells('B9:AM9')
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
            ->setCellValue('C10', 'Situación')
            ->setCellValue('D10', 'Inicial')
            ->setCellValue('E10', 'Adición anterior')
            ->setCellValue('F10', 'Adición actual')
            ->setCellValue('G10', 'Reducción anterior')
            ->setCellValue('H10', 'Reducción actual')
            ->setCellValue('I10', 'Crédito anterior')
            ->setCellValue('J10', 'Crédito actual')
            ->setCellValue('K10', 'Contracrédito anterior')
            ->setCellValue('L10', 'Contracrédito actual')
            ->setCellValue('M10', 'Definitivo')
            ->setCellValue('N10', 'Disponibilidad anterior')
            ->setCellValue('O10', 'Disponibilidad liberada anterior')
            ->setCellValue('P10', 'Disponibilidad actual')
            ->setCellValue('Q10', 'Disponibilidad liberada actual')
            ->setCellValue('R10', 'Disponibilidad total')
            ->setCellValue('S10', 'Disponibilidad liberada total')
            ->setCellValue('T10', 'Disponibilidad definitiva')
            ->setCellValue('U10', '% disponibilidad')
            ->setCellValue('V10', 'Saldo por disponer')
            ->setCellValue('W10', 'Compromisos anterior')
            ->setCellValue('X10', 'Compromisos liberados anterior')
            ->setCellValue('Y10', 'Compromisos actual')
            ->setCellValue('Z10', 'Compromisos liberados actual')
            ->setCellValue('AA10', 'Compromisos total')
            ->setCellValue('AB10', 'Compromisos liberados total')
            ->setCellValue('AC10', 'Compromisos definitiva')
            ->setCellValue('AD10', '%  compromisos')
            ->setCellValue('AE10', 'Saldo por comprometer')
            ->setCellValue('AF10', 'Obligaciones anteriores')
            ->setCellValue('AG10', 'Obligaciones actuales')
            ->setCellValue('AH10', 'Obligaciones totales')
            ->setCellValue('AI10', 'Compromisos por ejecutar')
            ->setCellValue('AJ10', 'Pagos anteriores')
            ->setCellValue('AK10', 'Pagos actuales')
            ->setCellValue('AL10', 'Pagos totales')
            ->setCellValue('AM10', 'Cuentas por pagar')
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
            -> setName ( 'VerdAMa' )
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
        $objPHPExcel-> getActiveSheet ()->getStyle ("A10:AM10")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A11:AM11")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle('A1:AM1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:AM2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:AM3')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A4:AM4')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A5:AM5')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A6:AM6')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A7:AM7')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A8:AM8')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A9:AM9')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A10:AM10')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A11:AM11')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A12:AM12')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A7")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A8")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A9")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A10:AM10")->getFont()->setBold(true);
        $row = 12;
        $formato = "#,##0.00";
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", $arrData['gastos']['inicial'])
        ->setCellValue("E$row", $arrData['gastos']['adicion_anterior'])
        ->setCellValue("F$row", $arrData['gastos']['adicion'])
        ->setCellValue("G$row", $arrData['gastos']['reduccion_anterior'])
        ->setCellValue("H$row", $arrData['gastos']['reduccion'])
        ->setCellValue("I$row", $arrData['gastos']['credito_anterior'])
        ->setCellValue("J$row", $arrData['gastos']['credito'])
        ->setCellValue("K$row", $arrData['gastos']['contracredito_anterior'])
        ->setCellValue("L$row", $arrData['gastos']['contracredito'])
        ->setCellValue("M$row", $arrData['gastos']['definitivo'])
        ->setCellValue("N$row", $arrData['gastos']['disponibilidad_anterior'])
        ->setCellValue("O$row", $arrData['gastos']['disponibilidad_liberados_anterior'])
        ->setCellValue("P$row", $arrData['gastos']['disponibilidad'])
        ->setCellValue("Q$row", $arrData['gastos']['disponibilidad_liberados'])
        ->setCellValue("R$row", $arrData['gastos']['total_disponibilidad'])
        ->setCellValue("S$row", $arrData['gastos']['total_disponibilidad_liberado'])
        ->setCellValue("T$row", $arrData['gastos']['total_disponibilidad_definitivo'])
        ->setCellValue("U$row", $arrData['gastos']['porcentaje_apropiado'])
        ->setCellValue("V$row", $arrData['gastos']['saldo_por_apropiar'])
        ->setCellValue("W$row", $arrData['gastos']['compromisos_anterior'])
        ->setCellValue("X$row", $arrData['gastos']['compromisos_liberados_anterior'])
        ->setCellValue("Y$row", $arrData['gastos']['compromisos'])
        ->setCellValue("Z$row", $arrData['gastos']['compromisos_liberados'])
        ->setCellValue("AA$row", $arrData['gastos']['total_compromisos'])
        ->setCellValue("AB$row", $arrData['gastos']['total_compromisos_liberado'])
        ->setCellValue("AC$row", $arrData['gastos']['total_compromisos_definitivo'])
        ->setCellValue("AD$row", $arrData['gastos']['porcentaje_ejecucion'])
        ->setCellValue("AE$row", $arrData['gastos']['saldo_por_comprometer'])
        ->setCellValue("AF$row", $arrData['gastos']['obligacion_anterior'])
        ->setCellValue("AG$row", $arrData['gastos']['obligacion'])
        ->setCellValue("AH$row", $arrData['gastos']['total_obligaciones'])
        ->setCellValue("AI$row", $arrData['gastos']['saldo_por_obligar'])
        ->setCellValue("AJ$row", $arrData['gastos']['pagos_anterior'])
        ->setCellValue("AK$row", $arrData['gastos']['pagos'])
        ->setCellValue("AL$row", $arrData['gastos']['total_pagos'])
        ->setCellValue("AM$row", $arrData['gastos']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
    
        $row = 13;
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos funcionamiento')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", $arrData['funcionamiento']['inicial'])
        ->setCellValue("E$row", $arrData['funcionamiento']['adicion_anterior'])
        ->setCellValue("F$row", $arrData['funcionamiento']['adicion'])
        ->setCellValue("G$row", $arrData['funcionamiento']['reduccion_anterior'])
        ->setCellValue("H$row", $arrData['funcionamiento']['reduccion'])
        ->setCellValue("I$row", $arrData['funcionamiento']['credito_anterior'])
        ->setCellValue("J$row", $arrData['funcionamiento']['credito'])
        ->setCellValue("K$row", $arrData['funcionamiento']['contracredito_anterior'])
        ->setCellValue("L$row", $arrData['funcionamiento']['contracredito'])
        ->setCellValue("M$row", $arrData['funcionamiento']['definitivo'])
        ->setCellValue("N$row", $arrData['funcionamiento']['disponibilidad_anterior'])
        ->setCellValue("O$row", $arrData['funcionamiento']['disponibilidad_liberados_anterior'])
        ->setCellValue("P$row", $arrData['funcionamiento']['disponibilidad'])
        ->setCellValue("Q$row", $arrData['funcionamiento']['disponibilidad_liberados'])
        ->setCellValue("R$row", $arrData['funcionamiento']['total_disponibilidad'])
        ->setCellValue("S$row", $arrData['funcionamiento']['total_disponibilidad_liberado'])
        ->setCellValue("T$row", $arrData['funcionamiento']['total_disponibilidad_definitivo'])
        ->setCellValue("U$row", $arrData['funcionamiento']['porcentaje_apropiado'])
        ->setCellValue("V$row", $arrData['funcionamiento']['saldo_por_apropiar'])
        ->setCellValue("W$row", $arrData['funcionamiento']['compromisos_anterior'])
        ->setCellValue("X$row", $arrData['funcionamiento']['compromisos_liberados_anterior'])
        ->setCellValue("Y$row", $arrData['funcionamiento']['compromisos'])
        ->setCellValue("Z$row", $arrData['funcionamiento']['compromisos_liberados'])
        ->setCellValue("AA$row", $arrData['funcionamiento']['total_compromisos'])
        ->setCellValue("AB$row", $arrData['funcionamiento']['total_compromisos_liberado'])
        ->setCellValue("AC$row", $arrData['funcionamiento']['total_compromisos_definitivo'])
        ->setCellValue("AD$row", $arrData['funcionamiento']['porcentaje_ejecucion'])
        ->setCellValue("AE$row", $arrData['funcionamiento']['saldo_por_comprometer'])
        ->setCellValue("AF$row", $arrData['funcionamiento']['obligacion_anterior'])
        ->setCellValue("AG$row", $arrData['funcionamiento']['obligacion'])
        ->setCellValue("AH$row", $arrData['funcionamiento']['total_obligaciones'])
        ->setCellValue("AI$row", $arrData['funcionamiento']['saldo_por_obligar'])
        ->setCellValue("AJ$row", $arrData['funcionamiento']['pagos_anterior'])
        ->setCellValue("AK$row", $arrData['funcionamiento']['pagos'])
        ->setCellValue("AL$row", $arrData['funcionamiento']['total_pagos'])
        ->setCellValue("AM$row", $arrData['funcionamiento']['saldo_por_pagar']);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
    
        $row = 14;
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos inversión')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", $arrData['inversion']['inicial'])
        ->setCellValue("E$row", $arrData['inversion']['adicion_anterior'])
        ->setCellValue("F$row", $arrData['inversion']['adicion'])
        ->setCellValue("G$row", $arrData['inversion']['reduccion_anterior'])
        ->setCellValue("H$row", $arrData['inversion']['reduccion'])
        ->setCellValue("I$row", $arrData['inversion']['credito_anterior'])
        ->setCellValue("J$row", $arrData['inversion']['credito'])
        ->setCellValue("K$row", $arrData['inversion']['contracredito_anterior'])
        ->setCellValue("L$row", $arrData['inversion']['contracredito'])
        ->setCellValue("M$row", $arrData['inversion']['definitivo'])
        ->setCellValue("N$row", $arrData['inversion']['disponibilidad_anterior'])
        ->setCellValue("O$row", $arrData['inversion']['disponibilidad_liberados_anterior'])
        ->setCellValue("P$row", $arrData['inversion']['disponibilidad'])
        ->setCellValue("Q$row", $arrData['inversion']['disponibilidad_liberados'])
        ->setCellValue("R$row", $arrData['inversion']['total_disponibilidad'])
        ->setCellValue("S$row", $arrData['inversion']['total_disponibilidad_liberado'])
        ->setCellValue("T$row", $arrData['inversion']['total_disponibilidad_definitivo'])
        ->setCellValue("U$row", $arrData['inversion']['porcentaje_apropiado'])
        ->setCellValue("V$row", $arrData['inversion']['saldo_por_apropiar'])
        ->setCellValue("W$row", $arrData['inversion']['compromisos_anterior'])
        ->setCellValue("X$row", $arrData['inversion']['compromisos_liberados_anterior'])
        ->setCellValue("Y$row", $arrData['inversion']['compromisos'])
        ->setCellValue("Z$row", $arrData['inversion']['compromisos_liberados'])
        ->setCellValue("AA$row", $arrData['inversion']['total_compromisos'])
        ->setCellValue("AB$row", $arrData['inversion']['total_compromisos_liberado'])
        ->setCellValue("AC$row", $arrData['inversion']['total_compromisos_definitivo'])
        ->setCellValue("AD$row", $arrData['inversion']['porcentaje_ejecucion'])
        ->setCellValue("AE$row", $arrData['inversion']['saldo_por_comprometer'])
        ->setCellValue("AF$row", $arrData['inversion']['obligacion_anterior'])
        ->setCellValue("AG$row", $arrData['inversion']['obligacion'])
        ->setCellValue("AH$row", $arrData['inversion']['total_obligaciones'])
        ->setCellValue("AI$row", $arrData['inversion']['saldo_por_obligar'])
        ->setCellValue("AJ$row", $arrData['inversion']['pagos_anterior'])
        ->setCellValue("AK$row", $arrData['inversion']['pagos'])
        ->setCellValue("AL$row", $arrData['inversion']['total_pagos'])
        ->setCellValue("AM$row", $arrData['inversion']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
    
        $row = 15;
        $arrSecciones = $arrData['datos'];
        $arrFuentes = getFuentesCcpet();
        foreach ($arrSecciones as $seccion) {
    
            $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:AM$row")
            ->setCellValue("A$row", "Sección: $seccion[codigo] - $seccion[nombre]");
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
            $row++;
    
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", $seccion['gastos']['inicial'])
            ->setCellValue("E$row", $seccion['gastos']['adicion_anterior'])
            ->setCellValue("F$row", $seccion['gastos']['adicion'])
            ->setCellValue("G$row", $seccion['gastos']['reduccion_anterior'])
            ->setCellValue("H$row", $seccion['gastos']['reduccion'])
            ->setCellValue("I$row", $seccion['gastos']['credito_anterior'])
            ->setCellValue("J$row", $seccion['gastos']['credito'])
            ->setCellValue("K$row", $seccion['gastos']['contracredito_anterior'])
            ->setCellValue("L$row", $seccion['gastos']['contracredito'])
            ->setCellValue("M$row", $seccion['gastos']['definitivo'])
            ->setCellValue("N$row", $seccion['gastos']['disponibilidad_anterior'])
            ->setCellValue("O$row", $seccion['gastos']['disponibilidad_liberados_anterior'])
            ->setCellValue("P$row", $seccion['gastos']['disponibilidad'])
            ->setCellValue("Q$row", $seccion['gastos']['disponibilidad_liberados'])
            ->setCellValue("R$row", $seccion['gastos']['total_disponibilidad'])
            ->setCellValue("S$row", $seccion['gastos']['total_disponibilidad_liberado'])
            ->setCellValue("T$row", $seccion['gastos']['total_disponibilidad_definitivo'])
            ->setCellValue("U$row", $seccion['gastos']['porcentaje_apropiado'])
            ->setCellValue("V$row", $seccion['gastos']['saldo_por_apropiar'])
            ->setCellValue("W$row", $seccion['gastos']['compromisos_anterior'])
            ->setCellValue("X$row", $seccion['gastos']['compromisos_liberados_anterior'])
            ->setCellValue("Y$row", $seccion['gastos']['compromisos'])
            ->setCellValue("Z$row", $seccion['gastos']['compromisos_liberados'])
            ->setCellValue("AA$row", $seccion['gastos']['total_compromisos'])
            ->setCellValue("AB$row", $seccion['gastos']['total_compromisos_liberado'])
            ->setCellValue("AC$row", $seccion['gastos']['total_compromisos_definitivo'])
            ->setCellValue("AD$row", $seccion['gastos']['porcentaje_ejecucion'])
            ->setCellValue("AE$row", $seccion['gastos']['saldo_por_comprometer'])
            ->setCellValue("AF$row", $seccion['gastos']['obligacion_anterior'])
            ->setCellValue("AG$row", $seccion['gastos']['obligacion'])
            ->setCellValue("AH$row", $seccion['gastos']['total_obligaciones'])
            ->setCellValue("AI$row", $seccion['gastos']['saldo_por_obligar'])
            ->setCellValue("AJ$row", $seccion['gastos']['pagos_anterior'])
            ->setCellValue("AK$row", $seccion['gastos']['pagos'])
            ->setCellValue("AL$row", $seccion['gastos']['total_pagos'])
            ->setCellValue("AM$row", $seccion['gastos']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
    
            $row++;
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos funcionamiento')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", $seccion['funcionamiento']['inicial'])
            ->setCellValue("E$row", $seccion['funcionamiento']['adicion_anterior'])
            ->setCellValue("F$row", $seccion['funcionamiento']['adicion'])
            ->setCellValue("G$row", $seccion['funcionamiento']['reduccion_anterior'])
            ->setCellValue("H$row", $seccion['funcionamiento']['reduccion'])
            ->setCellValue("I$row", $seccion['funcionamiento']['credito_anterior'])
            ->setCellValue("J$row", $seccion['funcionamiento']['credito'])
            ->setCellValue("K$row", $seccion['funcionamiento']['contracredito_anterior'])
            ->setCellValue("L$row", $seccion['funcionamiento']['contracredito'])
            ->setCellValue("M$row", $seccion['funcionamiento']['definitivo'])
            ->setCellValue("N$row", $seccion['funcionamiento']['disponibilidad_anterior'])
            ->setCellValue("O$row", $seccion['funcionamiento']['disponibilidad_liberados_anterior'])
            ->setCellValue("P$row", $seccion['funcionamiento']['disponibilidad'])
            ->setCellValue("Q$row", $seccion['funcionamiento']['disponibilidad_liberados'])
            ->setCellValue("R$row", $seccion['funcionamiento']['total_disponibilidad'])
            ->setCellValue("S$row", $seccion['funcionamiento']['total_disponibilidad_liberado'])
            ->setCellValue("T$row", $seccion['funcionamiento']['total_disponibilidad_definitivo'])
            ->setCellValue("U$row", $seccion['funcionamiento']['porcentaje_apropiado'])
            ->setCellValue("V$row", $seccion['funcionamiento']['saldo_por_apropiar'])
            ->setCellValue("W$row", $seccion['funcionamiento']['compromisos_anterior'])
            ->setCellValue("X$row", $seccion['funcionamiento']['compromisos_liberados_anterior'])
            ->setCellValue("Y$row", $seccion['funcionamiento']['compromisos'])
            ->setCellValue("Z$row", $seccion['funcionamiento']['compromisos_liberados'])
            ->setCellValue("AA$row", $seccion['funcionamiento']['total_compromisos'])
            ->setCellValue("AB$row", $seccion['funcionamiento']['total_compromisos_liberado'])
            ->setCellValue("AC$row", $seccion['funcionamiento']['total_compromisos_definitivo'])
            ->setCellValue("AD$row", $seccion['funcionamiento']['porcentaje_ejecucion'])
            ->setCellValue("AE$row", $seccion['funcionamiento']['saldo_por_comprometer'])
            ->setCellValue("AF$row", $seccion['funcionamiento']['obligacion_anterior'])
            ->setCellValue("AG$row", $seccion['funcionamiento']['obligacion'])
            ->setCellValue("AH$row", $seccion['funcionamiento']['total_obligaciones'])
            ->setCellValue("AI$row", $seccion['funcionamiento']['saldo_por_obligar'])
            ->setCellValue("AJ$row", $seccion['funcionamiento']['pagos_anterior'])
            ->setCellValue("AK$row", $seccion['funcionamiento']['pagos'])
            ->setCellValue("AL$row", $seccion['funcionamiento']['total_pagos'])
            ->setCellValue("AM$row", $seccion['funcionamiento']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
    
            $row++;
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos inversión')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", $seccion['inversion']['inicial'])
            ->setCellValue("E$row", $seccion['inversion']['adicion_anterior'])
            ->setCellValue("F$row", $seccion['inversion']['adicion'])
            ->setCellValue("G$row", $seccion['inversion']['reduccion_anterior'])
            ->setCellValue("H$row", $seccion['inversion']['reduccion'])
            ->setCellValue("I$row", $seccion['inversion']['credito_anterior'])
            ->setCellValue("J$row", $seccion['inversion']['credito'])
            ->setCellValue("K$row", $seccion['inversion']['contracredito_anterior'])
            ->setCellValue("L$row", $seccion['inversion']['contracredito'])
            ->setCellValue("M$row", $seccion['inversion']['definitivo'])
            ->setCellValue("N$row", $seccion['inversion']['disponibilidad_anterior'])
            ->setCellValue("O$row", $seccion['inversion']['disponibilidad_liberados_anterior'])
            ->setCellValue("P$row", $seccion['inversion']['disponibilidad'])
            ->setCellValue("Q$row", $seccion['inversion']['disponibilidad_liberados'])
            ->setCellValue("R$row", $seccion['inversion']['total_disponibilidad'])
            ->setCellValue("S$row", $seccion['inversion']['total_disponibilidad_liberado'])
            ->setCellValue("T$row", $seccion['inversion']['total_disponibilidad_definitivo'])
            ->setCellValue("U$row", $seccion['inversion']['porcentaje_apropiado'])
            ->setCellValue("V$row", $seccion['inversion']['saldo_por_apropiar'])
            ->setCellValue("W$row", $seccion['inversion']['compromisos_anterior'])
            ->setCellValue("X$row", $seccion['inversion']['compromisos_liberados_anterior'])
            ->setCellValue("Y$row", $seccion['inversion']['compromisos'])
            ->setCellValue("Z$row", $seccion['inversion']['compromisos_liberados'])
            ->setCellValue("AA$row", $seccion['inversion']['total_compromisos'])
            ->setCellValue("AB$row", $seccion['inversion']['total_compromisos_liberado'])
            ->setCellValue("AC$row", $seccion['inversion']['total_compromisos_definitivo'])
            ->setCellValue("AD$row", $seccion['inversion']['porcentaje_ejecucion'])
            ->setCellValue("AE$row", $seccion['inversion']['saldo_por_comprometer'])
            ->setCellValue("AF$row", $seccion['inversion']['obligacion_anterior'])
            ->setCellValue("AG$row", $seccion['inversion']['obligacion'])
            ->setCellValue("AH$row", $seccion['inversion']['total_obligaciones'])
            ->setCellValue("AI$row", $seccion['inversion']['saldo_por_obligar'])
            ->setCellValue("AJ$row", $seccion['inversion']['pagos_anterior'])
            ->setCellValue("AK$row", $seccion['inversion']['pagos'])
            ->setCellValue("AL$row", $seccion['inversion']['total_pagos'])
            ->setCellValue("AM$row", $seccion['inversion']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
    
            $row++;
    
            $dependencias = $seccion['dependencias'];
            foreach($dependencias as $dependencia){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:AM$row")
                ->setCellValue("A$row", "Dependencia: $dependencia[codigo] - $dependencia[nombre]");
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
                $row++;
    
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", $dependencia['gastos']['inicial'])
                ->setCellValue("E$row", $dependencia['gastos']['adicion_anterior'])
                ->setCellValue("F$row", $dependencia['gastos']['adicion'])
                ->setCellValue("G$row", $dependencia['gastos']['reduccion_anterior'])
                ->setCellValue("H$row", $dependencia['gastos']['reduccion'])
                ->setCellValue("I$row", $dependencia['gastos']['credito_anterior'])
                ->setCellValue("J$row", $dependencia['gastos']['credito'])
                ->setCellValue("K$row", $dependencia['gastos']['contracredito_anterior'])
                ->setCellValue("L$row", $dependencia['gastos']['contracredito'])
                ->setCellValue("M$row", $dependencia['gastos']['definitivo'])
                ->setCellValue("N$row", $dependencia['gastos']['disponibilidad_anterior'])
                ->setCellValue("O$row", $dependencia['gastos']['disponibilidad_liberados_anterior'])
                ->setCellValue("P$row", $dependencia['gastos']['disponibilidad'])
                ->setCellValue("Q$row", $dependencia['gastos']['disponibilidad_liberados'])
                ->setCellValue("R$row", $dependencia['gastos']['total_disponibilidad'])
                ->setCellValue("S$row", $dependencia['gastos']['total_disponibilidad_liberado'])
                ->setCellValue("T$row", $dependencia['gastos']['total_disponibilidad_definitivo'])
                ->setCellValue("U$row", $dependencia['gastos']['porcentaje_apropiado'])
                ->setCellValue("V$row", $dependencia['gastos']['saldo_por_apropiar'])
                ->setCellValue("W$row", $dependencia['gastos']['compromisos_anterior'])
                ->setCellValue("X$row", $dependencia['gastos']['compromisos_liberados_anterior'])
                ->setCellValue("Y$row", $dependencia['gastos']['compromisos'])
                ->setCellValue("Z$row", $dependencia['gastos']['compromisos_liberados'])
                ->setCellValue("AA$row", $dependencia['gastos']['total_compromisos'])
                ->setCellValue("AB$row", $dependencia['gastos']['total_compromisos_liberado'])
                ->setCellValue("AC$row", $dependencia['gastos']['total_compromisos_definitivo'])
                ->setCellValue("AD$row", $dependencia['gastos']['porcentaje_ejecucion'])
                ->setCellValue("AE$row", $dependencia['gastos']['saldo_por_comprometer'])
                ->setCellValue("AF$row", $dependencia['gastos']['obligacion_anterior'])
                ->setCellValue("AG$row", $dependencia['gastos']['obligacion'])
                ->setCellValue("AH$row", $dependencia['gastos']['total_obligaciones'])
                ->setCellValue("AI$row", $dependencia['gastos']['saldo_por_obligar'])
                ->setCellValue("AJ$row", $dependencia['gastos']['pagos_anterior'])
                ->setCellValue("AK$row", $dependencia['gastos']['pagos'])
                ->setCellValue("AL$row", $dependencia['gastos']['total_pagos'])
                ->setCellValue("AM$row", $dependencia['gastos']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
                $row++;
    
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos funcionamiento')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", $dependencia['funcionamiento']['inicial'])
                ->setCellValue("E$row", $dependencia['funcionamiento']['adicion_anterior'])
                ->setCellValue("F$row", $dependencia['funcionamiento']['adicion'])
                ->setCellValue("G$row", $dependencia['funcionamiento']['reduccion_anterior'])
                ->setCellValue("H$row", $dependencia['funcionamiento']['reduccion'])
                ->setCellValue("I$row", $dependencia['funcionamiento']['credito_anterior'])
                ->setCellValue("J$row", $dependencia['funcionamiento']['credito'])
                ->setCellValue("K$row", $dependencia['funcionamiento']['contracredito_anterior'])
                ->setCellValue("L$row", $dependencia['funcionamiento']['contracredito'])
                ->setCellValue("M$row", $dependencia['funcionamiento']['definitivo'])
                ->setCellValue("N$row", $dependencia['funcionamiento']['disponibilidad_anterior'])
                ->setCellValue("O$row", $dependencia['funcionamiento']['disponibilidad_liberados_anterior'])
                ->setCellValue("P$row", $dependencia['funcionamiento']['disponibilidad'])
                ->setCellValue("Q$row", $dependencia['funcionamiento']['disponibilidad_liberados'])
                ->setCellValue("R$row", $dependencia['funcionamiento']['total_disponibilidad'])
                ->setCellValue("S$row", $dependencia['funcionamiento']['total_disponibilidad_liberado'])
                ->setCellValue("T$row", $dependencia['funcionamiento']['total_disponibilidad_definitivo'])
                ->setCellValue("U$row", $dependencia['funcionamiento']['porcentaje_apropiado'])
                ->setCellValue("V$row", $dependencia['funcionamiento']['saldo_por_apropiar'])
                ->setCellValue("W$row", $dependencia['funcionamiento']['compromisos_anterior'])
                ->setCellValue("X$row", $dependencia['funcionamiento']['compromisos_liberados_anterior'])
                ->setCellValue("Y$row", $dependencia['funcionamiento']['compromisos'])
                ->setCellValue("Z$row", $dependencia['funcionamiento']['compromisos_liberados'])
                ->setCellValue("AA$row", $dependencia['funcionamiento']['total_compromisos'])
                ->setCellValue("AB$row", $dependencia['funcionamiento']['total_compromisos_liberado'])
                ->setCellValue("AC$row", $dependencia['funcionamiento']['total_compromisos_definitivo'])
                ->setCellValue("AD$row", $dependencia['funcionamiento']['porcentaje_ejecucion'])
                ->setCellValue("AE$row", $dependencia['funcionamiento']['saldo_por_comprometer'])
                ->setCellValue("AF$row", $dependencia['funcionamiento']['obligacion_anterior'])
                ->setCellValue("AG$row", $dependencia['funcionamiento']['obligacion'])
                ->setCellValue("AH$row", $dependencia['funcionamiento']['total_obligaciones'])
                ->setCellValue("AI$row", $dependencia['funcionamiento']['saldo_por_obligar'])
                ->setCellValue("AJ$row", $dependencia['funcionamiento']['pagos_anterior'])
                ->setCellValue("AK$row", $dependencia['funcionamiento']['pagos'])
                ->setCellValue("AL$row", $dependencia['funcionamiento']['total_pagos'])
                ->setCellValue("AM$row", $dependencia['funcionamiento']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
                $row++;
    
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos inversión')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", $dependencia['inversion']['inicial'])
                ->setCellValue("E$row", $dependencia['inversion']['adicion_anterior'])
                ->setCellValue("F$row", $dependencia['inversion']['adicion'])
                ->setCellValue("G$row", $dependencia['inversion']['reduccion_anterior'])
                ->setCellValue("H$row", $dependencia['inversion']['reduccion'])
                ->setCellValue("I$row", $dependencia['inversion']['credito_anterior'])
                ->setCellValue("J$row", $dependencia['inversion']['credito'])
                ->setCellValue("K$row", $dependencia['inversion']['contracredito_anterior'])
                ->setCellValue("L$row", $dependencia['inversion']['contracredito'])
                ->setCellValue("M$row", $dependencia['inversion']['definitivo'])
                ->setCellValue("N$row", $dependencia['inversion']['disponibilidad_anterior'])
                ->setCellValue("O$row", $dependencia['inversion']['disponibilidad_liberados_anterior'])
                ->setCellValue("P$row", $dependencia['inversion']['disponibilidad'])
                ->setCellValue("Q$row", $dependencia['inversion']['disponibilidad_liberados'])
                ->setCellValue("R$row", $dependencia['inversion']['total_disponibilidad'])
                ->setCellValue("S$row", $dependencia['inversion']['total_disponibilidad_liberado'])
                ->setCellValue("T$row", $dependencia['inversion']['total_disponibilidad_definitivo'])
                ->setCellValue("U$row", $dependencia['inversion']['porcentaje_apropiado'])
                ->setCellValue("V$row", $dependencia['inversion']['saldo_por_apropiar'])
                ->setCellValue("W$row", $dependencia['inversion']['compromisos_anterior'])
                ->setCellValue("X$row", $dependencia['inversion']['compromisos_liberados_anterior'])
                ->setCellValue("Y$row", $dependencia['inversion']['compromisos'])
                ->setCellValue("Z$row", $dependencia['inversion']['compromisos_liberados'])
                ->setCellValue("AA$row", $dependencia['inversion']['total_compromisos'])
                ->setCellValue("AB$row", $dependencia['inversion']['total_compromisos_liberado'])
                ->setCellValue("AC$row", $dependencia['inversion']['total_compromisos_definitivo'])
                ->setCellValue("AD$row", $dependencia['inversion']['porcentaje_ejecucion'])
                ->setCellValue("AE$row", $dependencia['inversion']['saldo_por_comprometer'])
                ->setCellValue("AF$row", $dependencia['inversion']['obligacion_anterior'])
                ->setCellValue("AG$row", $dependencia['inversion']['obligacion'])
                ->setCellValue("AH$row", $dependencia['inversion']['total_obligaciones'])
                ->setCellValue("AI$row", $dependencia['inversion']['saldo_por_obligar'])
                ->setCellValue("AJ$row", $dependencia['inversion']['pagos_anterior'])
                ->setCellValue("AK$row", $dependencia['inversion']['pagos'])
                ->setCellValue("AL$row", $dependencia['inversion']['total_pagos'])
                ->setCellValue("AM$row", $dependencia['inversion']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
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
                        $meta = $det['meta'] != "" ? "Meta: ".$det['nombre_meta']." - " : "";
                        if(isset($det['bpim'])){
                            $sector =$det['sector'];
                            $programa=$det['programa'];
                            $producto=$det['producto'];
                            $nombre = "$det[tipo_inversion]: $det[nombre]";
                        }
                        $nombre = $nombre." - ".$meta.$fuente;
                        if($det['medio_pago'] == "SSF")$nombre.="/ Sin situación de fondos";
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
                    ->setCellValue("C$row", $det['medio_pago'])
                    ->setCellValue("D$row", $det['inicial'])
                    ->setCellValue("E$row", $det['adicion_anterior'])
                    ->setCellValue("F$row", $det['adicion'])
                    ->setCellValue("G$row", $det['reduccion_anterior'])
                    ->setCellValue("H$row", $det['reduccion'])
                    ->setCellValue("I$row", $det['credito_anterior'])
                    ->setCellValue("J$row", $det['credito'])
                    ->setCellValue("K$row", $det['contracredito_anterior'])
                    ->setCellValue("L$row", $det['contracredito'])
                    ->setCellValue("M$row", $det['definitivo'])
                    ->setCellValue("N$row", $det['disponibilidad_anterior'])
                    ->setCellValue("O$row", $det['disponibilidad_liberados_anterior'])
                    ->setCellValue("P$row", $det['disponibilidad'])
                    ->setCellValue("Q$row", $det['disponibilidad_liberados'])
                    ->setCellValue("R$row", $det['total_disponibilidad'])
                    ->setCellValue("S$row", $det['total_disponibilidad_liberado'])
                    ->setCellValue("T$row", $det['total_disponibilidad_definitivo'])
                    ->setCellValue("U$row", $det['porcentaje_apropiado'])
                    ->setCellValue("V$row", $det['saldo_por_apropiar'])
                    ->setCellValue("W$row", $det['compromisos_anterior'])
                    ->setCellValue("X$row", $det['compromisos_liberados_anterior'])
                    ->setCellValue("Y$row", $det['compromisos'])
                    ->setCellValue("Z$row", $det['compromisos_liberados'])
                    ->setCellValue("AA$row", $det['total_compromisos'])
                    ->setCellValue("AB$row", $det['total_compromisos_liberado'])
                    ->setCellValue("AC$row", $det['total_compromisos_definitivo'])
                    ->setCellValue("AD$row", $det['porcentaje_ejecucion'])
                    ->setCellValue("AE$row", $det['saldo_por_comprometer'])
                    ->setCellValue("AF$row", $det['obligacion_anterior'])
                    ->setCellValue("AG$row", $det['obligacion'])
                    ->setCellValue("AH$row", $det['total_obligaciones'])
                    ->setCellValue("AI$row", $det['saldo_por_obligar'])
                    ->setCellValue("AJ$row", $det['pagos_anterior'])
                    ->setCellValue("AK$row", $det['pagos'])
                    ->setCellValue("AL$row", $det['total_pagos'])
                    ->setCellValue("AM$row", $det['saldo_por_pagar']);
                    $objPHPExcel->getActiveSheet()->getStyle("D$row:AM$row")->getNumberFormat()->setFormatCode($formato);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
                    if($det['tipo']=="C"){
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['white']['hex']);
                        if($resaltar){
                            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['warning']['hex']);
                        }
                    }else{
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:AM$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['gray_light']['hex']);
                    }
                    $row++;
                }
            }
        }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(100);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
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
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
