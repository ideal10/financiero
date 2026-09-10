<?php
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $con = new Mysql();     
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $filtros = json_decode($data['filtros'], true);

    $fechaInicial = $filtros['fecha_inicial'];
    $fechaFinal = $filtros['fecha_final'];
    $documento = $filtros['documento'];
    $contrato = $filtros['contrato'];
    $descripcion = $filtros['descripcion'];

    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:H')->applyFromArray(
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
        ->setTitle("Exportar Excel con PHP")
        ->setSubject("Documento de prueba")
        ->setDescription("Documento generado con PHPExcel")
        ->setKeywords("usuarios phpexcel")
        ->setCategory("reportes");
    $objPHPExcel->setActiveSheetIndex(0)
        ->mergeCells('A1:G1')
        ->mergeCells('A2:G2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'No. Reporte')
        ->setCellValue('B3', 'Descripcion')
        ->setCellValue('C3', 'Nombre/Razon social')
        ->setCellValue('D3', 'CC/NIT')
        ->setCellValue('E3', 'Fecha')
        ->setCellValue('F3', 'Valor')
        ->setCellValue('G3', 'Estado');
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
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
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A3:G3")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );

    $objPHPExcel->getActiveSheet()->getStyle('A1:G1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:G3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:G3")->getFont()->setBold(true);
    
    $con = new Mysql();
    $sql = "
        SELECT 
            id,
            concepto,
            tercero,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            valor,
            estado
		FROM 
            tesoindustriaretenciones_cab
		WHERE 
            estado != '' 
            AND fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
			AND tercero LIKE '$strDocumento%' AND id LIKE '$contrato%'
			AND concepto LIKE '$descripcion%'
		ORDER BY id DESC";
    $request = $con->select_all($sql);

    foreach ($request as $key => $d) {
        $nombreR = getTercero($d["tercero"]);
        $request[$key]["nombre"] = $nombreR['nombre'];
    }

    $row = 4;
    foreach ($request as $item) {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $item['id'])
        ->setCellValue ("B$row", $item['concepto'])
        ->setCellValue ("C$row", $item['nombre'])
        ->setCellValue ("D$row", $item['tercero'])
        ->setCellValue ("E$row", $item['fecha'])
        ->setCellValue ("F$row", $item['valor'])
        ->setCellValue ("G$row", $item['estado'] == "S" ? "Activo" : "Anulado");
        $objPHPExcel->getActiveSheet()->getStyle("A$row:G$row")->applyFromArray($borders);
        $row++;
    }
    $lastRow = $row - 1;
    if ($lastRow >= 4) {
        $objPHPExcel->getActiveSheet()
            ->getStyle("F4:F$lastRow")
            ->applyFromArray([
                'numberformat' => [
                    'code' => '$#,##0.00'
                ],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_RIGHT,
                    'indent' => 1 // Agrega un pequeño margen a la derecha
                ]
            ]);
    }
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
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
?>
