<?php
/**
 * RETIRED: CatalogoCuentas::excelBuscar() builds the Excel with
 * Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsSpreadsheet, in the
 * interface palette and for the filters of the search.
 */
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    // $arrData = json_decode($_POST['data'],true);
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
        ->setCellValue('A3', 'Número cuenta')
        ->setCellValue('B3', 'Descripción')
        ->setCellValue('C3', 'Tipo cuenta')
        ->setCellValue('D3', 'Naturaleza')
        ->setCellValue('E3', 'Estado');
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
        -> getStyle ("A3:E3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:E1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:E2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:E3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:E3")->getFont()->setBold(true);

    $con = new Mysql();
    $sql = "SELECT cuenta, nombre, naturaleza, tipo, estado
    FROM (
        -- Cuentas de tipo Mayor que tienen hijas Auxiliar
        SELECT DISTINCT cn1.cuenta, cn1.nombre, cn1.naturaleza, cn1.tipo, cn1.estado
        FROM cuentasnicsp AS cn1
        JOIN cuentasnicsp AS cn2 ON cn2.tipo = 'Auxiliar' AND cn2.cuenta LIKE CONCAT(cn1.cuenta, '%')
        WHERE cn1.tipo = 'Mayor'
        UNION ALL
        -- Todas las cuentas Auxiliar directamente
        SELECT cuenta, nombre, naturaleza, tipo, estado
        FROM cuentasnicsp
        WHERE tipo = 'Auxiliar'
    ) AS tabla WHERE tabla.cuenta != ''
    ORDER BY cuenta";
    $arrData = $con->select_all($sql);

    $row = 4;
    foreach ($arrData as $data) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $data['cuenta'])
        ->setCellValue ("B$row", $data['nombre'])
        ->setCellValue ("C$row", $data['tipo'])
        ->setCellValue ("D$row", $data['naturaleza'])
        ->setCellValue ("E$row", $data['estado'] == 'S' ? 'Activo' : 'Inactivo');
        $objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
