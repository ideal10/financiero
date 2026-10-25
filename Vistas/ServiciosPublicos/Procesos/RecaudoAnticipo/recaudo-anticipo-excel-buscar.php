<?php
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $con = new Mysql();     
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrAnticipos = json_decode($data['data']['data_anticipos'], true);

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:I')->applyFromArray(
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
        ->mergeCells('A1:I1')
        ->mergeCells('A2:I2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Consecutivo')
        ->setCellValue('B3', 'Fecha anticipo')
        ->setCellValue('C3', 'Código de usuario')
        ->setCellValue('D3', 'Tercero')
        ->setCellValue('E3', 'Medio de pago')
        ->setCellValue('F3', 'Meses abonados')
        ->setCellValue('G3', 'Total abonado')
        ->setCellValue('H3', 'Abono facturado')
        ->setCellValue('I3', 'Estado');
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
        -> getStyle ("A3:I3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:I3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:I3")->getFont()->setBold(true);

    $row = 4;
    foreach ($arrAnticipos as $item) {
        $estado = $item['estado'] == "S" ? "Activo" : ($item['estado'] == "F" ? "Finalizado" : "Anulado");
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $item['id'])
        ->setCellValue ("B$row", $item['fecha'])
        ->setCellValue ("C$row", $item['cod_usuario'])
        ->setCellValue ("D$row", "$item[cedulanit] - $item[nombre]")
        ->setCellValue ("E$row", $item['medio_pago'])
        ->setCellValue ("F$row", $item['meses_abonados'])
        ->setCellValue ("G$row", $item['total_abono'])
        ->setCellValue ("H$row", $item['anticipo_facturado'])
        ->setCellValue ("I$row", $estado);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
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
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
