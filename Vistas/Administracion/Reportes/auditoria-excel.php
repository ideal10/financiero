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
        ->setTitle("Reporte Auditoria")
        ->setSubject("Reporte Auditoria")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("auditoria phpexcel")
        ->setCategory("reportes");
    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells('A1:I1')
        ->mergeCells('A2:I2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Modulo')
        ->setCellValue('B3', 'Opcion')
        ->setCellValue('C3', 'Funcion')
        ->setCellValue('D3', 'Usuario')
        ->setCellValue('E3', 'Rol')
        ->setCellValue('F3', 'Accion')
        ->setCellValue('G3', 'Consecutivo')
        ->setCellValue('H3', 'Fecha')
        ->setCellValue('I3', 'Ip');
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
    foreach ($arrData as $data) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $data['nombre'])
        ->setCellValue ("B$row", $data['nom_opcion'])
        ->setCellValue ("C$row", $data['nombre_funcion'])
        ->setCellValue ("D$row", $data['nom_usu'])
        ->setCellValue ("E$row", $data['nom_rol'])
        ->setCellValue ("F$row", $data['accion'])
        ->setCellValue ("G$row", $data['consecutivo'])
        ->setCellValue ("H$row", $data['fecha'])
        ->setCellValue ("I$row", $data['ip']);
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
