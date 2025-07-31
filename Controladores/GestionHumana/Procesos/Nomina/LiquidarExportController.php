<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class LiquidarExportController {
        public function validarColumna($col,$det,$arrColumnas,$valor=0){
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
        public function orderNomina($data){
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

            $totalFilas = count($arrFilasNomina);
            $totalColumnas = count($arrColumnasNomina);
            $totalColumnasDescuentos = count($arrColumnasNominaDesc);
            $arrData = [];
            for ($i=0; $i < $totalFilas ; $i++) {
                $fila = $arrFilasNomina[$i];
                $arrFilaEmpleado = array_values(array_filter($data,function($e)use($fila){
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
                    $arrColumnaEmpleado = array_values(array_filter($data,function($e)use($columna){return $e['tipo_pago'] == $columna && $e['valor_neto'] != 0;}))[0];
                    $arrColumnaValor = array_values(array_filter($data,function($e)use($columna,$fila){return $e['tipo_pago'] == $columna && $fila == $e['documento'] && $e['valor_neto'] != 0;}));
                    array_push($arrFilaEmpleado['columnas'],array(
                        "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                        "valor"=>!empty($arrColumnaValor) ? $arrColumnaValor[0]['total'] : 0,
                    ));
                    if(!empty($arrColumnaValor)){
                        $intTotalSalud +=$arrColumnaValor[0]['valor_salud_empleado'];
                        $intTotalPension +=$arrColumnaValor[0]['valor_pension_empleado'];
                        $intTotalFsp +=$arrColumnaValor[0]['valor_fondo'];
                        $intTotalRetencion +=$arrColumnaValor[0]['valor_retencion'];
                        $intTotalDevengado +=$arrColumnaValor[0]['total'];
                    }
                }
                //Descuentos
                for ($j=0; $j < $totalColumnasDescuentos; $j++) {
                    $columna = $arrColumnasNominaDesc[$j];
                    $arrColumnaEmpleado = array_values(array_filter($arrDescuentos,function($e)use($columna){return $e['tipo_retencion'] == $columna;}))[0];
                    $arrColumnaValor = array_values(array_filter($arrDescuentos,function($e)use($columna,$fila){return $e['tipo_retencion'] == $columna && $fila == $e['tercero'];}));
                    array_push($arrFilaEmpleado['columnas_descuentos'],array(
                        "nombre"=>ucfirst(strtolower($arrColumnaEmpleado['nombre'])),
                        "valor"=>!empty($arrColumnaValor) ? $arrColumnaValor[0]['valor'] : 0,
                    ));
                    if(!empty($arrColumnaValor)){
                        $intTotalDescuentos +=$arrColumnaValor[0]['valor'];
                    }
                }
                $intTotalDescuentos = $intTotalSalud+$intTotalPension+$intTotalDescuentos+$intTotalFsp;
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
        public function exportExcel(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $request = configBasica();
                    $strNit = $request['nit'];
                    $strRazon = $request['razonsocial'];
                    $intId = intval($arrData['id']);
                    $arrFecha = explode("-",$arrData['fecha']);
                    $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
                    $strMes = strClean($arrData['mes']);
                    $intVigencia = intval($arrData['vigencia']);
                    $fileName = "reporte_liquidacion_nomina_".$intVigencia."_".$strMes.".xlsx";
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
                    ->mergeCells('A1:Z1')
                    ->mergeCells('A2:Z2')
                    ->mergeCells('B3:Z3')
                    ->mergeCells('B4:Z4')
                    ->mergeCells('B5:Z5')
                    ->mergeCells('B6:Z6')
                    ->setCellValue('A1', 'GESTIÓN HUMANA - '.$strRazon)
                    ->setCellValue('A2', 'LIQUIDACIÓN DE NÓMINA')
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
                    ->setCellValue('H7', "Base parafiscales")
                    ->setCellValue('I7', "Base ARP")
                    ->setCellValue('J7', "ARP")
                    ->setCellValue('K7', "Salud empleado")
                    ->setCellValue('L7', "Salud empresa")
                    ->setCellValue('M7', "Total salud")
                    ->setCellValue('N7', "Pensión empleado")
                    ->setCellValue('O7', "Pensión empresa")
                    ->setCellValue('P7', "Total pensión")
                    ->setCellValue('Q7', "FSP")
                    ->setCellValue('R7', "Retencion en la fuente")
                    ->setCellValue('S7', "Otras deducciones")
                    ->setCellValue('T7', "Total deducciones")
                    ->setCellValue('U7', "Neto a pagar")
                    ->setCellValue('V7', "CCF")
                    ->setCellValue('W7', "SENA")
                    ->setCellValue('X7', "ICBF")
                    ->setCellValue('Y7', "Inst.Técnico")
                    ->setCellValue('Z7', "ESAP");
                    $objPHPExcel-> getSheet (0)
                        -> getStyle ("A7:Z7")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');

                    $objPHPExcel->getSheet(0)->getStyle("A7:Z7")->getFont()->setBold(true);
                    $objPHPExcel->getSheet(0)->getStyle('A1:Z1')->applyFromArray($borders);
                    $objPHPExcel->getSheet(0)->getStyle('A2:Z2')->applyFromArray($borders);
                    $objPHPExcel->getSheet(0)->getStyle('A3:Z3')->applyFromArray($borders);
                    $objPHPExcel->getSheet(0)->getStyle('A4:Z4')->applyFromArray($borders);
                    $objPHPExcel->getSheet(0)->getStyle('A5:Z5')->applyFromArray($borders);
                    $objPHPExcel->getSheet(0)->getStyle('A6:Z6')->applyFromArray($borders);
                    $objPHPExcel->getSheet(0)->getStyle('A7:Z7')->applyFromArray($borders);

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
                            ->setCellValueExplicit ("H$row", $data['valor_ibc_para'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("I$row", $data['valor_ibc_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("J$row", $data['valor_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("K$row", $data['valor_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("L$row", $data['valor_salud_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("M$row", $data['valor_total_salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("N$row", $data['valor_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("O$row", $data['valor_pension_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("P$row", $data['valor_total_pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("Q$row", $data['valor_fondo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("R$row", $data['valor_retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("S$row", $data['valor_descuento'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("T$row", $data['valor_total_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("U$row", $data['valor_neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("V$row", $data['valor_aporte_ccf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("W$row", $data['valor_aporte_sena'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("X$row", $data['valor_aporte_icbf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("Y$row", $data['valor_aporte_inst'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("Z$row", $data['valor_aporte_esap'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        }else{
                            $objPHPExcel->getSheet(0)
                            ->mergeCells("A$row:E$row")
                            ->setCellValue("A$row", "Total")
                            ->setCellValueExplicit ("F$row", $data['total']['total_valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("G$row", $data['total']['total_base_ibc'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("H$row", $data['total']['total_base_para'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("I$row", $data['total']['total_base_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("J$row", $data['total']['total_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("K$row", $data['total']['total_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("L$row", $data['total']['total_salud_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("M$row", $data['total']['total_salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("N$row", $data['total']['total_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("O$row", $data['total']['total_pension_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("P$row", $data['total']['total_pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("Q$row", $data['total']['total_fondo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("R$row", $data['total']['total_retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("S$row", $data['total']['total_otros_desc'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("T$row", $data['total']['total_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("U$row", $data['total']['total_neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("V$row", $data['total']['total_aporte_ccf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("W$row", $data['total']['total_aporte_sena'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("X$row", $data['total']['total_aporte_icbf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("Y$row", $data['total']['total_aporte_inst'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                            ->setCellValueExplicit ("Z$row", $data['total']['total_aporte_esap'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

                            $objPHPExcel-> getSheet (0)
                            -> getStyle ("A$row:Z$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('99ddff');
                            $objPHPExcel->getSheet(0)->getStyle("A$row")->getFont()->setBold(true);
                        }
                        $objPHPExcel->getSheet(0)->getStyle("A$row:Z$row")->applyFromArray($borders);
                        $row++;
                    }

                    $objPHPExcel->getSheet(0)
                    ->mergeCells("A$row:E$row")
                    ->setCellValue("A$row", "Neto")
                    ->setCellValueExplicit ("F$row", $arrNeto['neto_devengado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("G$row", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("H$row", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("I$row", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("J$row", $arrNeto['neto_arl'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("K$row", $arrNeto['neto_salud_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("L$row", $arrNeto['neto_salud_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("M$row", $arrNeto['neto_total_salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("N$row", $arrNeto['neto_pension_empleado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("O$row", $arrNeto['neto_pension_empresa'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("P$row", $arrNeto['neto_total_pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("Q$row", $arrNeto['neto_fsp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("R$row", $arrNeto['neto_retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("S$row", $arrNeto['neto_otros_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("T$row", $arrNeto['neto_total_descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("U$row", $arrNeto['neto_total_pagado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("V$row", $arrNeto['neto_ccf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("W$row", $arrNeto['neto_sena'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("X$row", $arrNeto['neto_icbf'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("Y$row", $arrNeto['neto_inst'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("Z$row", $arrNeto['neto_esap'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);

                    $objPHPExcel-> getSheet (0)
                    -> getStyle ("A$row:Z$row")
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
                    $objPHPExcel->getSheet(0)->getColumnDimension('Y')->setAutoSize(true);
                    $objPHPExcel->getSheet(0)->getColumnDimension('Z')->setAutoSize(true);

                    $objPHPExcel->getSheet(0)->getStyle("A$row:Z$row")->applyFromArray($borders);
                    $objPHPExcel->getSheet(0)->getStyle("A$row")->getFont()->setBold(true);




                    //Nómina
                    $arrDataNomina = $this->orderNomina($arrDet);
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

                        foreach ($data['columnas'] as $det) {
                            $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $det['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                            $arrColumnas = $this->validarColumna($col,$det,$arrColumnas);
                            $col++;
                        }
                        $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $data['devengado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $arrColumnas = $this->validarColumna($col,$data,$arrColumnas,$data['devengado']);
                        $col++;
                        $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $data['salud'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $arrColumnas = $this->validarColumna($col,$data,$arrColumnas,$data['salud']);
                        $col++;
                        $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $data['pension'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $arrColumnas = $this->validarColumna($col,$data,$arrColumnas,$data['pension']);
                        $col++;
                        $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $data['fsp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $arrColumnas = $this->validarColumna($col,$data,$arrColumnas,$data['fsp']);
                        $col++;
                        $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $data['retencion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $arrColumnas = $this->validarColumna($col,$data,$arrColumnas,$data['retencion']);
                        $col++;

                        foreach ($data['columnas_descuentos'] as $det) {
                            $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $det['valor'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                            $arrColumnas = $this->validarColumna($col,$det,$arrColumnas);
                            $col++;
                        }
                        $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $data['descuentos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $arrColumnas = $this->validarColumna($col,$data,$arrColumnas,$data['descuentos']);
                        $col++;
                        $objPHPExcel->getSheet(1)
                                ->setCellValueExplicit ($col.$row, $data['neto'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $objPHPExcel->getSheet(1)->getStyle("A$row:".$col.$row)->applyFromArray($borders);
                        $arrColumnas = $this->validarColumna($col,$data,$arrColumnas,$data['neto']);
                        $row++;
                    }
                    $objPHPExcel->getSheet(1)->getColumnDimension("A")->setAutoSize(true);
                    $objPHPExcel->getSheet(1)->getColumnDimension("B")->setAutoSize(true);
                    $objPHPExcel->getSheet(1)
                    ->mergeCells("A$row:F$row")
                    ->setCellValue("A$row", "Total");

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

                    $objPHPExcel->getSheet(1)->getStyle("A$row:".$arrColumnas[count($arrColumnas)-1]['columna'].$row)->applyFromArray($borders);
                    $objPHPExcel->getSheet(1)->getStyle("A$row:".$arrColumnas[count($arrColumnas)-1]['columna'].$row)->getFont()->setBold(true);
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
            }
            die();
        }
    }

    if($_POST){
        $obj = new LiquidarExportController();
        if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }
    }

?>
