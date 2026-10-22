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
        ->mergeCells('A1:X1')
        ->mergeCells('A2:X2')
        ->mergeCells('B3:X3')
        ->mergeCells('B4:X4')
        ->mergeCells('B5:X5')
        ->mergeCells('B6:X6')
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
        -> getStyle ('A4:X4')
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
        $formato = "#,##0.00";
        $objPHPExcel->getSheet(0)
        ->setCellValue('A7', 'Tipo')
        ->setCellValue('B7', "Empleado")
        ->setCellValue('C7', "CC/NIT")
        ->setCellValue('D7', "Básico")
        ->setCellValue('E7', "Días liquidados")
        ->setCellValue('F7', "IBC")
        ->setCellValue('G7', "Base parafiscales")
        ->setCellValue('H7', "Base ARP")
        ->setCellValue('I7', "ARP")
        ->setCellValue('J7', "Salud empleado")
        ->setCellValue('K7', "Salud empresa")
        ->setCellValue('L7', "Total salud")
        ->setCellValue('M7', "Pensión empleado")
        ->setCellValue('N7', "FSP")
        ->setCellValue('O7', "Pensión empresa")
        ->setCellValue('P7', "Total pensión")
        ->setCellValue('Q7', "CCF")
        ->setCellValue('R7', "SENA")
        ->setCellValue('S7', "ICBF")
        ->setCellValue('T7', "Inst.Técnico")
        ->setCellValue('U7', "ESAP")
        ->setCellValue('V7', "Neto empresa")
        ->setCellValue('W7', "Neto empleado")
        ->setCellValue('X7', "Neto");
        $objPHPExcel-> getSheet (0)
            -> getStyle ("A7:K7")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('99ddff');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("M7:O7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
        
        $objPHPExcel-> getSheet (0)
        -> getStyle ("P7:U7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("L7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("P7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("V7:X7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');

        $objPHPExcel->getSheet(0)->getStyle("A7:X7")->getFont()->setBold(true);
        $objPHPExcel->getSheet(0)->getStyle('A1:X1')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A2:X2')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A3:X3')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A4:X4')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A5:X5')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A6:X6')->applyFromArray($borders);
        $objPHPExcel->getSheet(0)->getStyle('A7:X7')->applyFromArray($borders);

        $objPHPExcel->getSheet(0)->getStyle("A1")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A3")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A4")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A5")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("A6")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("L7")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("P7")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("V7:X7")->getFont()->getColor()->setRGB("ffffff");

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
                ->setCellValueExplicit ("F$row", $data['valor_ibc'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("G$row", $data['valor_ibc_para'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("H$row", $data['valor_ibc_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("I$row", $data['valor_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("J$row", $data['valor_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("K$row", $data['valor_salud_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("L$row", $data['valor_total_salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("M$row", $data['valor_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("N$row", $data['valor_fondo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("O$row", $data['valor_pension_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("P$row", $data['valor_total_pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("Q$row", $data['valor_aporte_ccf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("R$row", $data['valor_aporte_sena'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("S$row", $data['valor_aporte_icbf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("T$row", $data['valor_aporte_inst'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("U$row", $data['valor_aporte_esap'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("V$row", $data['valor_neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("W$row", $data['valor_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("X$row", $data['resultado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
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
                $objPHPExcel->getSheet(0)->getStyle("O$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("P$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("Q$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("R$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("S$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("T$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("U$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("V$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("W$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("X$row")->getNumberFormat()->setFormatCode($formato);
                
            }else{
                $objPHPExcel->getSheet(0)
                ->mergeCells("A$row:H$row")
                ->setCellValue("A$row", "Total")
                ->setCellValueExplicit ("I$row", $data['total']['total_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("J$row", $data['total']['valor_total_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("K$row", $data['total']['total_salud_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("L$row", $data['total']['total_salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("M$row", $data['total']['valor_total_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("N$row", $data['total']['valor_total_fondo_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("O$row", $data['total']['total_pension_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("P$row", $data['total']['total_pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("Q$row", $data['total']['total_aporte_ccf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("R$row", $data['total']['total_aporte_sena'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("S$row", $data['total']['total_aporte_icbf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("T$row", $data['total']['total_aporte_inst'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("U$row", $data['total']['total_aporte_esap'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("V$row", $data['total']['total_neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("W$row", $data['total']['total_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("X$row", $data['total']['total_resultado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                $objPHPExcel->getSheet(0)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("J$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("L$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("M$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("N$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("O$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("P$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("Q$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("R$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("S$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("T$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("U$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("V$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("W$row")->getNumberFormat()->setFormatCode($formato);
                $objPHPExcel->getSheet(0)->getStyle("X$row")->getNumberFormat()->setFormatCode($formato);

                $objPHPExcel-> getSheet (0)
                -> getStyle ("A$row:T$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $objPHPExcel->getSheet(0)->getStyle("A$row")->getFont()->setBold(true);

                $objPHPExcel-> getSheet (0)
                -> getStyle ("L$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('2563eb');
                $objPHPExcel-> getSheet (0)
                -> getStyle ("P$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('2563eb');
                $objPHPExcel-> getSheet (0)
                -> getStyle ("V$row:X$row")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('2563eb');

                $objPHPExcel->getSheet(0)->getStyle("L$row")->getFont()->getColor()->setRGB("ffffff");
                $objPHPExcel->getSheet(0)->getStyle("P$row")->getFont()->getColor()->setRGB("ffffff");
                $objPHPExcel->getSheet(0)->getStyle("V$row:X$row")->getFont()->getColor()->setRGB("ffffff");

                $objPHPExcel->getSheet(0)->getStyle("L$row")->getFont()->setBold(true);
                $objPHPExcel->getSheet(0)->getStyle("P$row")->getFont()->setBold(true);
                $objPHPExcel->getSheet(0)->getStyle("V$row:X$row")->getFont()->setBold(true);
            }
            
            $objPHPExcel->getSheet(0)->getStyle("A$row:X$row")->applyFromArray($borders);
            $row++;
        }

        $objPHPExcel->getSheet(0)
        ->mergeCells("A$row:H$row")
        ->setCellValue("A$row", "Neto")
        ->setCellValueExplicit ("I$row", $arrNeto['neto_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("J$row", $arrNeto['valor_neto_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("K$row", $arrNeto['neto_salud_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("L$row", $arrNeto['valor_neto_salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("M$row", $arrNeto['valor_neto_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("N$row", $arrNeto['valor_neto_fondo_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("O$row", $arrNeto['neto_pension_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("P$row", $arrNeto['valor_neto_pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("Q$row", $arrNeto['neto_ccf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("R$row", $arrNeto['neto_sena'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("S$row", $arrNeto['neto_icbf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("T$row", $arrNeto['neto_inst'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("U$row", $arrNeto['neto_esap'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("V$row", $arrNeto['neto_total_pagado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("W$row", $arrNeto['neto_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
        ->setCellValueExplicit ("X$row", $arrNeto['neto_resultado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

        $objPHPExcel->getSheet(0)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("J$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("L$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("M$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("N$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("O$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("P$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("Q$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("R$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("S$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("T$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("U$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("V$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("W$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(0)->getStyle("X$row")->getNumberFormat()->setFormatCode($formato);

        $objPHPExcel-> getSheet (0)
        -> getStyle ("A$row:T$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
        $objPHPExcel->getSheet(0)->getStyle("A$row")->getFont()->setBold(true);

        $objPHPExcel-> getSheet (0)
        -> getStyle ("L$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("P$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');
        $objPHPExcel-> getSheet (0)
        -> getStyle ("V$row:X$row")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');

        $objPHPExcel->getSheet(0)->getStyle("L$row")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("P$row")->getFont()->getColor()->setRGB("ffffff");
        $objPHPExcel->getSheet(0)->getStyle("V$row:X$row")->getFont()->getColor()->setRGB("ffffff");

        $objPHPExcel->getSheet(0)->getStyle("L$row")->getFont()->setBold(true);
        $objPHPExcel->getSheet(0)->getStyle("P$row")->getFont()->setBold(true);
        $objPHPExcel->getSheet(0)->getStyle("V$row:X$row")->getFont()->setBold(true);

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
        $objPHPExcel->getSheet(0)->getColumnDimension('O')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('P')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('Q')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('R')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('S')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('T')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('U')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('V')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('W')->setAutoSize(true);
        $objPHPExcel->getSheet(0)->getColumnDimension('X')->setAutoSize(true);

        $objPHPExcel->getSheet(0)->getStyle("A$row:X$row")->applyFromArray($borders);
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
        ->setCellValue('F7', "Días")
        ->setCellValue('G7', "CCF")
        ->setCellValue('H7', "SENA")
        ->setCellValue('I7', "ICBF")
        ->setCellValue('J7', "Inst.técnico")
        ->setCellValue('K7', "ESAP")
        ->setCellValue('L7', "Neto a pagar");
        $objPHPExcel->getSheet(1)->getColumnDimension("A7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("B7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("C7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("D7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("E7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("F7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("G7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("H7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("I7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("J7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("K7")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("L7")->setAutoSize(true);

        $arrCabecera = $arrDataNomina[0];
        $col = "G";

        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Total devengado");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "ARP");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Salud empleado");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Salud empresa");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Total salud");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Pensión empleado");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "FSP");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Pensión empresa");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Total pensión");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "CCF");
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "SENA");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "ICBF");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Inst. Técnico");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "ESAP");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Neto empresa");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Neto empleado");
        $objPHPExcel->getSheet(1)->getColumnDimension($col)->setAutoSize(true);
        $col++;
        $objPHPExcel->getSheet(1)->setCellValue($col."7", "Neto");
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
        -> getStyle ("K7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');
        $objPHPExcel->getSheet(1)->getStyle("K7")->getFont()->getColor()->setRGB("ffffff");

        $objPHPExcel-> getSheet (1)
        -> getStyle ("O7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');
        $objPHPExcel->getSheet(1)->getStyle("O7")->getFont()->getColor()->setRGB("ffffff");

        $objPHPExcel-> getSheet (1)
        -> getStyle ("U7:W7")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('2563eb');
        $objPHPExcel->getSheet(1)->getStyle("U7:W7")->getFont()->getColor()->setRGB("ffffff");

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

            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['devengado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['devengado']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['arl']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['salud_empleado']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['salud_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['salud_empresa']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['total_salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['total_salud']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['pension_empleado']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['fondo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['fondo']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['pension_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['pension_empresa']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['total_pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['total_pension']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['ccf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['ccf']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['sena'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['sena']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['icbf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['icbf']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['inst'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['inst']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['esap'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['esap']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['neto_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['neto_empresa']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['neto_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['neto_empleado']);
            $col++;
            $objPHPExcel->getSheet(1)
                    ->setCellValueExplicit ($col.$row, $data['neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
            $arrColumnas = validarColumna($col,$data,$arrColumnas,$data['neto']);
            $objPHPExcel->getSheet(1)->getStyle("A$row:".$col.$row)->applyFromArray($borders);
            $objPHPExcel->getSheet(1)->getStyle("E$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("G$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("H$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("J$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("L$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("M$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("N$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("O$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("P$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("Q$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("R$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("T$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("U$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("V$row")->getNumberFormat()->setFormatCode($formato);
            $objPHPExcel->getSheet(1)->getStyle("W$row")->getNumberFormat()->setFormatCode($formato);
            $row++;
        }
        $objPHPExcel->getSheet(1)->getColumnDimension("A")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("B")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("E")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("G")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("H")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("I")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("J")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("K")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("L")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("M")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("N")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("O")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("P")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("Q")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("R")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("T")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("U")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("V")->setAutoSize(true);
        $objPHPExcel->getSheet(1)->getColumnDimension("W")->setAutoSize(true);
        $objPHPExcel->getSheet(1)
        ->mergeCells("A$row:F$row")
        ->setCellValue("A$row", "Total");
        $objPHPExcel->getSheet(1)->getStyle("G$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("H$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("I$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("J$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("K$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("L$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("M$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("N$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("O$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("P$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("Q$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("R$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("T$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("U$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("V$row")->getNumberFormat()->setFormatCode($formato);
        $objPHPExcel->getSheet(1)->getStyle("W$row")->getNumberFormat()->setFormatCode($formato);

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
        //dep($arrColumnas);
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
            $intTotalSaludEmpresa = 0;
            $intTotalPensionEmpresa =0;
            $intTotalSaludEmpleado = 0;
            $intTotalPensionEmpleado =0;
            $intTotalSalud = 0;
            $intTotalPension = 0;
            $intTotalFsp = 0;
            $intTotalRetencion = 0;
            $intTotalDescuentos = 0;
            $intTotalDevengado = 0;
            $intTotalArl = 0;
            $intTotalEmpleado = 0;
            $intTotalResultado = 0;
            $intTotalCcf =0;
            $intTotalSena =0;
            $intTotalIcbf =0;
            $intTotalInst =0;
            $intTotalEsap =0;
            //Pagos
            for ($j=0; $j < $totalColumnas; $j++) {
                $columna = $arrColumnasNomina[$j];
                $arrColumnaEmpleado = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($columna){
                    return $e['tipo_pago'] == $columna && $e['valor_neto'] != 0;
                }))[0];
                $arrColumnaValor = array_values(array_filter(is_array($data ?? null) ? $data : [],function($e)use($columna,$fila){
                    return $e['tipo_pago'] == $columna && $fila == $e['documento'] && $e['valor_neto'] != 0;
                }));
                foreach($arrColumnaValor as $det){
                    $intTotalSaludEmpresa +=$det['valor_salud_empresa'];
                    $intTotalPensionEmpresa +=$det['valor_pension_empresa'];
                    $intTotalSaludEmpleado +=$det['salud_empleado'];
                    $intTotalPensionEmpleado +=$det['pension_empleado'];
                    $intTotalFsp +=$det['fondo_empleado'];
                    $intTotalCcf +=$det['valor_aporte_ccf'];
                    $intTotalSena +=$det['valor_aporte_sena'];
                    $intTotalIcbf +=$det['valor_aporte_icbf'];
                    $intTotalInst +=$det['valor_aporte_inst'];
                    $intTotalEsap +=$det['valor_aporte_esap'];
                    $intTotalArl +=$det['valor_arl'];
                    $intTotalDevengado +=$det['total'];
                    $intTotalEmpleado +=$det['valor_empleado'];
                    $intTotalResultado +=$det['resultado'];
                }
            }
            $intTotalPension = $intTotalPensionEmpresa+$intTotalPensionEmpleado+$intTotalFsp;
            $intTotalSalud = $intTotalSaludEmpresa+$intTotalSaludEmpleado;
            $intTotalDescuentos = $intTotalSaludEmpresa+$intTotalPensionEmpresa+$intTotalCcf+$intTotalSena+$intTotalIcbf+$intTotalInst+$intTotalEsap+$intTotalArl;
            $arrFilaEmpleado['devengado'] = $intTotalDevengado;
            $arrFilaEmpleado['arl'] = $intTotalArl;
            $arrFilaEmpleado['salud_empresa'] = $intTotalSaludEmpresa;
            $arrFilaEmpleado['salud_empleado'] = $intTotalSaludEmpleado;
            $arrFilaEmpleado['pension_empresa']= $intTotalPensionEmpresa;
            $arrFilaEmpleado['pension_empleado'] = $intTotalPensionEmpleado;
            $arrFilaEmpleado['total_salud'] = $intTotalSalud;
            $arrFilaEmpleado['total_pension'] = $intTotalPension;
            $arrFilaEmpleado['fondo'] = $intTotalFsp;
            $arrFilaEmpleado['ccf'] = $intTotalCcf;
            $arrFilaEmpleado['sena'] = $intTotalSena;
            $arrFilaEmpleado['icbf'] = $intTotalIcbf;
            $arrFilaEmpleado['inst'] = $intTotalInst;
            $arrFilaEmpleado['esap'] = $intTotalEsap;
            $arrFilaEmpleado['neto_empresa'] = $intTotalDescuentos;
            $arrFilaEmpleado['neto_empleado'] = $intTotalEmpleado;
            $arrFilaEmpleado['neto'] = $intTotalResultado;
            array_push($arrData,$arrFilaEmpleado);
        }
        return $arrData;
    }
?>