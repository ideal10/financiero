<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $intTipo = intval($_POST['tipo']);
    $arrData = json_decode($data['data'],true);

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
            ->mergeCells('A4:S4')
            ->setCellValue('A1', $strModulo)
            ->setCellValue('A2', $strTitulo)
            ->setCellValue('A4', "Total general");
        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A3', 'Rubro')
            ->setCellValue('B3', 'Descripción')
            ->setCellValue('C3', 'Fuente')
            ->setCellValue('D3', 'Inicial')
            ->setCellValue('E3', 'Adición')
            ->setCellValue('F3', 'Reducción')
            ->setCellValue('G3', 'Crédito')
            ->setCellValue('H3', 'Contracrédito')
            ->setCellValue('I3', 'Definitivo')
            ->setCellValue('J3', 'Disponibilidad')
            ->setCellValue('K3', 'Compromisos')
            ->setCellValue('L3', '% Compromisos')
            ->setCellValue('M3', 'Obligaciones')
            ->setCellValue('N3', 'Pagos')
            ->setCellValue('O3', '% Pagos')
            ->setCellValue('P3', 'Saldo por disponer')
            ->setCellValue('Q3', 'Saldo por comprometer')
            ->setCellValue('R3', 'Cuentas por pagar')
            ->setCellValue('S3', 'Compromisos por ejecutar');

        $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A1")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('C8C8C8');
        $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A1:A2")
            -> getFont ()
            -> setBold ( true )
            -> setName ( 'Verdana' )
            -> setSize ( 10 )
            -> getColor ()
            -> setRGB ('000000');
        $objPHPExcel-> getActiveSheet ()
            -> getStyle ('A1:A2')
            -> getAlignment ()
            -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
        $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A3:S3")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('99ddff');
        $borders = array(
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                'color' => array('argb' => 'FF000000'),
                )
            ),
        );
        $objPHPExcel-> getActiveSheet ()->getStyle ("A4:S4")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('99ddff');
        $objPHPExcel->getActiveSheet()->getStyle('A1:S1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:S2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:S3')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A3:S3")->getFont()->setBold(true);
        $row = 5;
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
        ->setCellValue("J$row", $arrData['gastos']['total_disponibilidad_definitivo'])
        ->setCellValue("K$row", $arrData['gastos']['total_compromisos_definitivo'])
        ->setCellValue("L$row", $arrData['gastos']['porcentaje_ejecucion'])
        ->setCellValue("M$row", $arrData['gastos']['obligacion'])
        ->setCellValue("N$row", $arrData['gastos']['pagos'])
        ->setCellValue("O$row", $arrData['gastos']['porcentaje_pagos'])
        ->setCellValue("P$row", $arrData['gastos']['saldo_por_apropiar'])
        ->setCellValue("Q$row", $arrData['gastos']['saldo_por_comprometer'])
        ->setCellValue("R$row", $arrData['gastos']['saldo_por_obligar'])
        ->setCellValue("S$row", $arrData['gastos']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
        $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

        $row = 6;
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
        ->setCellValue("J$row", $arrData['funcionamiento']['total_disponibilidad_definitivo'])
        ->setCellValue("K$row", $arrData['funcionamiento']['total_compromisos_definitivo'])
        ->setCellValue("L$row", $arrData['funcionamiento']['porcentaje_ejecucion'])
        ->setCellValue("M$row", $arrData['funcionamiento']['obligacion'])
        ->setCellValue("N$row", $arrData['funcionamiento']['pagos'])
        ->setCellValue("O$row", $arrData['funcionamiento']['porcentaje_pagos'])
        ->setCellValue("P$row", $arrData['funcionamiento']['saldo_por_apropiar'])
        ->setCellValue("Q$row", $arrData['funcionamiento']['saldo_por_comprometer'])
        ->setCellValue("R$row", $arrData['funcionamiento']['saldo_por_obligar'])
        ->setCellValue("S$row", $arrData['funcionamiento']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
        $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

        $row = 7;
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
        ->setCellValue("J$row", $arrData['inversion']['total_disponibilidad_definitivo'])
        ->setCellValue("K$row", $arrData['inversion']['total_compromisos_definitivo'])
        ->setCellValue("L$row", $arrData['inversion']['porcentaje_ejecucion'])
        ->setCellValue("M$row", $arrData['inversion']['obligacion'])
        ->setCellValue("N$row", $arrData['inversion']['pagos'])
        ->setCellValue("O$row", $arrData['inversion']['porcentaje_pagos'])
        ->setCellValue("P$row", $arrData['inversion']['saldo_por_apropiar'])
        ->setCellValue("Q$row", $arrData['inversion']['saldo_por_comprometer'])
        ->setCellValue("R$row", $arrData['inversion']['saldo_por_obligar'])
        ->setCellValue("S$row", $arrData['inversion']['saldo_por_pagar']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
        $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

        $row = 8;
        $arrSecciones = $arrData['datos'];
        $arrFuentes = getFuentesCcpet();
        foreach ($arrSecciones as $seccion) {

            $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:S$row")
            ->setCellValue("A$row", "Sección: $seccion[codigo] - $seccion[nombre]");
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('99ddff');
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
            ->setCellValue("J$row", $seccion['gastos']['total_disponibilidad_definitivo'])
            ->setCellValue("K$row", $seccion['gastos']['total_compromisos_definitivo'])
            ->setCellValue("L$row", $seccion['gastos']['porcentaje_ejecucion'])
            ->setCellValue("M$row", $seccion['gastos']['obligacion'])
            ->setCellValue("N$row", $seccion['gastos']['pagos'])
            ->setCellValue("O$row", $seccion['gastos']['porcentaje_pagos'])
            ->setCellValue("P$row", $seccion['gastos']['saldo_por_apropiar'])
            ->setCellValue("Q$row", $seccion['gastos']['saldo_por_comprometer'])
            ->setCellValue("R$row", $seccion['gastos']['saldo_por_obligar'])
            ->setCellValue("S$row", $seccion['gastos']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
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
            ->setCellValue("J$row", $seccion['funcionamiento']['total_disponibilidad_definitivo'])
            ->setCellValue("K$row", $seccion['funcionamiento']['total_compromisos_definitivo'])
            ->setCellValue("L$row", $seccion['funcionamiento']['porcentaje_ejecucion'])
            ->setCellValue("M$row", $seccion['funcionamiento']['obligacion'])
            ->setCellValue("N$row", $seccion['funcionamiento']['pagos'])
            ->setCellValue("O$row", $seccion['funcionamiento']['porcentaje_pagos'])
            ->setCellValue("P$row", $seccion['funcionamiento']['saldo_por_apropiar'])
            ->setCellValue("Q$row", $seccion['funcionamiento']['saldo_por_comprometer'])
            ->setCellValue("R$row", $seccion['funcionamiento']['saldo_por_obligar'])
            ->setCellValue("S$row", $seccion['funcionamiento']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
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
            ->setCellValue("J$row", $seccion['inversion']['total_disponibilidad_definitivo'])
            ->setCellValue("K$row", $seccion['inversion']['total_compromisos_definitivo'])
            ->setCellValue("L$row", $seccion['inversion']['porcentaje_ejecucion'])
            ->setCellValue("M$row", $seccion['inversion']['obligacion'])
            ->setCellValue("N$row", $seccion['inversion']['pagos'])
            ->setCellValue("O$row", $seccion['inversion']['porcentaje_pagos'])
            ->setCellValue("P$row", $seccion['inversion']['saldo_por_apropiar'])
            ->setCellValue("Q$row", $seccion['inversion']['saldo_por_comprometer'])
            ->setCellValue("R$row", $seccion['inversion']['saldo_por_obligar'])
            ->setCellValue("S$row", $seccion['inversion']['saldo_por_pagar']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
            $objPHPExcel->getActiveSheet()->getStyle("D$row:S$row")->getNumberFormat()->setFormatCode($formato);

            $row++;

            $dependencias = $seccion['dependencias'];
            foreach($dependencias as $dependencia){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:S$row")
                ->setCellValue("A$row", "Dependencia: $dependencia[codigo] - $dependencia[nombre]");
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('99ddff');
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
                ->setCellValue("J$row", $dependencia['gastos']['total_disponibilidad_definitivo'])
                ->setCellValue("K$row", $dependencia['gastos']['total_compromisos_definitivo'])
                ->setCellValue("L$row", $dependencia['gastos']['porcentaje_ejecucion'])
                ->setCellValue("M$row", $dependencia['gastos']['obligacion'])
                ->setCellValue("N$row", $dependencia['gastos']['pagos'])
                ->setCellValue("O$row", $dependencia['gastos']['porcentaje_pagos'])
                ->setCellValue("P$row", $dependencia['gastos']['saldo_por_apropiar'])
                ->setCellValue("Q$row", $dependencia['gastos']['saldo_por_comprometer'])
                ->setCellValue("R$row", $dependencia['gastos']['saldo_por_obligar'])
                ->setCellValue("S$row", $dependencia['gastos']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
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
                ->setCellValue("J$row", $dependencia['funcionamiento']['total_disponibilidad_definitivo'])
                ->setCellValue("K$row", $dependencia['funcionamiento']['total_compromisos_definitivo'])
                ->setCellValue("L$row", $dependencia['funcionamiento']['porcentaje_ejecucion'])
                ->setCellValue("M$row", $dependencia['funcionamiento']['obligacion'])
                ->setCellValue("N$row", $dependencia['funcionamiento']['pagos'])
                ->setCellValue("O$row", $dependencia['funcionamiento']['porcentaje_pagos'])
                ->setCellValue("P$row", $dependencia['funcionamiento']['saldo_por_apropiar'])
                ->setCellValue("Q$row", $dependencia['funcionamiento']['saldo_por_comprometer'])
                ->setCellValue("R$row", $dependencia['funcionamiento']['saldo_por_obligar'])
                ->setCellValue("S$row", $dependencia['funcionamiento']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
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
                ->setCellValue("J$row", $dependencia['inversion']['total_disponibilidad_definitivo'])
                ->setCellValue("K$row", $dependencia['inversion']['total_compromisos_definitivo'])
                ->setCellValue("L$row", $dependencia['inversion']['porcentaje_ejecucion'])
                ->setCellValue("M$row", $dependencia['inversion']['obligacion'])
                ->setCellValue("N$row", $dependencia['inversion']['pagos'])
                ->setCellValue("O$row", $dependencia['inversion']['porcentaje_pagos'])
                ->setCellValue("P$row", $dependencia['inversion']['saldo_por_apropiar'])
                ->setCellValue("Q$row", $dependencia['inversion']['saldo_por_comprometer'])
                ->setCellValue("R$row", $dependencia['inversion']['saldo_por_obligar'])
                ->setCellValue("S$row", $dependencia['inversion']['saldo_por_pagar']);
                $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('dbeafe');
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
                        $det['obligacion'],
                        $det['pagos'],
                        $det['saldo_por_apropiar']
                    );
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue("A$row", $det['rubro'])
                    ->setCellValue("B$row", $nombre)
                    ->setCellValue("C$row", $fuente)
                    ->setCellValue("D$row", $det['inicial'])
                    ->setCellValue("E$row", $det['total_adicion'])
                    ->setCellValue("F$row", $det['total_reduccion'])
                    ->setCellValue("G$row", $det['total_credito'])
                    ->setCellValue("H$row", $dependencia['inversion']['total_contracredito'])
                    ->setCellValue("I$row", $det['definitivo'])
                    ->setCellValue("J$row", $det['total_disponibilidad_definitivo'])
                    ->setCellValue("K$row", $det['total_compromisos_definitivo'])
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
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('ffffff');
                        if($resaltar){
                            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('f8ba00');
                        }
                    }else{
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:S$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ('eeeeee');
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
