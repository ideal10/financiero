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
    $campoBusqueda = json_decode($data['data'], true);

    if (!empty($campoBusqueda["search_consecutivo"])) $searchConsecutivo = " AND recaudo.id_recaudo LIKE '$campoBusqueda[search_consecutivo]'";

    if (!empty($campoBusqueda["search_tercero"])) $searchTercero = " AND tercero.cedulanit LIKE '$campoBusqueda[search_tercero]%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$campoBusqueda[search_tercero]%'";

    if (!empty($campoBusqueda["search_estado"])) $searchEstado = " AND recaudo.estado = '$campoBusqueda[search_estado]'";

    if ((!empty($campoBusqueda["search_fecha_ini"])) && !empty($campoBusqueda["search_fecha_fin"])) $searchFecha = "AND recaudo.fecha BETWEEN '$campoBusqueda[search_fecha_ini]' AND '$campoBusqueda[search_fecha_fin]'";

    $sql = "
        SELECT
            recaudo.id_recaudo,
            recaudo.fecha,
            recaudo.tercero,
            CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero,
            recaudo.valortotal,
            recaudo.concepto,
            recaudo.estado
        FROM
            tesorecaudos AS recaudo
        INNER JOIN 
            terceros tercero ON recaudo.tercero = tercero.cedulanit
        WHERE
            recaudo.id_recaudo > 0
            $searchConsecutivo
            $searchTercero
            $searchEstado
            $searchFecha
        ORDER BY
            recaudo.id_recaudo DESC
        $limit
    ";
    $recaudos = $con->select_all($sql);

    $arrColores = getColores();

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->getActiveSheet()->getStyle('A:G')->applyFromArray(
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
        ->mergeCells('A1:G1')
        ->mergeCells('A2:G2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Consecutivo')
        ->setCellValue('B3', 'Fecha de recaudo')
        ->setCellValue('C3', 'Cedula / Nit')
        ->setCellValue('D3', 'Tercero')
        ->setCellValue('E3', 'Concepto')
        ->setCellValue('F3', 'Valor total')
        ->setCellValue('G3', 'Estado');
    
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
        -> getStyle ("A3:G3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:G1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:G3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:G3")->getFont()->setBold(true);

    $row = 4;
    foreach ($recaudos as $item) {
        $estado = $item['estado'] == 'S' ? "Pago pendiente" : ($item['estado'] == 'P' ? "Pago realizado" : "Pago anulado");
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $item['id_recaudo'])
        ->setCellValue ("B$row", $item['fecha'])
        ->setCellValue ("C$row", $item['tercero'])
        ->setCellValue ("D$row", $item['nombre_tercero'])
        ->setCellValue ("E$row", $item['concepto'])
        ->setCellValue ("F$row", $item['valortotal'])
        ->setCellValue ("G$row", $estado);

        $objPHPExcel->getActiveSheet()->getStyle("A$row:G$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(70);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);


    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
