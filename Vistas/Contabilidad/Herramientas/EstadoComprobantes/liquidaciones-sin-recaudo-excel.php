<?php
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Shared\Date;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $con = new Mysql();     
    $strFileName = $data['nombre_archivo'];
    $infoReporte = json_decode($data['data'], true);
    $strTitulo = "{$data['titulo_pagina']} Periodo: {$infoReporte['fecha_inicial']} al {$infoReporte['fecha_final']} ";
    switch ($infoReporte['tipo_reporte']) {
            case '1': $tipoReporte = "LIQUIDACIÓN INDUSTRIA Y COMERCIO";break;
            case '2': $tipoReporte = "LIQUIDACIÓN OTROS TRIBUTOS";break;
            case '3': $tipoReporte = "LIQUIDACIÓN INGRESOS INTERNOS";break;
            case '4': $tipoReporte = "LIQUIDACIÓN RECAUDO TRANSFERENCIA";break;
            case '5': $tipoReporte = "LIQUIDACIÓN BIENES Y SERVICIOS";break;
        }
    $strModulo = "{$data['modulo']} - $tipoReporte";
    

    $arrColores = getColores();

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:E')->applyFromArray(
        [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]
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
        ->mergeCells('A1:E1')
        ->mergeCells('A2:E2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Nº')
        ->setCellValue('B3', 'Liquidación')
        ->setCellValue('C3', 'Descripción')
        ->setCellValue('D3', 'Fecha')
        ->setCellValue('E3', 'Valor');
    
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($arrColores['primary']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ($arrColores['white']['hex']);
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A2")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ('000000');
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ('A1:A2')
        -> getAlignment ()
        -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A3:E3")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ($arrColores['blue_light']['hex']);
    $borders = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
            ]
        ],
    ];

    $objPHPExcel->getActiveSheet()->getStyle('A1:E1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:E2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:E3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:E3")->getFont()->setBold(true);

    $row = 4;
    foreach ($infoReporte['info_reporte'] as $item) {
        $fechaTimestamp = strtotime($item['fecha']);
        $fechaExcel = Date::PHPToExcel($fechaTimestamp);
        $valorNumerico = (float) str_replace(['$', ',', ' '], '', $item['valor']);
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A$row", $row - 3)
        ->setCellValue("B$row", $item['codigo'])
        ->setCellValue("C$row", $item['detalle'])
        ->setCellValue("D$row", $fechaExcel)
        ->setCellValue("E$row", $valorNumerico);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(130);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getStyle('D4:D' . ($row - 1))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    $objPHPExcel->getActiveSheet()->getStyle('D4:D' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getStyle('E4:E' . ($row - 1))->getNumberFormat()->setFormatCode('"$"#,##0.00');
    $objPHPExcel->getActiveSheet()->getStyle('E4:E' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
