<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = json_decode($_POST['data'],true);
    $arrDet = $arrData['datos'];
    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:AM')->applyFromArray(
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
        ->mergeCells('A1:AM1')
        ->mergeCells('A2:AM2')
        ->mergeCells('A4:AM4')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo)
        ->setCellValue('A4', "Total general");
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Rubro')
        ->setCellValue('B3', 'Descripción')
        ->setCellValue('C3', 'Fuente')
        ->setCellValue('D3', 'Situación')
        ->setCellValue('E3', 'Inicial')
        ->setCellValue('F3', 'Adición anterior')
        ->setCellValue('G3', 'Adición actual')
        ->setCellValue('H3', 'Reducción anterior')
        ->setCellValue('I3', 'Reducción actual')
        ->setCellValue('J3', 'Crédito anterior')
        ->setCellValue('K3', 'Crédito actual')
        ->setCellValue('L3', 'Contracrédito anterior')
        ->setCellValue('M3', 'Contracrédito actual')
        ->setCellValue('N3', 'Definitivo')
        ->setCellValue('O3', 'Disponibilidad anterior')
        ->setCellValue('P3', 'Disponibilidad liberada anterior')
        ->setCellValue('Q3', 'Disponibilidad actual')
        ->setCellValue('R3', 'Disponibilidad liberada actual')
        ->setCellValue('S3', 'Disponibilidad total')
        ->setCellValue('T3', 'Disponibilidad liberada total')
        ->setCellValue('U3', 'Disponibilidad definitiva')
        ->setCellValue('V3', '% disponibilidad')
        ->setCellValue('W3', 'Saldo por disponer')
        ->setCellValue('X3', 'Compromisos anterior')
        ->setCellValue('Y3', 'Compromisos liberados anterior')
        ->setCellValue('Z3', 'Compromisos actual')
        ->setCellValue('AA3', 'Compromisos liberados actual')
        ->setCellValue('AB3', 'Compromisos total')
        ->setCellValue('AC3', 'Compromisos liberados total')
        ->setCellValue('AD3', 'Compromisos definitiva')
        ->setCellValue('AE3', '%  compromisos')
        ->setCellValue('AF3', 'Saldo por comprometer')
        ->setCellValue('AG3', 'Obligaciones anteriores')
        ->setCellValue('AH3', 'Obligaciones actuales')
        ->setCellValue('AI3', 'Saldo compromisos por obligar')
        ->setCellValue('AJ3', 'Pagos anteriores')
        ->setCellValue('AK3', 'Pagos actuales')
        ->setCellValue('AL3', 'Pagos totales')
        ->setCellValue('AM3', 'Saldo obligaciones');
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
        -> getStyle ("A3:AM3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:AM1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:AM2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:AM3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:AM3")->getFont()->setBold(true);
    $row = 5;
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
    ->setCellValue("AI$row", $arrData['gastos']['saldo_por_obligar'])
    ->setCellValue("AJ$row", $arrData['gastos']['pagos_anterior'])
    ->setCellValue("AK$row", $arrData['gastos']['pagos'])
    ->setCellValue("AL$row", $arrData['gastos']['pagos'])
    ->setCellValue("AM$row", $arrData['gastos']['saldo']);
    $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);

    $row = 6;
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
    ->setCellValue("AI$row", $arrData['funcionamiento']['saldo_por_obligar'])
    ->setCellValue("AJ$row", $arrData['funcionamiento']['pagos_anterior'])
    ->setCellValue("AK$row", $arrData['funcionamiento']['pagos'])
    ->setCellValue("AL$row", $arrData['funcionamiento']['pagos'])
    ->setCellValue("AM$row", $arrData['funcionamiento']['saldo']);
    $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);

    $row = 7;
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
    ->setCellValue("AI$row", $arrData['inversion']['saldo_por_obligar'])
    ->setCellValue("AJ$row", $arrData['inversion']['pagos_anterior'])
    ->setCellValue("AK$row", $arrData['inversion']['pagos'])
    ->setCellValue("AL$row", $arrData['inversion']['pagos'])
    ->setCellValue("AM$row", $arrData['inversion']['saldo']);
    $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
    $row = 8;
    //dep($arrData);exit;
    foreach ($arrData as $data) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", 'Rubro')
        ->setCellValue("B$row", 'Descripción')
        ->setCellValue("C$row", 'Fuente')
        ->setCellValue("D$row", 'Situación')
        ->setCellValue("E$row", 'Inicial')
        ->setCellValue("F$row", 'Adición anterior')
        ->setCellValue("G$row", 'Adición actual')
        ->setCellValue("H$row", 'Reducción anterior')
        ->setCellValue("I$row", 'Reducción actual')
        ->setCellValue("J$row", 'Crédito anterior')
        ->setCellValue("K$row", 'Crédito actual')
        ->setCellValue("L$row", 'Contracrédito anterior')
        ->setCellValue("M$row", 'Contracrédito actual')
        ->setCellValue("N$row", 'Definitivo')
        ->setCellValue("O$row", 'Disponibilidad anterior')
        ->setCellValue("P$row", 'Disponibilidad liberada anterior')
        ->setCellValue("Q$row", 'Disponibilidad actual')
        ->setCellValue("R$row", 'Disponibilidad liberada actual')
        ->setCellValue("S$row", 'Disponibilidad total')
        ->setCellValue("T$row", 'Disponibilidad liberada total')
        ->setCellValue("U$row", 'Disponibilidad definitiva')
        ->setCellValue("V$row", '% disponibilidad')
        ->setCellValue("W$row", 'Saldo por disponer')
        ->setCellValue("X$row", 'Compromisos anterior')
        ->setCellValue("Y$row", 'Compromisos liberados anterior')
        ->setCellValue("Z$row", 'Compromisos actual')
        ->setCellValue("AA$row", 'Compromisos liberados actual')
        ->setCellValue("AB$row", 'Compromisos total')
        ->setCellValue("AC$row", 'Compromisos liberados total')
        ->setCellValue("AD$row", 'Compromisos definitiva')
        ->setCellValue("AE$row", '%  compromisos en ejecución')
        ->setCellValue("AF$row", 'Saldo por comprometer')
        ->setCellValue("AG$row", 'Obligaciones anteriores')
        ->setCellValue("AH$row", 'Obligaciones actuales')
        ->setCellValue("AI$row", 'Saldo compromisos por obligar')
        ->setCellValue("AJ$row", 'Pagos anteriores')
        ->setCellValue("AK$row", 'Pagos actuales')
        ->setCellValue("AL$row", 'Pagos totales')
        ->setCellValue("AM$row", 'Saldo obligaciones');
        $objPHPExcel->getActiveSheet()->getStyle("A$row:AM$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strNombreArchivo.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
