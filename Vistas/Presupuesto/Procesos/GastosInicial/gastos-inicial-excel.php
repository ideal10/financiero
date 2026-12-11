<?php

$strFileName = $data['nombre_archivo'];
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'];
$arrData = $data['arrData'];
$strVigencia = $data['vigencia'];
$strCodigoVigencia = $data['codigo_vigencia_gasto'];

$strFechaInicial = date('01/01/Y');
$strFechaFinal = date('d/m/Y');

$colores = getColores();

$objPHPExcel = new PHPExcel();

$objPHPExcel->getProperties()
    ->setCreator("IDEAL 10")
    ->setLastModifiedBy("IDEAL 10")
    ->setTitle($strTitulo)
    ->setSubject($strTitulo)
    ->setDescription($strTitulo)
    ->setCategory("reportes");

$hoja = $objPHPExcel->setActiveSheetIndex(0);
$hoja->setTitle('Presupuesto Gastos');

$borders = [
    'borders' => [
        'allborders' => [
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000']
        ]
    ]
];

$formato = '#,##0.00';

$hoja->mergeCells('A1:C1');
$hoja->mergeCells('A2:C2');

$hoja->setCellValue('A1', $strModulo);
$hoja->setCellValue('A2', $strTitulo);

$strDependencias = [];

$arrTipos = [];

foreach ($arrData as $seccion) {

    foreach ($seccion['dependencias'] as $dependencia) {

        $strDependencias[] = $dependencia['codigo'].' - '.$dependencia['nombre'];

        foreach ($dependencia['cuentas'] as $cuenta) {

            if (
                $cuenta['tipo'] == 'A' &&
                in_array($cuenta['codigo'], ['2.1', '2.2'])
            ) {
                $arrTipos[$cuenta['codigo']] = $cuenta['codigo'].' - '.$cuenta['nombre'];
            }
        }
    }
}

$strDependencias = implode(', ', array_unique($strDependencias));

$strVigenciaNombre = $strCodigoVigencia == '1'
    ? 'Vigencia actual'
    : 'Vigencia '.$strVigencia;

$strTipos = implode(', ', $arrTipos);

$filtros = [
    ['Fecha', "Desde $strFechaInicial hasta $strFechaFinal"],
    ['Situación', 'Todo'],
    ['Dependencias', $strDependencias],
    ['Vigencias del gasto', $strCodigoVigencia.' - '.$strVigenciaNombre],
    ['Tipos', $strTipos]
];

$calcularAltura = function($textos, $anchos) {

    $lineasMaximas = 1;

    foreach ($textos as $indice => $texto) {

        $texto = (string)$texto;
        $ancho = $anchos[$indice];

        $partes = explode("\n", wordwrap($texto, $ancho, "\n", true));

        $lineasMaximas = max($lineasMaximas, count($partes));
    }

    return max(20, $lineasMaximas * 15);
};

$row = 4;

foreach ($filtros as $filtro) {

    $hoja->mergeCells("B$row:C$row");
    $hoja->setCellValue("A$row", $filtro[0]);
    $hoja->setCellValue("B$row", $filtro[1]);

    $hoja->getStyle("A$row")->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

    $hoja->getStyle("A$row")->getFont()->setBold(true);
    $hoja->getStyle("A$row:C$row")->applyFromArray($borders);
    $hoja->getStyle("A$row:C$row")->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $hoja->getStyle("B$row:C$row")->getAlignment()->setWrapText(true);

    $altura = $calcularAltura([$filtro[0], $filtro[1]], [25, 90]);

    $hoja->getRowDimension($row)->setRowHeight($altura);

    $row++;
}

$row = 10;

$agregarEncabezado = function($texto, $total) use ($hoja, &$row, $colores, $borders, $calcularAltura) {

    $hoja->mergeCells("A$row:B$row");

    $hoja->setCellValue("A$row", $texto);
    $hoja->setCellValue("C$row",'Total: '.formatNum($total, 2, ',', '.'));

    $hoja->getStyle("A$row:C$row")->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_water']['hex']);

    $hoja->getStyle("A$row:C$row")->getFont()->setBold(true);
    $hoja->getStyle("A$row:C$row")->applyFromArray($borders);
    $hoja->getStyle("A$row:C$row")->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $hoja->getStyle("A$row:B$row")->getAlignment()->setWrapText(true);
    $hoja->getStyle("A$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
    $hoja->getStyle("C$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
        
    $altura = $calcularAltura([$texto, 'Total: '.formatNum($total, 2, ',', '.')],[90, 28]);

    $hoja->getRowDimension($row)->setRowHeight($altura);

    $row++;
};

$agregarColumnas = function() use ($hoja, &$row, $colores, $borders) {

    $hoja->setCellValue("A$row", 'Rubro');
    $hoja->setCellValue("B$row", 'Nombre');
    $hoja->setCellValue("C$row", 'Valor');

    $hoja->getStyle("A$row:C$row")->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
        ->getStartColor()
        ->setRGB($colores['blue_light']['hex']);

    $hoja->getStyle("A$row:C$row")->getFont()->setBold(true);
    $hoja->getStyle("A$row:C$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $hoja->getStyle("A$row:C$row")->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $hoja->getStyle("A$row:C$row")->applyFromArray($borders);
    $hoja->getRowDimension($row)->setRowHeight(22);

    $row++;
};

$agregarFila = function($rubro, $nombre, $valor, $tipo = 'C') use ($hoja, &$row, $colores, $borders, $formato, $calcularAltura) {

    $hoja->setCellValue("A$row", (string)$rubro);
    $hoja->setCellValue("B$row", $nombre);
    $hoja->setCellValue("C$row", (float)($valor ?? 0));

    $hoja->getStyle("A$row:C$row")->applyFromArray($borders);

    $hoja->getStyle("A$row:C$row")->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $hoja->getStyle("A$row:B$row")->getAlignment()->setWrapText(true);
    $hoja->getStyle("A$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
    $hoja->getStyle("B$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
    $hoja->getStyle("C$row")->getNumberFormat()->setFormatCode($formato);
    $hoja->getStyle("C$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

    if ($tipo == 'A') {

        $hoja->getStyle("A$row:C$row")->getFill()
            ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB($colores['gray_light']['hex']);

        $hoja->getStyle("A$row:C$row")->getFont()->setBold(true);

    } else {

        $hoja->getStyle("A$row:C$row")->getFill()
            ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB($colores['white']['hex']);
    }

    $altura = $calcularAltura([$rubro, $nombre, formatNum($valor ?? 0, 2, ',', '.')], [25, 65, 28]);  
    $hoja->getRowDimension($row)->setRowHeight($altura);

    $row++;
};

foreach ($arrData as $seccion) {

    $agregarEncabezado(
        'Sección: '.$seccion['codigo'].' - '.$seccion['nombre'],
        $seccion['total']
    );

    foreach ($seccion['dependencias'] as $dependencia) {

        $agregarEncabezado(
            'Dependencia: '.$dependencia['codigo'].' - '.$dependencia['nombre'],
            $dependencia['total']
        );

        $agregarColumnas();

        foreach ($dependencia['cuentas'] as $cuenta) {

            if ($cuenta['tipo'] == 'C') {
                $rubro = $cuenta['rubro'];
                $nombre = $cuenta['nombre_rubro'];
            } else {
                $rubro = $cuenta['codigo'];
                $nombre = $cuenta['nombre'];
            }

            $agregarFila(
                $rubro,
                $nombre,
                $cuenta['valor'] ?? 0,
                $cuenta['tipo']
            );
        }
    }
}

$hoja->getStyle('A1:C2')->getFont()->setBold(true);

$hoja->getStyle('A1:C2')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
$hoja->getStyle('A1:C1')->getFill()
    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
    ->getStartColor()
    ->setRGB($colores['primary']['hex']);

$hoja->getStyle('A1:C1')->getFont()->getColor()->setRGB( $colores['white']['hex']);

$hoja->getStyle('A1:C2')->applyFromArray($borders);

$hoja->getColumnDimension('A')->setWidth(25);
$hoja->getColumnDimension('B')->setWidth(65);
$hoja->getColumnDimension('C')->setWidth(28);

$hoja->getStyle("A1:C$row")->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);


header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
header('Cache-Control: max-age=0');

$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');

?>
