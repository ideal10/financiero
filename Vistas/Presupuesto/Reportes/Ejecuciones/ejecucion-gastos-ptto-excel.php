<?php
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = json_decode($_POST['datos'],true);
    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:H')->applyFromArray(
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
        ->mergeCells('A1:H1')
        ->mergeCells('A2:H2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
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
        ->setCellValue('AE3', '%  compromisos en ejecución')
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
        -> getStyle ("A3:H3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:H3")->getFont()->setBold(true);
    $row = 4;
    foreach ($arrData as $data) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $data['id_recaudo'])
        ->setCellValue ("B$row", $data['placa'])
        ->setCellValue ("C$row", $data['tercero'])
        ->setCellValue ("D$row", $data['nombre'])
        ->setCellValue ("E$row", $data['concepto'])
        ->setCellValue ("F$row", $data['fecha'])
        ->setCellValue ("G$row", $data['valortotal'])
        ->setCellValue ("H$row", getEstado($data['estado'])['nombre']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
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
