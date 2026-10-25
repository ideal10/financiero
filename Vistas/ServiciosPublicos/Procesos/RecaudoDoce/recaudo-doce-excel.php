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
    $criterios = $data['filtros'];
    $filtrosBusqueda = json_decode($criterios['filtro_busqueda'], true);
    $limitePagina = $criterios['limite_pagina'];
    $paginaActual = $criterios['pagina_actual'];

    $limit = "";
    $inicio = ($paginaActual - 1) * $limitePagina;

    if (!empty($limitePagina)) {
        $limit = "LIMIT $inicio, $limitePagina";
    }

    $filtroCodigoUsuario = $filtrosBusqueda['codigoUsuario'] != "" ? " AND cliente.cod_usuario LIKE '$filtrosBusqueda[codigoUsuario]%' " : "";
    $filtroTercero = $filtrosBusqueda['tercero'] != "" ? " AND tercero.cedulanit LIKE '%$filtrosBusqueda[tercero]%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$filtrosBusqueda[tercero]%' " : "";
    $filtroNumeroFactura = $filtrosBusqueda['numeroFactura'] != "" ? " AND recaudo.numero_factura = $filtrosBusqueda[numeroFactura] " : "";
    $filtroConsecutivo = $filtrosBusqueda['consecutivoRecaudo'] != "" ? " AND recaudo.consecutivo = $filtrosBusqueda[consecutivoRecaudo] " : "";
    $filtroEstado = $filtrosBusqueda['estadoFactura'] != "" ? " AND recaudo.estado = '$filtrosBusqueda[estadoFactura]'" : "";

    $sql = "
        SELECT recaudo.consecutivo, recaudo.fecha, recaudo.numero_factura, recaudo.valor_pago, recaudo.estado, cliente.cod_usuario, tercero.cedulanit, CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre
        FROM srvrecibo_caja recaudo
        INNER JOIN srvclientes cliente ON cliente.id = recaudo.id_cliente
        INNER JOIN terceros tercero ON tercero.id_tercero = cliente.id_tercero
        WHERE recaudo.consecutivo > 0 $filtroCodigoUsuario $filtroTercero $filtroNumeroFactura $filtroConsecutivo $filtroEstado
        ORDER BY recaudo.consecutivo DESC
        $limit
    ";
    $result = $con->select_all($sql);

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
        ->mergeCells('A1:H1')
        ->mergeCells('A2:H2')
        ->setCellValue('A1', $strModulo)
        ->setCellValue('A2', $strTitulo);
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'Consecutivo')
        ->setCellValue('B3', 'Fecha de recaudo')
        ->setCellValue('C3', 'Número de factura')
        ->setCellValue('D3', 'Código de usuario')
        ->setCellValue('E3', 'Documento de tercero')
        ->setCellValue('F3', 'Nombre de tercero')
        ->setCellValue('G3', 'Valor total pago')
        ->setCellValue('H3', 'Estado');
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
        -> getStyle ("A3:H3")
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

    $objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A3:H3")->getFont()->setBold(true);

    $row = 4;
    foreach ($result as $item) {
        $estado = $item['estado'] == "S" ? "Activo" : "Anulado";
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue ("A$row", $item['consecutivo'])
        ->setCellValue ("B$row", $item['fecha'])
        ->setCellValue ("C$row", $item['numero_factura'])
        ->setCellValue ("D$row", $item['cod_usuario'])
        ->setCellValue ("E$row", $item['cedulanit'])
        ->setCellValue ("F$row", $item['nombre'])
        ->setCellValue ("G$row", $item['valor_pago'])
        ->setCellValue ("H$row", $estado);
        $objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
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

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
