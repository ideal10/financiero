<?php
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $con = new Mysql();     
    $strFileName = $data['nombre_archivo'];
    $infoReporte = json_decode($data['data'], true);
    $strTitulo = "{$data['titulo_pagina']} Periodo: {$infoReporte['fecha_inicial']} al {$infoReporte['fecha_final']} ";
    
    $strModulo = "{$data['modulo']}";
    

    $arrColores = getColores();

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:Q')->applyFromArray(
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
        ->setCellValue('A1', 'NIT del contratista (Si se digita uno que exista obvie los demás datos del contratista)')
        ->setCellValue('B1', 'Tipo del contratista ')
        ->setCellValue('C1', 'Nombre del contratista')
        ->setCellValue('D1', 'Dirección del contratista')
        ->setCellValue('E1', 'Teléfono del contratista')
        ->setCellValue('F1', 'Email del contratista')
        ->setCellValue('G1', 'Municipio del contratista (Código DANE)')
        ->setCellValue('H1', 'Tipo de contrato (Alguna de las opciones numéricas de abajo)')
        ->setCellValue('I1', 'Fecha de la firma del contrato (Formato YYYY-MM-DD)')
        ->setCellValue('J1', 'Número de contrato SECOP')
        ->setCellValue('K1', 'Valor antes de IVA (Con separador decimal ,)')
        ->setCellValue('L1', 'Municipio Origen del Contrato (Código DANE de un municipio del Meta)')
        ->setCellValue('M1', 'Clasificación del contrato (Alguna de las opciones numéricas de abajo)')
        ->setCellValue('N1', 'Fecha Inicio contrato')
        ->setCellValue('O1', 'Fecha Fin contrato')
        ->setCellValue('P1', 'Contratación')
        ->setCellValue('Q1', 'Objeto');
    
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:Q1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($arrColores['primary']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:Q1")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ($arrColores['white']['hex']);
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:K1')->applyFromArray($borders);

    $row = 2;
    foreach ($infoReporte['info_reporte'] as $item) {
        $fechaTimestamp = strtotime($item['fecha']);
        $fechaExcel = PHPExcel_Shared_Date::PHPToExcel($fechaTimestamp);
       /*  $valorNumerico = (float) str_replace(['$', ',', ' '], '', $item['valor']); */
        $valorNumerico = (int) floor(
            (float) str_replace(['$', ' ', ','], ['', '', '.'], $item['valor'])
        );
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $item['tercero'])
        ->setCellValue("B$row", $item['tipo_persona'])
        ->setCellValue("C$row", $item['nombre_contratista'])
        ->setCellValue("D$row", $item['direccion_contratista'])
        ->setCellValue("E$row", $item['telefono_contratista'])
        ->setCellValue("F$row", $item['email_contratista'])
        ->setCellValue("G$row", $item['municipo_contratista'])
        ->setCellValue("H$row", $item['Tipo_Contrato'])
        ->setCellValue("I$row", $item['fecha'])
        ->setCellValue("J$row", $item['secop_codigo'])
        ->setCellValue("K$row", $valorNumerico)
        ->setCellValue("L$row", $item['municipo_Entidad'])
        ->setCellValue("M$row", substr($item['Clasificacion_Contrato'], 0, 1))
        ->setCellValue("N$row", $item['fecha_inicio'])
        ->setCellValue("O$row", $item['fecha_terminacion'])
        ->setCellValue("P$row", substr($item['Tipo_Secop'], 0, 1))
        ->setCellValue("Q$row", $item['objeto']);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:Q$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(20);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(90);
    /* $objPHPExcel->getActiveSheet()->getStyle('J4:J' . ($row - 1))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    $objPHPExcel->getActiveSheet()->getStyle('J4:J' . ($row - 1))->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getNumberFormat()->setFormatCode('"$"#,##0.00');
    $objPHPExcel->getActiveSheet()->getStyle('K4:K' . ($row - 1))->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT); */


    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
