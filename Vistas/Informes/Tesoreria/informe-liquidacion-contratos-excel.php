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
    $objPHPExcel->getActiveSheet()->getStyle('A:F')->applyFromArray(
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
        ->setCellValue('A1', 'Número de contrato SECOP')
        ->setCellValue('B1', 'Vigencia')
        ->setCellValue('C1', 'Valor Pago antes de IVA (sin separador decimal ni comas)')
        ->setCellValue('D1', 'Es adición (NO / SI)')
        ->setCellValue('E1', 'Fecha (Formato YYYY-MM-DD)')
        ->setCellValue('F1', 'Número orden de pago');
    
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:F1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($arrColores['primary']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1:F1")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:F1')->applyFromArray($borders);

    $row = 2;
    foreach ($infoReporte['info_reporte'] as $item) {
        $valorEntero = (int) floor(
            (float) str_replace(['$', ' ', ','], ['', '', '.'], $item['valorpagar'])
        );
        
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $item['secop_codigo'])
        ->setCellValue("B$row", $item['vigencia'])
        ->setCellValue("C$row", $valorEntero)
        ->setCellValue("D$row", $item['tipo_pago'])
        ->setCellValue("E$row", $item['fechaVer'])
        ->setCellValue("F$row", $item['idCodigo']);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(25);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(25);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
