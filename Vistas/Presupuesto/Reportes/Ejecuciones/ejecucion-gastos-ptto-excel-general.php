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

        $objPHPExcel->getActiveSheet()->getStyle('A:S')->applyFromArray(
            array(
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                )
            )
        );
        
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells('A1:S1')
            ->mergeCells('A2:S2')
            ->mergeCells('A11:S11')
            ->mergeCells('B3:S3')
            ->mergeCells('B4:S4')
            ->mergeCells('B5:S5')
            ->mergeCells('B6:S6')
            ->mergeCells('B7:S7')
            ->mergeCells('B8:S8')
            ->mergeCells('B9:S9')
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
            ->setCellValue('D10', 'Inicial')
            ->setCellValue('E10', 'Adición')
            ->setCellValue('F10', 'Reducción')
            ->setCellValue('G10', 'Crédito')
            ->setCellValue('H10', 'Contracrédito')
            ->setCellValue('I10', 'Definitivo')
            ->setCellValue('J10', 'Disponibilidad')
            ->setCellValue('K10', 'Compromisos')
            ->setCellValue('L10', '% Compromisos')
            ->setCellValue('M10', 'Obligaciones')
            ->setCellValue('N10', 'Pagos')
            ->setCellValue('O10', '% Pagos')
            ->setCellValue('P10', 'Saldo por disponer')
            ->setCellValue('Q10', 'Saldo por comprometer')
            ->setCellValue('R10', 'Cuentas por pagar')
            ->setCellValue('S10', 'Compromisos por ejecutar')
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
        $objPHPExcel-> getActiveSheet ()->getStyle ("A10:S10")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A11:S11")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle('A1:S1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:S2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:S3')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A4:S4')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A5:S5')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A6:S6')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A7:S7')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A8:S8')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A9:S9')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A10:S10')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A11:S11')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A12:S12')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A7")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A8")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A9")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A10:S10")->getFont()->setBold(true);
        $row = 12;
        $formato = "#,##0.00";
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", $arrData['gastos']['inicial'])
        ->setCellValue("E$row", $arrData['gastos']['total_adicion'])
        ->setCellValue("F$row", $arrData['gastos']['total_reduccion'])
        ->setCellValue("G$row", $arrData['gastos']['total_credito'])
        ->setCellValue("H$row", $arrData['gastos']['total_contracredito'])
        ->setCellValue("I$row", $arrData['gastos']['definitivo'])
        ->setCellValue("J$row", $arrData['gastos']['disponibilidad_actual'])
        ->setCellValue("K$row", $arrData['gastos']['compromisos_actual'])
        ->setCellValue("L$row", $arrData['gastos']['porcentaje_ejecucion'])
        ->setCellValue("M$row", $arrData['gastos']['obligacion'])
        ->setCellValue("N$row", $arrData['gastos']['pagos'])
        ->setCellValue("O$row", $arrData['gastos']['porcentaje_pagos'])
        ->setCellValue("P$row", $arrData['gastos']['saldo_por_apropiar'])
        ->setCellValue("Q$row", $arrData['gastos']['saldo_por_comprometer'])
        ->setCellValue("R$row", $arrData['gastos']['saldo_por_obligar'])
        ->setCellValue("S$row", $arrData['gastos']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

        $row = 13;
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos funcionamiento')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", $arrData['funcionamiento']['inicial'])
        ->setCellValue("E$row", $arrData['funcionamiento']['total_adicion'])
        ->setCellValue("F$row", $arrData['funcionamiento']['total_reduccion'])
        ->setCellValue("G$row", $arrData['funcionamiento']['total_credito'])
        ->setCellValue("H$row", $arrData['funcionamiento']['total_contracredito'])
        ->setCellValue("I$row", $arrData['funcionamiento']['definitivo'])
        ->setCellValue("J$row", $arrData['funcionamiento']['disponibilidad_actual'])
        ->setCellValue("K$row", $arrData['funcionamiento']['compromisos_actual'])
        ->setCellValue("L$row", $arrData['funcionamiento']['porcentaje_ejecucion'])
        ->setCellValue("M$row", $arrData['funcionamiento']['obligacion'])
        ->setCellValue("N$row", $arrData['funcionamiento']['pagos'])
        ->setCellValue("O$row", $arrData['funcionamiento']['porcentaje_pagos'])
        ->setCellValue("P$row", $arrData['funcionamiento']['saldo_por_apropiar'])
        ->setCellValue("Q$row", $arrData['funcionamiento']['saldo_por_comprometer'])
        ->setCellValue("R$row", $arrData['funcionamiento']['saldo_por_obligar'])
        ->setCellValue("S$row", $arrData['funcionamiento']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

        $row = 14;
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total gastos inversión')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", $arrData['inversion']['inicial'])
        ->setCellValue("E$row", $arrData['inversion']['total_adicion'])
        ->setCellValue("F$row", $arrData['inversion']['total_reduccion'])
        ->setCellValue("G$row", $arrData['inversion']['total_credito'])
        ->setCellValue("H$row", $arrData['inversion']['total_contracredito'])
        ->setCellValue("I$row", $arrData['inversion']['definitivo'])
        ->setCellValue("J$row", $arrData['inversion']['disponibilidad_actual'])
        ->setCellValue("K$row", $arrData['inversion']['compromisos_actual'])
        ->setCellValue("L$row", $arrData['inversion']['porcentaje_ejecucion'])
        ->setCellValue("M$row", $arrData['inversion']['obligacion'])
        ->setCellValue("N$row", $arrData['inversion']['pagos'])
        ->setCellValue("O$row", $arrData['inversion']['porcentaje_pagos'])
        ->setCellValue("P$row", $arrData['inversion']['saldo_por_apropiar'])
        ->setCellValue("Q$row", $arrData['inversion']['saldo_por_comprometer'])
        ->setCellValue("R$row", $arrData['inversion']['saldo_por_obligar'])
        ->setCellValue("S$row", $arrData['inversion']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

        $row = 15;
        $arrSecciones = $arrData['datos'];
        $arrFuentes = getFuentesCcpet();
        foreach ($arrSecciones as $seccion) {

            $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:S$row")
            ->setCellValue("A$row", "Sección: $seccion[codigo] - $seccion[nombre]");
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
            $row++;

            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", $seccion['gastos']['inicial'])
            ->setCellValue("E$row", $seccion['gastos']['total_adicion'])
            ->setCellValue("F$row", $seccion['gastos']['total_reduccion'])
            ->setCellValue("G$row", $seccion['gastos']['total_credito'])
            ->setCellValue("H$row", $seccion['gastos']['total_contracredito'])
            ->setCellValue("I$row", $seccion['gastos']['definitivo'])
            ->setCellValue("J$row", $seccion['gastos']['disponibilidad_actual'])
            ->setCellValue("K$row", $seccion['gastos']['compromisos_actual'])
            ->setCellValue("L$row", $seccion['gastos']['porcentaje_ejecucion'])
            ->setCellValue("M$row", $seccion['gastos']['obligacion'])
            ->setCellValue("N$row", $seccion['gastos']['pagos'])
            ->setCellValue("O$row", $seccion['gastos']['porcentaje_pagos'])
            ->setCellValue("P$row", $seccion['gastos']['saldo_por_apropiar'])
            ->setCellValue("Q$row", $seccion['gastos']['saldo_por_comprometer'])
            ->setCellValue("R$row", $seccion['gastos']['saldo_por_obligar'])
            ->setCellValue("S$row", $seccion['gastos']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

            $row++;
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos funcionamiento')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", $seccion['funcionamiento']['inicial'])
            ->setCellValue("E$row", $seccion['funcionamiento']['total_adicion'])
            ->setCellValue("F$row", $seccion['funcionamiento']['total_reduccion'])
            ->setCellValue("G$row", $seccion['funcionamiento']['total_credito'])
            ->setCellValue("H$row", $seccion['funcionamiento']['total_contracredito'])
            ->setCellValue("I$row", $seccion['funcionamiento']['definitivo'])
            ->setCellValue("J$row", $seccion['funcionamiento']['disponibilidad_actual'])
            ->setCellValue("K$row", $seccion['funcionamiento']['compromisos_actual'])
            ->setCellValue("L$row", $seccion['funcionamiento']['porcentaje_ejecucion'])
            ->setCellValue("M$row", $seccion['funcionamiento']['obligacion'])
            ->setCellValue("N$row", $seccion['funcionamiento']['pagos'])
            ->setCellValue("O$row", $seccion['funcionamiento']['porcentaje_pagos'])
            ->setCellValue("P$row", $seccion['funcionamiento']['saldo_por_apropiar'])
            ->setCellValue("Q$row", $seccion['funcionamiento']['saldo_por_comprometer'])
            ->setCellValue("R$row", $seccion['funcionamiento']['saldo_por_obligar'])
            ->setCellValue("S$row", $seccion['funcionamiento']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);
            
            $row++;
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total gastos inversion')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", $seccion['inversion']['inicial'])
            ->setCellValue("E$row", $seccion['inversion']['total_adicion'])
            ->setCellValue("F$row", $seccion['inversion']['total_reduccion'])
            ->setCellValue("G$row", $seccion['inversion']['total_credito'])
            ->setCellValue("H$row", $seccion['inversion']['total_contracredito'])
            ->setCellValue("I$row", $seccion['inversion']['definitivo'])
            ->setCellValue("J$row", $seccion['inversion']['disponibilidad_actual'])
            ->setCellValue("K$row", $seccion['inversion']['compromisos_actual'])
            ->setCellValue("L$row", $seccion['inversion']['porcentaje_ejecucion'])
            ->setCellValue("M$row", $seccion['inversion']['obligacion'])
            ->setCellValue("N$row", $seccion['inversion']['pagos'])
            ->setCellValue("O$row", $seccion['inversion']['porcentaje_pagos'])
            ->setCellValue("P$row", $seccion['inversion']['saldo_por_apropiar'])
            ->setCellValue("Q$row", $seccion['inversion']['saldo_por_comprometer'])
            ->setCellValue("R$row", $seccion['inversion']['saldo_por_obligar'])
            ->setCellValue("S$row", $seccion['inversion']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

            $row++;

            $dependencias = $seccion['dependencias'];
            foreach($dependencias as $dependencia){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:S$row")
                ->setCellValue("A$row", "Dependencia: $dependencia[codigo] - $dependencia[nombre]");
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
                $row++;

                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", $dependencia['gastos']['inicial'])
                ->setCellValue("E$row", $dependencia['gastos']['total_adicion'])
                ->setCellValue("F$row", $dependencia['gastos']['total_reduccion'])
                ->setCellValue("G$row", $dependencia['gastos']['total_credito'])
                ->setCellValue("H$row", $dependencia['gastos']['total_contracredito'])
                ->setCellValue("I$row", $dependencia['gastos']['definitivo'])
                ->setCellValue("J$row", $dependencia['gastos']['disponibilidad_actual'])
                ->setCellValue("K$row", $dependencia['gastos']['compromisos_actual'])
                ->setCellValue("L$row", $dependencia['gastos']['porcentaje_ejecucion'])
                ->setCellValue("M$row", $dependencia['gastos']['obligacion'])
                ->setCellValue("N$row", $dependencia['gastos']['pagos'])
                ->setCellValue("O$row", $dependencia['gastos']['porcentaje_pagos'])
                ->setCellValue("P$row", $dependencia['gastos']['saldo_por_apropiar'])
                ->setCellValue("Q$row", $dependencia['gastos']['saldo_por_comprometer'])
                ->setCellValue("R$row", $dependencia['gastos']['saldo_por_obligar'])
                ->setCellValue("S$row", $dependencia['gastos']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);
                $row++;

                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos funcionamiento')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", $dependencia['funcionamiento']['inicial'])
                ->setCellValue("E$row", $dependencia['funcionamiento']['total_adicion'])
                ->setCellValue("F$row", $dependencia['funcionamiento']['total_reduccion'])
                ->setCellValue("G$row", $dependencia['funcionamiento']['total_credito'])
                ->setCellValue("H$row", $dependencia['funcionamiento']['total_contracredito'])
                ->setCellValue("I$row", $dependencia['funcionamiento']['definitivo'])
                ->setCellValue("J$row", $dependencia['funcionamiento']['disponibilidad_actual'])
                ->setCellValue("K$row", $dependencia['funcionamiento']['compromisos_actual'])
                ->setCellValue("L$row", $dependencia['funcionamiento']['porcentaje_ejecucion'])
                ->setCellValue("M$row", $dependencia['funcionamiento']['obligacion'])
                ->setCellValue("N$row", $dependencia['funcionamiento']['pagos'])
                ->setCellValue("O$row", $dependencia['funcionamiento']['porcentaje_pagos'])
                ->setCellValue("P$row", $dependencia['funcionamiento']['saldo_por_apropiar'])
                ->setCellValue("Q$row", $dependencia['funcionamiento']['saldo_por_comprometer'])
                ->setCellValue("R$row", $dependencia['funcionamiento']['saldo_por_obligar'])
                ->setCellValue("S$row", $dependencia['funcionamiento']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);
                $row++;

                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total gastos inversion')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", $dependencia['inversion']['inicial'])
                ->setCellValue("E$row", $dependencia['inversion']['total_adicion'])
                ->setCellValue("F$row", $dependencia['inversion']['total_reduccion'])
                ->setCellValue("G$row", $dependencia['inversion']['total_credito'])
                ->setCellValue("H$row", $dependencia['inversion']['total_contracredito'])
                ->setCellValue("I$row", $dependencia['inversion']['definitivo'])
                ->setCellValue("J$row", $dependencia['inversion']['disponibilidad_actual'])
                ->setCellValue("K$row", $dependencia['inversion']['compromisos_actual'])
                ->setCellValue("L$row", $dependencia['inversion']['porcentaje_ejecucion'])
                ->setCellValue("M$row", $dependencia['inversion']['obligacion'])
                ->setCellValue("N$row", $dependencia['inversion']['pagos'])
                ->setCellValue("O$row", $dependencia['inversion']['porcentaje_pagos'])
                ->setCellValue("P$row", $dependencia['inversion']['saldo_por_apropiar'])
                ->setCellValue("Q$row", $dependencia['inversion']['saldo_por_comprometer'])
                ->setCellValue("R$row", $dependencia['inversion']['saldo_por_obligar'])
                ->setCellValue("S$row", $dependencia['inversion']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);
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
                    ->setCellValue("D$row", $det['inicial'])
                    ->setCellValue("E$row", $det['total_adicion'])
                    ->setCellValue("F$row", $det['total_reduccion'])
                    ->setCellValue("G$row", $det['total_credito'])
                    ->setCellValue("H$row", $det['total_contracredito'])
                    ->setCellValue("I$row", $det['definitivo'])
                    ->setCellValue("J$row", $det['disponibilidad_actual'])
                    ->setCellValue("K$row", $det['compromisos_actual'])
                    ->setCellValue("L$row", $det['porcentaje_ejecucion'])
                    ->setCellValue("M$row", $det['obligacion'])
                    ->setCellValue("N$row", $det['pagos'])
                    ->setCellValue("O$row", $det['porcentaje_pagos'])
                    ->setCellValue("P$row", $det['saldo_por_apropiar'])
                    ->setCellValue("Q$row", $det['saldo_por_comprometer'])
                    ->setCellValue("R$row", $det['saldo_por_obligar'])
                    ->setCellValue("S$row", $det['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);
                    if($det['tipo']=="C"){
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['white']['hex']);
                        if($resaltar){
                            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['warning']['hex']);
                        }
                    }else{
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['gray_light']['hex']);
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
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
