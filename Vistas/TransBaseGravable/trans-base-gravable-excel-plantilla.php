<?php
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = json_decode($_POST['data'],true);
    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:AG')->applyFromArray(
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

    $borders = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
            ]
        ],
    ];

    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells('A1:AG1')
        ->mergeCells('A2:H2')
        ->mergeCells('I2:AG2')
        ->setCellValue('A1', $strTitulo)
        ->setCellValue('I2', "AÑO MODELO")
        ->setCellValue('A3', 'ID')
        ->setCellValue('B3', 'TIPO')
        ->setCellValue('C3', 'CLASE')
        ->setCellValue('D3', 'MARCA')
        ->setCellValue('E3', 'LINEA')
        ->setCellValue('F3', "CILINDRAJE")
        ->setCellValue('G3', "TONELAJE")
        ->setCellValue('H3', "PASAJEROS")
        ->setCellValue('I3', "")
        ->setCellValue('J3', "")
        ->setCellValue('K3', "")
        ->setCellValue('L3', "")
        ->setCellValue('M3', "")
        ->setCellValue('N3', "")
        ->setCellValue('O3', "")
        ->setCellValue('P3', "")
        ->setCellValue('Q3', "")
        ->setCellValue('R3', "")
        ->setCellValue('S3', "")
        ->setCellValue('T3', "")
        ->setCellValue('U3', "")
        ->setCellValue('V3', "")
        ->setCellValue('X3', "")
        ->setCellValue('Y3', "")
        ->setCellValue('Z3', "")
        ->setCellValue('AA3', "")
        ->setCellValue('AB3', "")
        ->setCellValue('AC3', "")
        ->setCellValue('AD3', "")
        ->setCellValue('AE3', "")
        ->setCellValue('AF3', "")
        ->setCellValue('AG3', "");

    $objPHPExcel->setActiveSheetIndex(0)
    -> getStyle ('A1:AG1')
    -> getAlignment ()
    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );

    $objPHPExcel->setActiveSheetIndex(0)
    -> getStyle ('I2:AG2')
    -> getAlignment ()
    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );

    $objPHPExcel->setActiveSheetIndex(0)
    -> getStyle ('A3:AG3')
    -> getAlignment ()
    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );

    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A1:AG1")
    -> getFill ()
    -> setFillType (Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('3399cc');


    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A3:AG3")
    -> getFill ()
    -> setFillType (Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('99ddff');

    $objPHPExcel->getActiveSheet()->getStyle('A1:AG1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:AG2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:AG3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A1:AG1")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A1")->getFont()->getColor()->setRGB("ffffff");

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
