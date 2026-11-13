<?php
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ERROR);

    $strFileName = $data['nombre_archivo'] ?? ('radicar_destino_compra_' . date("Ymd_His"));
    $strModulo = $data['modulo'] ?? 'CONTABILIDAD';
    $strTitulo = $data['titulo_pagina'] ?? 'LISTADO DE RADICACIONES DE DESTINO DE COMPRA';
    $radicados = $data['radicados'] ?? [];

    $arrColores = function_exists('getColores') ? getColores() : [
        'primary' => ['hex' => '004aad'],
        'secondary' => ['hex' => '99ddff'],
        'white' => ['hex' => 'ffffff'],
        'black' => ['hex' => '000000']
    ];

    $hexPrimary = !empty($arrColores['primary']['hex']) ? $arrColores['primary']['hex'] : '004aad';
    $hexSecondary = !empty($arrColores['secondary']['hex']) ? $arrColores['secondary']['hex'] : '99ddff';

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:I')->applyFromArray(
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
        ->setTitle("Radicar Destino de Compra")
        ->setSubject("Reporte Excel")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("radicar destino compra")
        ->setCategory("reportes");

    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells('A1:I1')
        ->mergeCells('A2:I2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);

    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Código radicado')
        ->setCellValue('B3', 'Fecha')
        ->setCellValue('C3', 'RP')
        ->setCellValue('D3', 'Vigencia RP')
        ->setCellValue('E3', 'Número contrato')
        ->setCellValue('F3', 'Tercero')
        ->setCellValue('G3', 'Objeto')
        ->setCellValue('H3', 'Valor')
        ->setCellValue('I3', 'Estado');

    // Estilos de cabecera A1
    $objPHPExcel->getActiveSheet()
        ->getStyle("A1")
        ->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
        ->getStartColor()
        ->setRGB($hexPrimary);

    $objPHPExcel->getActiveSheet()
        ->getStyle("A1")
        ->getFont()
        ->setBold(true)
        ->setName('Verdana')
        ->setSize(11)
        ->getColor()
        ->setRGB('FFFFFF');

    // Estilos de cabecera A2
    $objPHPExcel->getActiveSheet()
        ->getStyle("A2")
        ->getFont()
        ->setBold(true)
        ->setName('Verdana')
        ->setSize(10)
        ->getColor()
        ->setRGB('000000');

    $objPHPExcel->getActiveSheet()
        ->getStyle('A1:I2')
        ->getAlignment()
        ->applyFromArray(array('horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER));

    // Estilos de columnas A3:I3
    $objPHPExcel->getActiveSheet()
        ->getStyle("A3:I3")
        ->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
        ->getStartColor()
        ->setRGB($hexSecondary);

    $objPHPExcel->getActiveSheet()
        ->getStyle("A3:I3")
        ->getFont()
        ->setBold(true)
        ->setName('Verdana')
        ->setSize(9)
        ->getColor()
        ->setRGB('000000');

    $objPHPExcel->getActiveSheet()
        ->getStyle("A3:I3")
        ->getAlignment()
        ->applyFromArray(array('horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER));

    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
                'color' => array('argb' => 'FF000000'),
            )
        ),
    );

    $objPHPExcel->getActiveSheet()->getStyle('A1:I1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:I2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:I3')->applyFromArray($borders);

    $row = 4;
    foreach ($radicados as $item) {
        $fechaFormatted = "";
        if (!empty($item['fecha'])) {
            $p = explode("-", $item['fecha']);
            $fechaFormatted = count($p) === 3 ? "{$p[2]}/{$p[1]}/{$p[0]}" : $item['fecha'];
        }

        $terceroStr = $item['tercero'] ?? '';
        if (!empty($item['nombre_tercero'])) {
            $terceroStr .= ' - ' . trim($item['nombre_tercero']);
        }

        $estadoStr = ($item['estado'] === 'S') ? 'Activo' : 'Anulado';
        $valorNum = floatval($item['valor'] ?? 0);

        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", $item['id'])
            ->setCellValue("B$row", $fechaFormatted)
            ->setCellValue("C$row", $item['rp'])
            ->setCellValue("D$row", $item['vigencia'])
            ->setCellValue("E$row", $item['contrato'])
            ->setCellValue("F$row", $terceroStr)
            ->setCellValue("G$row", $item['objeto'])
            ->setCellValue("H$row", $valorNum)
            ->setCellValue("I$row", $estadoStr);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);

        // Alineaciones
        $objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        $objPHPExcel->getActiveSheet()->getStyle("H$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
        $objPHPExcel->getActiveSheet()->getStyle("H$row")->getNumberFormat()->setFormatCode('#,##0.00');
        $objPHPExcel->getActiveSheet()->getStyle("I$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

        $row++;
    }

    // Fila de Total
    if ($row > 4) {
        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("G$row", "TOTAL:")
            ->setCellValue("H$row", "=SUM(H4:H" . ($row - 1) . ")");

        $objPHPExcel->getActiveSheet()->getStyle("A$row:I$row")->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle("G$row:H$row")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle("G$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
        $objPHPExcel->getActiveSheet()->getStyle("H$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
        $objPHPExcel->getActiveSheet()->getStyle("H$row")->getNumberFormat()->setFormatCode('#,##0.00');
    }

    // Dimensiones de columnas
    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(35);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(65);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);

    // Guardar documento
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="' . $strFileName . '.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->save('php://output');
    die();
?>
