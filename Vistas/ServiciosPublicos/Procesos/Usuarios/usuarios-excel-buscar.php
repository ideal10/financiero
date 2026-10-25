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
    $dataUsuarios = json_decode($data['data']['data_usuarios'], true);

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
        ->mergeCells('A1:J1')
        ->mergeCells('A2:J2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Fecha creacion')
        ->setCellValue('B3', 'Código de usuario')
        ->setCellValue('C3', 'Código catastral')
        ->setCellValue('D3', 'Documento tercero')
        ->setCellValue('E3', 'Nombre tercero')
        ->setCellValue('F3', 'Dirección')
        ->setCellValue('G3', 'Estrato')
        ->setCellValue('H3', 'Ruta')
        ->setCellValue('I3', 'Secuencia ruta')
        ->setCellValue('J3', 'Estado');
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
        -> getStyle ("A3:J3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:J1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:J2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:J3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:J3")->getFont()->setBold(true);

    $row = 4;
    foreach ($dataUsuarios as $item) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $item['fecha_creacion'])
        ->setCellValue ("B$row", $item['cod_usuario'])
        ->setCellValue ("C$row", $item['cod_catastral'])
        ->setCellValue ("D$row", $item['documento_tercero'])
        ->setCellValue ("E$row", $item['nombre_tercero'])
        ->setCellValue ("F$row", $item['direccion'])
        ->setCellValue ("G$row", $item['nombre_estrato'])
        ->setCellValue ("H$row", $item['nombre_ruta'])
        ->setCellValue ("I$row", $item['secuencia_ruta'])
        ->setCellValue ("J$row", $item['estado'] == "S" ? "Activo" : "Inactivo");
        $objPHPExcel->getActiveSheet()->getStyle("A$row:J$row")->applyFromArray($borders);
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
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
