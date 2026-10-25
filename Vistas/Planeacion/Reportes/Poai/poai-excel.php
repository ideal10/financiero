<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;
    use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $con = new Mysql();     
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $dataPoai = json_decode($data['data']['data_poai'], true);
    $arrColores = getColores();

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:X')->applyFromArray(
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
        ->mergeCells('A1:X1')
        ->mergeCells('A2:X2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Linea estrategica')
        ->setCellValue('B3', 'Codigo sector')
        ->setCellValue('C3', 'Sector')
        ->setCellValue('D3', 'Codigo programa')
        ->setCellValue('E3', 'Programa')
        ->setCellValue('F3', 'Codigo subprograma')
        ->setCellValue('G3', 'Subprograma')
        ->setCellValue('H3', 'Codigo producto')
        ->setCellValue('I3', 'Producto')
        ->setCellValue('J3', 'Descripción')
        ->setCellValue('K3', 'Codigo indicador producto')
        ->setCellValue('L3', 'Indicador producto')
        ->setCellValue('M3', 'Unidad de medida')
        ->setCellValue('N3', 'BPIN')
        ->setCellValue('O3', 'Nombre proyecto')
        ->setCellValue('P3', 'Codigo meta')
        ->setCellValue('Q3', 'Descripción meta')
        ->setCellValue('R3', 'Linea base')
        ->setCellValue('S3', 'Meta cuatrenio')
        ->setCellValue('T3', 'Meta para vigencia')
        ->setCellValue('U3', 'Dependencia responsable')
        ->setCellValue('V3', 'Fuentes')
        ->setCellValue('W3', 'Valor fuentes')
        ->setCellValue('X3', 'Total');
    // Forzar formato texto en la columna N (BPIN)
    $objPHPExcel->getActiveSheet()->getStyle('N')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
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
        -> getStyle ("A3:X3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:X1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:X2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:X3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:X3")->getFont()->setBold(true);

    $row = 4;
    foreach ($dataPoai as $item) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $item['nombre_linea_estrategica'])
        ->setCellValue ("B$row", $item['sector'])
        ->setCellValue ("C$row", $item['nombre_sector'])
        ->setCellValue ("D$row", $item['programa'])
        ->setCellValue ("E$row", $item['nombre_programa'])
        ->setCellValue ("F$row", $item['sub_programa'])
        ->setCellValue ("G$row", $item['nombre_sub_programa'])
        ->setCellValue ("H$row", $item['producto'])
        ->setCellValue ("I$row", $item['nombre_producto'])
        ->setCellValue ("J$row", $item['descripcion'])
        ->setCellValue ("K$row", $item['indicador_producto'])
        ->setCellValue ("L$row", $item['nombre_indicador_producto'])
        ->setCellValue ("M$row", $item['unidad_medida'])
        ->setCellValueExplicit ("N$row", $item['bpin_proyecto'], DataType::TYPE_STRING)
        ->setCellValue ("O$row", $item['nombre_proyecto'])
        ->setCellValue ("P$row", $item['codigo_meta'])
        ->setCellValue ("Q$row", $item['nombre_meta'])
        ->setCellValue ("R$row", $item['linea_base'])
        ->setCellValue ("S$row", $item['meta'])
        ->setCellValue ("T$row", $item['programacion_meta_vigencia'])
        ->setCellValue ("U$row", $item['responsable']);

        // Preparar texto para la columna V (Fuentes) y W (Valor fuentes)
        $fuentes_text = '';
        $valores_text = '';
        if (!empty($item['fuentes']) && is_array($item['fuentes'])) {
            $lines = [];
            $vals = [];
            foreach ($item['fuentes'] as $fuente) {
                $codigo = $fuente['codigo_fuente'] ?? '';
                $nombre = $fuente['nombre_fuente'] ?? '';
                $valor_raw = $fuente['valor_fuente'] ?? 0;
                $valor_num = is_string($valor_raw) ? str_replace(',', '', $valor_raw) : $valor_raw;
                $lines[] = trim($codigo . ' - ' . $nombre);
                $vals[] = number_format((float)$valor_num, 2, '.', ',');
            }
            $fuentes_text = implode("\n", $lines);
            $valores_text = implode("\n", $vals);
        }

        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("V$row", $fuentes_text)
        ->setCellValue ("W$row", $valores_text)
        ->setCellValueExplicit ("X$row", (float) $item['total_fuentes'], DataType::TYPE_NUMERIC);

        // Activar ajuste de texto para mostrar saltos de línea en la celda
        $objPHPExcel->getActiveSheet()->getStyle("V$row")->getAlignment()->setWrapText(true);
        $objPHPExcel->getActiveSheet()->getStyle("W$row")->getAlignment()->setWrapText(true);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:X$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('X')->setAutoSize(true);


    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
