<?php

$strFileName = $data['nombre_archivo'];
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'];
$arrData = $data['arrData'];
$strVigencia = $data['vigencia'];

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
$hoja->setTitle('Presupuesto Inversion');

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

$strSecciones = [];
$strDependencias = [];
$arrVigenciasGasto = [];

foreach ($arrData as $seccion) {

    $strSecciones[] = $seccion['codigo'].' - '.$seccion['nombre'];

    foreach ($seccion['dependencias'] as $dependencia) {

        $strDependencias[] = $dependencia['codigo'].' - '.$dependencia['nombre'];

        foreach ($dependencia['sectores'] as $sector) {
            foreach ($sector['programas'] as $programa) {
                foreach ($programa['subprogramas'] as $subprograma) {
                    foreach ($subprograma['productos'] as $producto) {
                        foreach ($producto['indicadores'] as $indicador) {
                            foreach ($indicador['rubros'] as $rubro) {

                                if (isset($rubro['vigencia_gasto']) && $rubro['vigencia_gasto'] !== '') {
                                    $arrVigenciasGasto[] = $rubro['vigencia_gasto'];
                                }

                            }
                        }
                    }
                }
            }
        }
    }
}

$strSecciones = implode(', ', array_unique($strSecciones));
$strDependencias = implode(', ', array_unique($strDependencias));

$arrVigenciasGasto = array_unique($arrVigenciasGasto);
$strVigenciasGasto = [];

foreach ($arrVigenciasGasto as $codigoVigenciaGasto) {

    $nombreVigencia = $codigoVigenciaGasto == '1'
        ? 'Vigencia actual'
        : 'Vigencia '.$codigoVigenciaGasto;

    $strVigenciasGasto[] = $codigoVigenciaGasto.' - '.$nombreVigencia;
}

$strVigenciasGasto = !empty($strVigenciasGasto)
    ? implode(', ', $strVigenciasGasto)
    : '';

$filtros = [
    ['Fecha', "Desde $strFechaInicial hasta $strFechaFinal"],
    ['Secciones', $strSecciones],
    ['Dependencias', $strDependencias],
    ['Vigencias del gasto', $strVigenciasGasto],
    ['Tipos', '2.3 - Inversión']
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
    $hoja->getStyle("A$row:C$row")->getAlignment()->setVertical( PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $hoja->getStyle("B$row:C$row")->getAlignment()->setWrapText(true);
    $altura = $calcularAltura([$filtro[0], $filtro[1]], [25, 90]);
    $hoja->getRowDimension($row)->setRowHeight($altura);

    $row++;
}

$row = 10;

$formatCodigo = function($codigo, $patron, $separador = '.') {

    $posicion = 0;
    $resultado = [];

    foreach ($patron as $longitud) {
        $resultado[] = substr((string)$codigo, $posicion, $longitud);
        $posicion += $longitud;
    }

    return implode($separador, $resultado);
};

$calcularTotalDependencia = function($dependencia) {

    $total = 0;

    foreach ($dependencia['sectores'] as $sector) {
        foreach ($sector['programas'] as $programa) {
            foreach ($programa['subprogramas'] as $subprograma) {
                foreach ($subprograma['productos'] as $producto) {
                    foreach ($producto['indicadores'] as $indicador) {
                        foreach ($indicador['rubros'] as $rubro) {
                            $total += (float)($rubro['valor'] ?? 0);
                        }
                    }
                }
            }
        }
    }

    return $total;
};

$agregarEncabezado = function($texto, $total) use ($hoja, &$row, $colores, $borders, $calcularAltura) {

    $hoja->mergeCells("A$row:B$row");

    $hoja->setCellValue("A$row", $texto);
    $hoja->setCellValue("C$row", 'Total: '.formatNum($total, 2, ',', '.'));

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
    $altura = $calcularAltura([$texto, 'Total: '.formatNum($total, 2, ',', '.')],[90, 28] );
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

$agregarFila = function($codigo, $nombre, $valor, $tipo = 'detalle') use ($hoja, &$row, $colores, $borders, $formato, $calcularAltura) {

    $hoja->setCellValue("A$row", (string)$codigo);
    $hoja->setCellValue("B$row", $nombre);
    $hoja->setCellValue("C$row", (float)($valor ?? 0));

    $hoja->getStyle("A$row:C$row")->applyFromArray($borders);
    $hoja->getStyle("A$row:C$row")->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $hoja->getStyle("A$row:B$row")->getAlignment()->setWrapText(true);
    $hoja->getStyle("A$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
    $hoja->getStyle("B$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
    $hoja->getStyle("C$row")->getNumberFormat()->setFormatCode($formato);
    $hoja->getStyle("C$row")->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

    if ($tipo == 'padre') {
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

    $altura = $calcularAltura([$codigo, $nombre, formatNum($valor ?? 0, 2, ',', '.')], [25, 65, 28]);

    $hoja->getRowDimension($row)->setRowHeight($altura);

    $row++;
};

foreach ($arrData as $seccion) {

    $totalSeccion = 0;

    foreach ($seccion['dependencias'] as $dependencia) {
        $totalSeccion += $calcularTotalDependencia($dependencia);
    }

    $agregarEncabezado(
        'Sección: '.$seccion['codigo'].' - '.$seccion['nombre'],
        $totalSeccion
    );

    foreach ($seccion['dependencias'] as $dependencia) {

        $totalDependencia = $calcularTotalDependencia($dependencia);

        $agregarEncabezado(
            'Dependencia: '.$dependencia['codigo'].' - '.$dependencia['nombre'],
            $totalDependencia
        );

        $agregarColumnas();

        foreach ($dependencia['sectores'] as $sector) {

            $agregarFila(
                $sector['codigo'],
                'sector: '.$sector['nombre'],
                $sector['valor'],
                'padre'
            );

            foreach ($sector['programas'] as $programa) {

                $agregarFila(
                    $formatCodigo($programa['codigo'], [2,2]),
                    'programa: '.$programa['nombre'],
                    $programa['valor'],
                    'padre'
                );

                foreach ($programa['subprogramas'] as $subprograma) {

                    $agregarFila(
                        $subprograma['codigo'],
                        'subprograma: '.$subprograma['nombre'],
                        $subprograma['valor'],
                        'padre'
                    );

                    foreach ($subprograma['productos'] as $producto) {

                        $agregarFila(
                            $formatCodigo($producto['codigo'], [2,2,3]),
                            'producto: '.$producto['nombre'],
                            $producto['valor'],
                            'padre'
                        );

                        foreach ($producto['indicadores'] as $indicador) {

                            $agregarFila(
                                $formatCodigo($indicador['codigo'], [2,2,3,2]),
                                'indicador: '.$indicador['nombre'],
                                $indicador['valor'],
                                'padre'
                            );

                            foreach ($indicador['rubros'] as $rubro) {

                                $agregarFila(
                                    $rubro['codigo'] ?? '',
                                    $rubro['nombre'] ?? '',
                                    $rubro['valor'] ?? 0,
                                    'detalle'
                                );
                            }
                        }
                    }
                }
            }
        }
    }
}

$hoja->getStyle('A1:C2')->getFont()->setBold(true);

$hoja->getStyle('A1:C2')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

$hoja->getStyle('A1:C1')->getFill()
    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
    ->getStartColor()
    ->setRGB($colores['primary']['hex']);

$hoja->getStyle('A1:C1')->getFont()->getColor()->setRGB($colores['white']['hex']);

$hoja->getStyle('A1:C2')->applyFromArray($borders);

$hoja->getColumnDimension('A')->setWidth(25);
$hoja->getColumnDimension('B')->setWidth(65);
$hoja->getColumnDimension('C')->setWidth(28);

$hoja->getStyle("A1:C$row")->getAlignment()->setVertical( PHPExcel_Style_Alignment::VERTICAL_CENTER);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
header('Cache-Control: max-age=0');

$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');

?>
