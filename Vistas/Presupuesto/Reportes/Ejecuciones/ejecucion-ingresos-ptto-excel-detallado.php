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
    $strTipos = "Ingresos";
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

        $objPHPExcel->getActiveSheet()->getStyle('A:M')->applyFromArray(
            array(
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                )
            )
        );
        
        $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells('A1:M1')
            ->mergeCells('A2:M2')
            ->mergeCells('A11:M11')
            ->mergeCells('B3:M3')
            ->mergeCells('B4:M4')
            ->mergeCells('B5:M5')
            ->mergeCells('B6:M6')
            ->mergeCells('B7:M7')
            ->mergeCells('B8:M8')
            ->mergeCells('B9:M9')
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
            ->setCellValue('E10', 'Adición anterior')
            ->setCellValue('F10', 'Adición actual')
            ->setCellValue('G10', 'Reducción anterior')
            ->setCellValue('H10', 'Reducción actual')
            ->setCellValue('I10', 'Definitivo')
            ->setCellValue('J10', 'Recaudo anterior')
            ->setCellValue('K10', 'Recaudo actual')
            ->setCellValue('L10', 'Saldo por recaudar')
            ->setCellValue('M10', 'En ejecución %')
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
        $objPHPExcel-> getActiveSheet ()->getStyle ("A10:M10")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A11:M11")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle('A1:M1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:M2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:M3')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A4:M4')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A5:M5')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A6:M6')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A7:M7')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A8:M8')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A9:M9')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A10:M10')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A11:M11')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A12:M12')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A7")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A8")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A9")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("A10:M10")->getFont()->setBold(true);
        $row = 12;
        $formato = "#,##0.00";
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", '')
        ->setCellValue("B$row", 'Total ingresos')
        ->setCellValue("C$row", '')
        ->setCellValue("D$row", $arrData['resumen']['inicial'])
        ->setCellValue("F$row", $arrData['resumen']['adicion_anterior'])
        ->setCellValue("E$row", $arrData['resumen']['adicion'])
        ->setCellValue("H$row", $arrData['resumen']['reduccion_anterior'])
        ->setCellValue("G$row", $arrData['resumen']['reduccion'])
        ->setCellValue("I$row", $arrData['resumen']['definitivo'])
        ->setCellValue("K$row", $arrData['resumen']['recaudo_anterior'])
        ->setCellValue("J$row", $arrData['resumen']['recaudo'])
        ->setCellValue("L$row", $arrData['resumen']['saldo'])
        ->setCellValue("M$row", $arrData['resumen']['porcentaje_ejecucion']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->applyFromArray($borders);
        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
        $objPHPExcel->getActiveSheet()->getStyle("D$row:M$row")->getNumberFormat()->setFormatCode($formato);

        $row = 13;
        $arrSecciones = $arrData['datos'];
        $arrFuentes = getFuentesCcpet();
        foreach ($arrSecciones as $seccion) {

            $objPHPExcel->setActiveSheetIndex(0)
            ->mergeCells("A$row:J$row")
            ->setCellValue("A$row", "Sección: $seccion[codigo] - $seccion[nombre]");
            $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
            $row++;

            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", '')
            ->setCellValue("B$row", 'Total ingresos')
            ->setCellValue("C$row", '')
            ->setCellValue("D$row", $seccion['resumen']['inicial'])
            ->setCellValue("E$row", $seccion['resumen']['adicion_anterior'])
            ->setCellValue("F$row", $seccion['resumen']['adicion'])
            ->setCellValue("G$row", $seccion['resumen']['reduccion_anterior'])
            ->setCellValue("H$row", $seccion['resumen']['reduccion'])
            ->setCellValue("I$row", $seccion['resumen']['definitivo'])
            ->setCellValue("J$row", $seccion['resumen']['recaudo_anterior'])
            ->setCellValue("K$row", $seccion['resumen']['recaudo'])
            ->setCellValue("L$row", $seccion['resumen']['saldo'])
            ->setCellValue("M$row", $seccion['resumen']['porcentaje_ejecucion']);
            $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->applyFromArray($borders);
            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
            $objPHPExcel->getActiveSheet()->getStyle("D$row:M$row")->getNumberFormat()->setFormatCode($formato);

            $row++;

            $dependencias = $seccion['dependencias'];
            foreach($dependencias as $dependencia){
                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells("A$row:M$row")
                ->setCellValue("A$row", "Dependencia: $dependencia[codigo] - $dependencia[nombre]");
                $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_water']['hex']);
                $row++;

                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", '')
                ->setCellValue("B$row", 'Total ingresos')
                ->setCellValue("C$row", '')
                ->setCellValue("D$row", $dependencia['resumen']['inicial'])
                ->setCellValue("E$row", $dependencia['resumen']['adicion_anterior'])
                ->setCellValue("F$row", $dependencia['resumen']['adicion'])
                ->setCellValue("G$row", $dependencia['resumen']['reduccion_anterior'])
                ->setCellValue("H$row", $dependencia['resumen']['reduccion'])
                ->setCellValue("I$row", $dependencia['resumen']['definitivo'])
                ->setCellValue("J$row", $dependencia['resumen']['recaudo_anterior'])
                ->setCellValue("K$row", $dependencia['resumen']['recaudo'])
                ->setCellValue("L$row", $dependencia['resumen']['saldo'])
                ->setCellValue("M$row", $dependencia['resumen']['porcentaje_ejecucion']);

                $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->applyFromArray($borders);
                $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['blue_light']['hex']);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:M$row")->getNumberFormat()->setFormatCode($formato);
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
                        $fuente = array_values(array_filter(is_array($arrFuentes ?? null) ? $arrFuentes : [],function($e)use($det){return $det['fuente'] ==$e['codigo'];}))[0];
                        $fuente = $fuente['codigo']." - ".$fuente['nombre'];
                    }
                    $resaltar = $data['objeto']->validarPresupuesto($det['definitivo']);
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue("A$row", $det['rubro'])
                    ->setCellValue("B$row", $nombre)
                    ->setCellValue("C$row", $fuente)
                    ->setCellValue("D$row", $det['inicial'])
                    ->setCellValue("E$row", $det['adicion_anterior'])
                    ->setCellValue("F$row", $det['adicion'])
                    ->setCellValue("G$row", $det['reduccion_anterior'])
                    ->setCellValue("H$row", $det['reduccion'])
                    ->setCellValue("I$row", $det['definitivo'])
                    ->setCellValue("J$row", $det['recaudo_anterior'])
                    ->setCellValue("K$row", $det['recaudo'])
                    ->setCellValue("L$row", $det['saldo'])
                    ->setCellValue("M$row", $det['porcentaje_ejecucion']);

                $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle("D$row:M$row")->getNumberFormat()->setFormatCode($formato);
                    if($det['tipo']=="C"){
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['white']['hex']);
                        if($resaltar){
                            $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['warning']['hex']);
                        }
                    }else{
                        $objPHPExcel-> getActiveSheet ()->getStyle ("A$row:M$row")->getFill ()->setFillType(PHPExcel_Style_Fill :: FILL_SOLID)->getStartColor ()->setRGB ($colores['gray_light']['hex']);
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

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
