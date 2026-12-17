<?php
/**
 * RETIRED: the Excel of the voucher search screen is now
 * Modules\Contabilidad\Comprobante\ComprobanteSpreadsheet, built from the stored voucher instead of
 * the lines the browser posted; Comprobante::excelBuscar() no longer renders
 * this view.
 */
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $con = new Mysql();     
    $tipoComprobante = $data['data']['tipo_comprobante'];
    $fecha = $data['data']['fecha'];
    $arrFecha = explode("-",$fecha);
    $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
    $consecutivo = $data['data']['consecutivo'];
    $rowTipoComprobante = $con->select("SELECT nombre FROM tipo_comprobante WHERE codigo = ?", [$tipoComprobante]) ?: ['nombre' => ''];
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'] . " - " . $rowTipoComprobante['nombre'] . " - " . $consecutivo . " - " . $strFecha;
    $items = json_decode($data['data']['items'], true);

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:H')->applyFromArray(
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
        ->mergeCells('A1:H1')
        ->mergeCells('A2:H2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Número cuenta')
        ->setCellValue('B3', 'Nombre cuenta')
        ->setCellValue('C3', 'Documento tercero')
        ->setCellValue('D3', 'Nombre tercero')
        ->setCellValue('E3', 'Centro costos')
        ->setCellValue('F3', 'Detalle')
        ->setCellValue('G3', 'Valor debito')
        ->setCellValue('H3', 'Valor credito');
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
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
        -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A3:H3")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
    $borders = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
            ]
        ],
    ];

    $objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:H3")->getFont()->setBold(true);

    $row = 4;
    foreach ($items as $item) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $item['numero_cuenta'])
        ->setCellValue ("B$row", $item['cuenta'])
        ->setCellValue ("C$row", $item['documento'])
        ->setCellValue ("D$row", $item['tercero'])
        ->setCellValue ("E$row", $item['nombre_centro_costo'])
        ->setCellValue ("F$row", $item['detalle'])
        ->setCellValue ("G$row", $item['valor_debito'])
        ->setCellValue ("H$row", $item['valor_credito']);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
