<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\NamedRange;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;
    use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!empty($_SESSION)) {
        $con = new Mysql();

        /* Obtener códigos de inventario creados en el sistema */
        $sql_articulos = "SELECT CONCAT(a.grupoinven, a.codigo) AS codigo_inventario, a.nombre,
            (SELECT d.unidad FROM almarticulos_det d WHERE d.articulo = CONCAT(a.grupoinven, a.codigo) ORDER BY d.principal DESC, d.id_det ASC LIMIT 1) AS unidad
            FROM almarticulos a
            WHERE a.estado = 'S'
            ORDER BY CONCAT(a.grupoinven, a.codigo)";
        $articulosExistentes = $con->select_all($sql_articulos);

        /* Normalizar nombres y manejar unidades nulas */
        foreach ($articulosExistentes as $key => $art) {
            $articulosExistentes[$key]['unidad'] = $art['unidad'] ?? '';
            $nombre = $art['nombre'] ?? '';
            $articulosExistentes[$key]['nombre'] = ucfirst(mb_strtolower($nombre, 'UTF-8'));
        }

        $objPHPExcel = new Spreadsheet();
        $objPHPExcel->getProperties()
            ->setCreator("IDEAL 10")
            ->setTitle("Plantilla cargue inventario - Registro contrato")
            ->setSubject("Formato cargue inventario")
            ->setDescription("Plantilla para cargue de códigos de inventario");

        /* Estilos comunes */
        $headerStyle = [
            'font' => ['bold' => true, 'size' => 10],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => '99DDFF']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ];

        $cellStyle = [
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ];

        /* ========== PESTAÑA 1: Cargue (para que el usuario ingrese códigos) ========== */
        $objPHPExcel->setActiveSheetIndex(0);
        $objPHPExcel->getActiveSheet()->setTitle('Cargue inventario');
        $sheet1 = $objPHPExcel->getActiveSheet();

        $sheet1->mergeCells('A1:F1');
        $sheet1->setCellValue('A1', 'PLANTILLA CARGUE DE CÓDIGOS DE INVENTARIO');
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet1->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet1->getRowDimension(1)->setRowHeight(25);

        $sheet1->setCellValue('A2', 'Ingrese los códigos de inventario en las filas siguientes. Consulte la pestaña "Inventario existente" para ver los códigos ya creados en el sistema.');
        $sheet1->mergeCells('A2:F2');
        $sheet1->getStyle('A2')->getFont()->setSize(9)->setItalic(true);
        $sheet1->getStyle('A2')->getAlignment()->setWrapText(true);
        $sheet1->getRowDimension(2)->setRowHeight(30);

        $encabezados1 = ['Código de inventario', 'Nombre', 'Unidad de medida', 'Cantidad', 'Valor unitario', 'Subtotal'];
        $col = 'A';
        foreach ($encabezados1 as $enc) {
            $sheet1->setCellValue($col . '4', $enc);
            $sheet1->getStyle($col . '4')->applyFromArray($headerStyle);
            $col++;
        }
        $sheet1->getRowDimension(4)->setRowHeight(20);

        for ($fila = 5; $fila <= 50; $fila++) {
            $col = 'A';
            foreach (range(0, count($encabezados1) - 1) as $i) {
                $sheet1->getStyle($col . $fila)->applyFromArray($cellStyle);
                $col++;
            }
        }

        $sheet1->getColumnDimension('A')->setWidth(22);
        $sheet1->getColumnDimension('B')->setWidth(40);
        $sheet1->getColumnDimension('C')->setWidth(18);
        $sheet1->getColumnDimension('D')->setWidth(12);
        $sheet1->getColumnDimension('E')->setWidth(15);
        $sheet1->getColumnDimension('F')->setWidth(15);

        /* ========== PESTAÑA 2: Inventario existente (códigos ya creados) ========== */
        $objPHPExcel->createSheet();
        $objPHPExcel->setActiveSheetIndex(1);
        $objPHPExcel->getActiveSheet()->setTitle('Inventario existente');
        $sheet2 = $objPHPExcel->getActiveSheet();

        $sheet2->mergeCells('A1:C1');
        $sheet2->setCellValue('A1', 'CÓDIGOS DE INVENTARIO CREADOS EN EL SISTEMA');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet2->getRowDimension(1)->setRowHeight(25);

        $sheet2->setCellValue('A2', 'Listado de códigos de inventario existentes. Use estos códigos en la pestaña "Cargue inventario" para el registro de contratos.');
        $sheet2->mergeCells('A2:C2');
        $sheet2->getStyle('A2')->getFont()->setSize(9)->setItalic(true);
        $sheet2->getStyle('A2')->getAlignment()->setWrapText(true);
        $sheet2->getRowDimension(2)->setRowHeight(30);

        $encabezados2 = ['Código de inventario', 'Nombre', 'Unidad de medida'];
        $col = 'A';
        foreach ($encabezados2 as $enc) {
            $sheet2->setCellValue($col . '4', $enc);
            $sheet2->getStyle($col . '4')->applyFromArray($headerStyle);
            $col++;
        }
        $sheet2->getRowDimension(4)->setRowHeight(20);

        $fila = 5;
        foreach ($articulosExistentes as $art) {
            $sheet2->setCellValueExplicit('A' . $fila, $art['codigo_inventario'], DataType::TYPE_STRING);
            $sheet2->setCellValue('B' . $fila, $art['nombre']);
            $sheet2->setCellValueExplicit('C' . $fila, $art['unidad'], DataType::TYPE_STRING);
            $sheet2->getStyle('A' . $fila . ':C' . $fila)->applyFromArray($cellStyle);
            $fila++;
        }

        /* Definir rango nombrado para los códigos de inventario y añadir validación en la pestaña de cargue */
        $lastRow = $fila - 1;
        if ($lastRow >= 5) {
            $range = '$A$5:$A$' . $lastRow;
            $namedRange = new NamedRange('codigos_inventario', $sheet2, $range);
            $objPHPExcel->addNamedRange($namedRange);

            // Aplicar validación de lista en la pestaña 1 (filas 5-50)
            for ($r = 5; $r <= 50; $r++) {
                $validation = $sheet1->getCell('A' . $r)->getDataValidation();
                $validation->setType(DataValidation::TYPE_LIST);
                $validation->setErrorStyle(DataValidation::STYLE_STOP);
                $validation->setAllowBlank(true);
                $validation->setShowInputMessage(true);
                $validation->setShowErrorMessage(true);
                $validation->setShowDropDown(true);
                $validation->setFormula1('=codigos_inventario');
            }
        }

        $sheet2->getColumnDimension('A')->setWidth(22);
        $sheet2->getColumnDimension('B')->setWidth(50);
        $sheet2->getColumnDimension('C')->setWidth(18);

        // Volver a la pestaña de cargue
        $objPHPExcel->setActiveSheetIndex(0);

        // Fórmulas para traer nombre, unidad de medida y subtotal según el código de inventario
        if (isset($lastRow) && $lastRow >= 5) {
            $lookupRange = "'Inventario existente'!\$A\$5:\$C\$" . $lastRow;
            for ($r = 5; $r <= 50; $r++) {
                $sheet1->setCellValue('B' . $r, "=IFERROR(VLOOKUP(\$A$r," . $lookupRange . ",2,FALSE),\"\")");
                $sheet1->setCellValue('C' . $r, "=IFERROR(VLOOKUP(\$A$r," . $lookupRange . ",3,FALSE),\"\")");
                $sheet1->setCellValue('F' . $r, "=IF(AND(D$r<>\"\",E$r<>\"\"),D$r*E$r,\"\")");
            }
        }

        // Formato numérico: cantidad entero, valor unitario y subtotal con 2 decimales
        $sheet1->getStyle('D5:D50')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
        $sheet1->getStyle('E5:E50')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet1->getStyle('F5:F50')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet1->getStyle('D5:F50')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $nombreArchivo = 'plantilla_cargue_inventario_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
        header('Cache-Control: max-age=0');
        $objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
        $objWriter->save('php://output');
        exit;
    }
