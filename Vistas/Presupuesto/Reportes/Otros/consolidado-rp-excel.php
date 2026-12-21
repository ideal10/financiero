<?php
$filtros = $data["filtros"];
$filtrosNombres = $filtros["nombres"];
$fileName = $data["nombre_archivo"];
$arrData = $data["data"];
if(!empty($arrData)){
    $arrTotal = json_decode($_POST['total'],true);
    $request = configBasica();
    $strNit = $request['nit'];
    $strRazon = $request['razonsocial'];
    $arrArea = isset($filtrosNombres['area']) && $filtrosNombres['area'] != "undefined" ? json_decode($filtrosNombres['area'],true) : [];
    $arrDependencia = isset($filtrosNombres['dependencia']) && $filtrosNombres['dependencia'] != "undefined" ? json_decode($filtrosNombres['dependencia'],true) : [];
    $arrTipo = isset($filtrosNombres['tipo']) && $filtrosNombres['tipo'] != "undefined" ? json_decode($filtrosNombres['tipo'],true) : [];
    $strVigencia = $filtrosNombres['vigencia'] != "" ? strClean($filtrosNombres['vigencia']) : "Todas";
    $arrFechaInicial = explode("-",$filtros['fecha_inicial']);
    $arrFechaFinal = explode("-",$filtros['fecha_final']);
    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
    
    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:M')->applyFromArray(
        array(
            'alignment' => array(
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

    //----Cuerpo de Documento----
    $objPHPExcel->setActiveSheetIndex(0)
    ->mergeCells('A1:N1')
    ->mergeCells('A2:N2')
    ->mergeCells('B3:N3')
    ->mergeCells('B4:N4')
    ->mergeCells('B5:N5')
    ->mergeCells('B6:N6')
    ->mergeCells('B7:N7')
    ->setCellValue('A1', 'PRESUPUESTO - '.$strRazon)
    ->setCellValue('A2', 'CONSOLIDADO DE REGISTROS PRESUPUESTALES')
    ->setCellValue('A3', 'FECHA')
    ->setCellValue('A4', 'DEPENDENCIA')
    ->setCellValue('A5', 'VIGENCIA DEL GASTO')
    ->setCellValue('A6', 'TIPO')
    ->setCellValue('A7', 'AREA')
    ->setCellValue('B3', "Desde ".$strFechaInicial." hasta ".$strFechaFinal)
    ->setCellValue('B4', empty($arrDependencia) ? "Todas" : $arrDependencia['codigo']."-".$arrDependencia['nombre'])
    ->setCellValue('B5', $strVigencia)
    ->setCellValue('B6', empty($arrTipo) ? "Todas" : $arrTipo['codigo']."-".$arrTipo['nombre'])
    ->setCellValue('B7', empty($arrArea) ? "Todas" : $arrArea['codigo']."-".$arrArea['nombre']);
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A3")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('3399cc');
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A4")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('3399cc');
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A5")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('3399cc');
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A6")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('3399cc');
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A7")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('3399cc');
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A1")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('3399cc');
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
    -> getStyle ('A4:N4')
    -> getAlignment ()
    -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) );
    $objPHPExcel-> getActiveSheet ()
    -> getStyle ("A2")
    -> getFill ()
    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID);

    $borders = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => array('argb' => 'FF000000'),
            )
        ),
    );
    $objPHPExcel->setActiveSheetIndex(0)
    ->setCellValue('A8', 'RP')
    ->setCellValue('B8', "Rubro")
    ->setCellValue('C8', "Descripción")
    ->setCellValue('D8', "Fecha compromiso")
    ->setCellValue('E8', "CDP")
    ->setCellValue('F8', "Documento")
    ->setCellValue('G8', "Nombre")
    ->setCellValue('H8', "Objeto")
    ->setCellValue('I8', "Contrato")
    ->setCellValue('J8', "Compromiso")
    ->setCellValue('K8', "Obligaciones")
    ->setCellValue('L8', "Saldo compromiso")
    ->setCellValue('M8', "Pagos")
    ->setCellValue('N8', "Por pagar");
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A8:N8")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');

    $objPHPExcel->getActiveSheet()->getStyle("A8:N8")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle('A1:N1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:N2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:N3')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A4:N4')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A5:N5')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A6:N6')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A7:N7')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A8:N8')->applyFromArray($borders);

    $objPHPExcel->getActiveSheet()->getStyle("A1")->getFont()->getColor()->setRGB("ffffff");
    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->getColor()->setRGB("ffffff");
    $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->getColor()->setRGB("ffffff");
    $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->getColor()->setRGB("ffffff");
    $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->getColor()->setRGB("ffffff");
    $objPHPExcel->getActiveSheet()->getStyle("A7")->getFont()->getColor()->setRGB("ffffff");

    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle("A7")->getFont()->setBold(true);

    $row = 9;
    $totalRp = 0;
    $totalObligacion = 0;
    $totalSaldo = 0;
    $totalEgreso = 0;
    $totalPagar = 0;

    foreach ($arrData as $data) {
        $saldo = $data['valor_rp']-$data['valor_obligacion'];
        $deuda = $data['valor_obligacion']-$data['valor_egreso'];

        $totalRp += $data['valor_rp'];
        $totalObligacion += $data['valor_obligacion'];
        $totalSaldo +=  $data['valor_saldo'];
        $totalEgreso += $data['valor_egreso'];
        $totalPagar += $data['valor_pagar'];

        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValueExplicit ("A$row", $data['rp'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("B$row", $data['rubro'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("C$row", $data['descripcion'] ?? $data['nombre_rubro'] ?? '', PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("D$row", $data['fecha'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("E$row", $data['cdp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("F$row", $data['documento'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("G$row", $data['nombre_tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("H$row", $data['objeto'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("I$row", $data['contrato'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("J$row", $data['format_rp'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("K$row", $data['format_obligacion'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("L$row", $data["format_saldo"], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("M$row", $data['format_egreso'], PHPExcel_Cell_DataType :: TYPE_STRING)
        ->setCellValueExplicit ("N$row", $data["format_pagar"], PHPExcel_Cell_DataType :: TYPE_STRING);

        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("J$row:N$row")
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_RIGHT));

        $objPHPExcel->getActiveSheet()->getStyle("A$row:N$row")->applyFromArray($borders);
        $row++;
    }

    $objPHPExcel->setActiveSheetIndex(0)
    ->mergeCells("A$row:I$row")
    ->setCellValue("A$row","Total:")
    ->setCellValue("J$row",$totalRp)
    ->setCellValue("K$row",$totalObligacion)
    ->setCellValue("L$row",$totalSaldo)
    ->setCellValue("M$row",$totalEgreso)
    ->setCellValue("N$row",$totalPagar);

    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A$row:N$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
    $objPHPExcel->getActiveSheet()->getStyle("A$row:N$row")->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle("A$row:N$row")->getFont()->setBold(true);

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(50);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);

    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="'.$fileName.'.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
}
?>