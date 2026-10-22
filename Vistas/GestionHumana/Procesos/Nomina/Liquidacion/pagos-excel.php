<?php
    
    $strNombreArchivo = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $arrData = $data['liquidacion']['data'];

    if(!empty($arrData)){
        $request = configBasica();
        $strNit = $request['nit'];
        $strRazon = $request['razonsocial'];
        $intId = intval($arrData['id']);
        $arrFecha = explode("-",$arrData['fecha']);
        $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
        $strMes = strClean($arrData['mes']);
        $intVigencia = intval($arrData['vigencia']);
        $fileName = $strNombreArchivo.".xlsx";
        $arrDet = $arrData['detalle']['liquidacion'];
        $arrNeto = $arrData['detalle']['neto'];

        $formato = "#,##0.00";
        $objPHPExcel = new PHPExcel();
        $objPHPExcel->createSheet(1);
        $objPHPExcel->createSheet(2);
        $objPHPExcel->getSheet(0)->setTitle("Liquidacion");
        $objPHPExcel->getSheet(1)->setTitle("Nómina");

        $objPHPExcel->getSheet(0)->getStyle('A:J')->applyFromArray(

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

        //----Cuerpo de Documento----
        $objPHPExcel->getSheet(0)
        ->mergeCells('A1:N1')
        ->mergeCells('A2:N2')
        ->mergeCells('B3:N3')
        ->mergeCells('B4:N4')
        ->mergeCells('B5:N5')
        ->mergeCells('B6:N6')
        ->setCellValue('A1', "$strModulo - $strRazon")
        ->setCellValue('A2', "$strTitulo")
        ->setCellValue('A3', 'CÓDIGO')
        ->setCellValue('A4', 'FECHA')
        ->setCellValue('A5', 'VIGENCIA')
        ->setCellValue('A6', 'MES')
        ->setCellValue('B3', $intId)
        ->setCellValue('B4', $strFecha)
        ->setCellValue('B5', $intVigencia)
        ->setCellValue('B6', $strMes);
        $objPHPExcel-> getSheet (0)
        -> getStyle ("A3")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("A4")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("A5")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("A6")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("A1:A2")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ('000000');
        $objPHPExcel-> getSheet (0)
        -> getStyle ('A1:A2')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
        $objPHPExcel-> getSheet (0)
        -> getStyle ('A4:j4')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) );
        $objPHPExcel-> getSheet (0)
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
        $objPHPExcel->getSheet(0)
        ->setCellValue('A7', 'Tipo')
        ->setCellValue('B7', "Empleado")
        ->setCellValue('C7', "CC/NIT")
        ->setCellValue('D7', "Básico")
        ->setCellValue('E7', "Días liquidados")
        ->setCellValue('F7', "Valor")
        ->setCellValue('G7', "IBC")
        ->setCellValue('H7', "Salud")
        ->setCellValue('I7', "Pensión")
        ->setCellValue('J7', "FSP")
        ->setCellValue('K7', "Retencion en la fuente")
        ->setCellValue('L7', "Otras deducciones")
        ->setCellValue('M7', "Total deducciones")
        ->setCellValue('N7', "Neto a pagar");
        $objPHPExcel-> getSheet (0)
            -> getStyle ("A7:N7")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('99ddff');

        $objPHPExcel->getSheet(0)->getStyle("A7:N7")->getFont()->setBold(true);
        $objPHPExcel->getSheet(0)->getStyle('A1:N1')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A2:N2')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A3:N3')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A4:N4')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A5:N5')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A6:N6')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A7:N7')->applyFromArray($borders);

        $objPHPExcel->getSheet(0)->getStyle("A1")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A3")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A4")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A5")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A6")->getFont()->getColor()->setRGB("ffffff");

        $objPHPExcel->getSheet(0)->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getSheet(0)->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getSheet(0)->getStyle("A5")->getFont()->setBold(true);
        $objPHPExcel->getSheet(0)->getStyle("A6")->getFont()->setBold(true);

        $row = 8;
        foreach ($arrDet as $data) {
            if($data['type']=="det"){
                $objPHPExcel->getSheet(0)
                ->setCellValueExplicit ("A$row", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("B$row", $data['nombre_tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("C$row", $data['documento'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("D$row", $data['salario'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("E$row", $data['dias'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("F$row", $data['total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("G$row", $data['valor_ibc'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("H$row", $data['valor_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("I$row", $data['valor_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("J$row", $data['valor_fondo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("K$row", $data['valor_retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("L$row", $data['valor_descuento'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("M$row", $data['valor_total_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("N$row", $data['valor_neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

                $objPHPExcel->getSheet(0)->getStyle("D$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("F$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("G$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("H$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("J$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("L$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("M$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("N$row")->getNumberFormat()->setFormatCode($formato);
            }else{
                $objPHPExcel->getSheet(0)
                ->mergeCells("A$row:E$row")
                ->setCellValue("A$row", "Total")
                ->setCellValueExplicit ("F$row", $data['total']['total_valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("G$row", $data['total']['total_base_ibc'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("H$row", $data['total']['total_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("I$row", $data['total']['total_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("J$row", $data['total']['total_fondo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("K$row", $data['total']['total_retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("L$row", $data['total']['total_otros_desc'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("M$row", $data['total']['total_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("N$row", $data['total']['total_neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                $objPHPExcel->getSheet(0)->getStyle("F$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("G$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("H$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("J$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("L$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("M$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("N$row")->getNumberFormat()->setFormatCode($formato);

                $objPHPExcel-> getSheet (0)
                -> getStyle ("A$row:N$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $objPHPExcel->getSheet(0)->getStyle("A$row")->getFont()->setBold(true);
            }
            $objPHPExcel->getSheet(0)->getStyle("A$row:N$row")->applyFromArray($borders);
            $row++;
        }

        $objPHPExcel->getSheet(0)
        ->mergeCells("A$row:E$row")
        ->setCellValue("A$row", "Neto")
        ->setCellValueExplicit ("F$row", $arrNeto['neto_devengado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("G$row", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("H$row", $arrNeto['neto_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("I$row", $arrNeto['neto_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("J$row", $arrNeto['neto_fsp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("K$row", $arrNeto['neto_retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("K$row", $arrNeto['neto_otros_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$row", $arrNeto['neto_total_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$row", $arrNeto['neto_total_pagado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
        $objPHPExcel->getSheet(0)->getStyle("F$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("G$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("H$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("J$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("L$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("M$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("N$row")->getNumberFormat()->setFormatCode($formato);

        $objPHPExcel-> getSheet (0)
        -> getStyle ("A$row:N$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');

        $objPHPExcel->getSheet(0)->getColumnDimension('A')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('B')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('C')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('D')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('E')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('F')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('G')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('H')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('I')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('J')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('K')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('L')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('M')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('N')->setAutoSize(true);

        $objPHPExcel->getSheet(0)->getStyle("A$row:N$row")->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle("A$row")->getFont()->setBold(true);




        //Nómina
        $arrDataNomina = orderNomina($arrDet);
        $objPHPExcel-> getSheet (1)
        -> getStyle ('B3')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_LEFT ,) );
        $objPHPExcel-> getSheet (1)
        -> getStyle ('B4')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_LEFT ,) );
        $objPHPExcel-> getSheet (1)
        -> getStyle ('B5')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_LEFT ,) );
        $objPHPExcel-> getSheet (1)
        -> getStyle ('B6')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_LEFT ,) );
        $objPHPExcel-> getSheet (1)
        -> getStyle ("A3")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (1)
        -> getStyle ("A4")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (1)
        -> getStyle ("A5")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (1)
        -> getStyle ("A6")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (1)
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');
        $objPHPExcel-> getSheet (1)
        -> getStyle ("A1:A2")
        -> getFont ()
        -> setBold ( true )
        -> setName ( 'Verdana' )
        -> setSize ( 10 )
        -> getColor ()
        -> setRGB ('000000');
        $objPHPExcel-> getSheet (1)
        -> getStyle ('A1:A2')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
        $objPHPExcel-> getSheet (1)
        -> getStyle ("A2")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID);

        $objPHPExcel->getSheet(1)
        ->setCellValue('A7', 'Documento')
        ->setCellValue('B7', "Nombres y apellidos")
        ->setCellValue('C7', "Cargo")
        ->setCellValue('D7', "Sector")
        ->setCellValue('E7', "Básico")
        ->setCellValue('F7', "Días");
        $objPHPExcel->getSheet(1)->getColumnDimension("A7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("B7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("C7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("D7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("E7")->setAutoSize(true);

        $arrCabecera = $arrDataNomina[0];
        $arrPagos = $arrCabecera['columnas'];
        $arrDescuentos = $arrCabecera['columnas_descuentos'];
        $col = "G";
        foreach ($arrPagos as $det) {
            $objPHPExcel->getSheet(1)->setCellValue($col."7", "$det[nombre]");
            $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
            $col++;

        }
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Total devengado");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Salud");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Pensión");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "FSP");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Retención en la fuente");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        foreach ($arrDescuentos as $det) {
            $objPHPExcel->getSheet(1)->setCellValue($col."7", "$det[nombre]");
            $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
            $col++;
        }
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Total deducidos");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Neto a pagar");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);

        $objPHPExcel->getSheet(1)
        ->mergeCells('A1:'.$col.'1')
        ->mergeCells('A2:'.$col.'2')
        ->mergeCells('B3:'.$col.'3')
        ->mergeCells('B4:'.$col.'4')
        ->mergeCells('B5:'.$col.'5')
        ->mergeCells('B6:'.$col.'6')
        ->setCellValue('A1', 'GESTIÓN HUMANA - '.$strRazon)
        ->setCellValue('A2', 'NÓMINA')
        ->setCellValue('A3', 'CÓDIGO')
        ->setCellValue('A4', 'FECHA')
        ->setCellValue('A5', 'VIGENCIA')
        ->setCellValue('A6', 'MES')
        ->setCellValue('B3', $intId)
        ->setCellValue('B4', $strFecha)
        ->setCellValue('B5', $intVigencia)
        ->setCellValue('B6', $strMes);
        $objPHPExcel-> getSheet (1)
            -> getStyle ("A7:".$col."7")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('99ddff');
        $objPHPExcel-> getSheet (1)
        -> getStyle ('A4:'.$col.'4')
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) );



        $objPHPExcel->getSheet(1)->getStyle('A7:'.$col.'7')->getFont()->setBold(true);
        $objPHPExcel->getSheet(1)->getStyle('A1:'.$col.'1')->applyFromArray($borders);
        $objPHPExcel->getSheet(1)->getStyle('A2:'.$col.'2')->applyFromArray($borders);
        $objPHPExcel->getSheet(1)->getStyle('A3:'.$col.'3')->applyFromArray($borders);
        $objPHPExcel->getSheet(1)->getStyle('A4:'.$col.'4')->applyFromArray($borders);
        $objPHPExcel->getSheet(1)->getStyle('A5:'.$col.'5')->applyFromArray($borders);
        $objPHPExcel->getSheet(1)->getStyle('A6:'.$col.'6')->applyFromArray($borders);
        $objPHPExcel->getSheet(1)->getStyle('A7:'.$col.'7')->applyFromArray($borders);

        $objPHPExcel->getSheet(1)->getStyle("A1")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(1)->getStyle("A3")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(1)->getStyle("A4")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(1)->getStyle("A5")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(1)->getStyle("A6")->getFont()->getColor()->setRGB("ffffff");

        $objPHPExcel->getSheet(1)->getStyle("A3")->getFont()->setBold(true);
        $objPHPExcel->getSheet(1)->getStyle("A4")->getFont()->setBold(true);
        $objPHPExcel->getSheet(1)->getStyle("A5")->getFont()->setBold(true);
        $objPHPExcel->getSheet(1)->getStyle("A6")->getFont()->setBold(true);


        $row = 8;
        $arrColumnas = [];
        foreach ($arrDataNomina as $data) {
            $col = "G";
            $objPHPExcel->getSheet(1)
                ->setCellValueExplicit ("A$row", $data['documento'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("B$row", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("C$row", $data['cargo'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("D$row", $data['sector'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("E$row", $data['salario'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("F$row", $data['dias'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $objPHPExcel->getSheet(1)->getStyle("E$row")->getNumberFormat()->setFormatCode($formato);
            foreach ($data['columnas'] as $det) {
                $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $det['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                $arrColumnas = validarColumna($col,$det,$arrColumnas);
                $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
                $col++;
            }
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['devengado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['devengado']);
            $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['salud']);
            $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['pension']);
            $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['fsp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['fsp']);
            $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['retencion']);
            $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
            $col++;

            foreach ($data['columnas_descuentos'] as $det) {
                $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $det['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                $arrColumnas = validarColumna($col,$det,$arrColumnas);
                $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
                $col++;
            }
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['descuentos']);
            $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $objPHPExcel->getSheet(1)->getStyle("A$row:".$col.$row)->applyFromArray($borders);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['neto']);
            $objPHPExcel->getSheet(1)->getStyle($col.$row)->getNumberFormat()->setFormatCode($formato);
            $row++;
        }
        $objPHPExcel->getSheet(1)->getColumnDimension("A")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("B")->setAutoSize(true);
        $objPHPExcel->getSheet(1)
        ->mergeCells("A$row:F$row")
        ->setCellValue("A$row", "Total");
        $objPHPExcel->getSheet(1)->getStyle("A$row:".$col.$row)->getNumberFormat()->setFormatCode($formato);

        $objPHPExcel-> getSheet (1)
        -> getStyle ("A$row")
        -> getAlignment ()
        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_RIGHT ,) );

        $objPHPExcel-> getSheet (1)
        -> getStyle ("A$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('3399cc');

        $objPHPExcel->getSheet(1)->getStyle("A$row:".$arrColumnas[count(is_array($arrColumnas ?? null) ? $arrColumnas : [])-1]['columna'].$row)->applyFromArray($borders);
        $objPHPExcel->getSheet(1)->getStyle("A$row:".$arrColumnas[count(is_array($arrColumnas ?? null) ? $arrColumnas : [])-1]['columna'].$row)->getFont()->setBold(true);
        $objPHPExcel->getSheet(1)->getStyle("A$row")->getFont()->getColor()->setRGB("ffffff");
        foreach ($arrColumnas as $det) {
            $objPHPExcel->getSheet(1)
            ->setCellValueExplicit ($det['columna'].$row, $det['total'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
        }
        //dep($arrColumnas);exit;


        //----Guardar documento----
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0');
        $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
        $objWriter->save('php://output');
    }
    
    function validarColumna($col,$det,$arrColumnas,$valor=0){
        if(!empty($arrColumnas)){
            $flag = false;
            foreach ($arrColumnas as &$data) {
                if($col == $data['columna']){
                    $flag = true;
                    if($valor > 0){
                        $data['total']+=$valor;
                    }else{
                        $data['total']+=$det['valor'];
                    }
                    break;
                }
            }
            if(!$flag){
                array_push($arrColumnas,["columna"=>$col,"total"=>$valor > 0 ? $valor : $det['valor']]);
            }
        }else{
            array_push($arrColumnas,["columna"=>$col,"total"=>$valor > 0 ? $valor : $det['valor']]);
        }
        return $arrColumnas;
    }

    function orderNomina($data){
        $arrDescuentos = [];

        foreach ($data as $det) {
            $descuentos = $det['descuentos'];
            foreach ($descuentos as $desc) {
                array_push($arrDescuentos,$desc);
            }
        }

        $arrFilasNomina = array_values(array_unique(array_column($data,"documento")));
        $arrColumnasNomina = array_values(array_unique(array_column($data,"tipo_pago")));
        $arrColumnasNominaDesc = array_values(array_unique(array_column($arrDescuentos,"tipo_retencion")));

        sort($arrColumnasNomina,SORT_NUMERIC);
        sort($arrColumnasNominaDesc,SORT_NUMERIC);

        $totalFilas = count(is_array($arrFilasNomina ?? null) ? $arrFilasNomina : []);
        $totalColumnas = count(is_array($arrColumnasNomina ?? null) ? $arrColumnasNomina : []);
        $totalColumnasDescuentos = count(is_array($arrColumnasNominaDesc ?? null) ? $arrColumnasNominaDesc : []);
        $arrData = [];
        for ($i=0; $i < $totalFilas ; $i++) {

            $fila = $arrFilasNomina[$i];
            $arrFilaEmpleado = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($fila){
                return $e['documento'] == $fila && $e['valor_neto'] > 0 && strpos($e['nombre'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false;
            }))[0];

            $arrFilaEmpleado = [
                "id"=>$arrFilaEmpleado['id'],
                "documento"=>$arrFilaEmpleado['documento'],
                "nombre"=>$arrFilaEmpleado['nombre_tercero'],
                "cargo"=>$arrFilaEmpleado['cargo'],
                "sector"=>$arrFilaEmpleado['sector'],
                "salario"=>$arrFilaEmpleado['salario'],
                "dias"=>$arrFilaEmpleado['dias'],
                "sueldo"=>$arrFilaEmpleado['total'],
            ];

            $arrFilaEmpleado['columnas'] = [];
            $arrFilaEmpleado['columnas_descuentos'] = [];
            $intTotalSalud = 0;
            $intTotalPension =0;
            $intTotalFsp = 0;
            $intTotalRetencion = 0;
            $intTotalDescuentos = 0;
            $intTotalDevengado = 0;

            //Pagos
            for ($j=0; $j < $totalColumnas; $j++) {

                $columna = $arrColumnasNomina[$j];
                $arrColumnaEmpleado = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($columna){return $e['tipo_pago'] === $columna && $e['valor_neto'] != 0;}))[0];
                $arrColumnaValor = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($columna,$fila){return $e['tipo_pago'] === $columna && $fila === $e['documento'] && $e['valor_neto'] != 0;}));
                
                $valorTotal = 0;
                foreach($arrColumnaValor as $val){
                    $intTotalSalud +=$val['valor_salud_empleado'];
                    $intTotalPension +=$val['valor_pension_empleado'];
                    $intTotalFsp +=$val['valor_fondo'];
                    $intTotalRetencion +=$val['valor_retencion'];
                    $valorTotal+=$val['total'];
                }

                array_push($arrFilaEmpleado['columnas'],array(
                    "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                    "valor"=>$valorTotal,
                ));

                $intTotalDevengado +=$valorTotal;
            }

            //Descuentos
            for ($j=0; $j < $totalColumnasDescuentos; $j++) {

                $columna = $arrColumnasNominaDesc[$j];
                $arrColumnaEmpleado = array_values(array_filter(is_array($arrDescuentos ?? null) ? $arrDescuentos : [],function($e)use($columna){return $e['tipo_retencion'] === $columna;}))[0];
                $arrColumnaValor = array_values(array_filter(is_array($arrDescuentos ?? null) ? $arrDescuentos : [],function($e)use($columna,$fila){return $e['tipo_retencion'] === $columna && $fila === $e['tercero'];}));
                
                //Se valida cuando hay varios valores del mismo descuento
                if(count(is_array($arrColumnaValor ?? null) ? $arrColumnaValor : []) > 0){
                    $valorDescuento = 0;

                    foreach($arrColumnaValor as $descuento){ $valorDescuento+=$descuento['valor']; }

                    array_push($arrFilaEmpleado['columnas_descuentos'],array(
                        "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                        "valor"=>$valorDescuento,
                    ));
                    $intTotalDescuentos +=$valorDescuento;
                }else{
                    array_push($arrFilaEmpleado['columnas_descuentos'],array(
                        "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                        "valor"=>!empty($arrColumnaValor) ? $arrColumnaValor[0]['valor'] : 0,
                    ));
                    $intTotalDescuentos +=$arrColumnaValor[0]['valor'];
                }

            }

            $intTotalDescuentos = $intTotalSalud+$intTotalPension+$intTotalDescuentos+$intTotalFsp+$intTotalRetencion;
            $arrFilaEmpleado['salud'] = $intTotalSalud;
            $arrFilaEmpleado['pension'] = $intTotalPension;
            $arrFilaEmpleado['fsp'] = $intTotalFsp;
            $arrFilaEmpleado['retencion'] = $intTotalRetencion;
            $arrFilaEmpleado['descuentos'] =$intTotalDescuentos;
            $arrFilaEmpleado['devengado'] = $intTotalDevengado;
            $arrFilaEmpleado['neto'] = $intTotalDevengado-$intTotalDescuentos;
            array_push($arrData,$arrFilaEmpleado);
        }
        return $arrData;
    }
?>