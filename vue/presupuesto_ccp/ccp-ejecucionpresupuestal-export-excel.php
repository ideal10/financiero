<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class EjecucionExportControler {
        public function exportExcel(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $arrData = json_decode($_POST['data'],true);
                    $request = configBasica();
                    $strNit = $request['nit'];
                    $strRazon = $request['razonsocial'];
                    $strFechaInicial = $_POST['fecha_inicial'];
                    $strFechaFinal = $_POST['fecha_final'];
                    $objPHPExcel = new PHPExcel();
                    $objPHPExcel->getActiveSheet()->getStyle('A:W')->applyFromArray(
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
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells('A1:W1')
                    ->mergeCells('A2:W2')
                    ->mergeCells('A3:W3')
                    ->setCellValue('A1', 'PRESUPUESTO - '.$strRazon)
                    ->setCellValue('A2', 'INFORME DE EJECUCIÓN PRESUPUESTAL DE GASTOS')
                    ->setCellValue('A3', "Desde ".$strFechaInicial." Hasta ".$strFechaFinal);
                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A1")
                    -> getFill ()
                    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                    -> getStartColor ()
                    -> setRGB ('3399cc');

                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ('A1:A3')
                    -> getAlignment ()
                    -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );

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


                    $objPHPExcel->getActiveSheet()->getStyle("A1:A3")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle('A1:W1')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A2:W2')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A3:W3')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A1")->getFont()->getColor()->setRGB("ffffff");
                    $row = 4;
                    foreach ($arrData as $arbol) {
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("A$row:W$row")
                        ->setCellValue("A$row", $arbol['nombre']);
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('3399cc');
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row")
                        -> getAlignment ()
                        -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
                        $objPHPExcel->getActiveSheet()->getStyle("A$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->applyFromArray($borders);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->getColor()->setRGB("ffffff");
                        $row++;

                        $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValue("A$row", "Unidad ejecutora")
                        ->setCellValue("B$row", "Sección presupuestal")
                        ->setCellValue("C$row", "Vigencia gasto")
                        ->setCellValue("D$row", "Rubro")
                        ->setCellValue("E$row", "Nombre")
                        ->setCellValue("F$row", "Tipo")
                        ->setCellValue("G$row", "Fuente")
                        ->setCellValue("H$row", "Nombre fuente")
                        ->setCellValue("I$row", "Medio de pago")
                        ->setCellValue("J$row", "Presupuesto inicial")
                        ->setCellValue("K$row", "Adiciones")
                        ->setCellValue("L$row", "Reducciones")
                        ->setCellValue("M$row", "Creditos")
                        ->setCellValue("N$row", "Contracreditos")
                        ->setCellValue("O$row", "Definitivo")
                        ->setCellValue("P$row", "Disponibilidades")
                        ->setCellValue("Q$row", "Compromisos")
                        ->setCellValue("R$row", "Saldos por comprometer")
                        ->setCellValue("S$row", "Obligaciones")
                        ->setCellValue("T$row", "Compromisos en ejecución")
                        ->setCellValue("U$row", "Pagos")
                        ->setCellValue("V$row", "Cuentas por pagar")
                        ->setCellValue("W$row", "Saldos por disponer");
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:W$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('3399cc');
                        $objPHPExcel-> getActiveSheet () -> getStyle ("A$row:W$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->applyFromArray($borders);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->getColor()->setRGB("ffffff");
                        $row++;

                        //Total
                        $saldosPorComprometer = round($arbol['total']['total_definitivo']-$arbol['total']['total_compromisos'], 2);
                        $compromisosEnEjecucion = round($arbol['total']['total_compromisos']-$arbol['total']['total_obligacion'], 2);
                        $cuentasPorPagar = round($arbol['total']['total_obligacion']-$arbol['total']['total_egreso'], 2);
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValue("A$row", "")
                        ->setCellValue("B$row", "")
                        ->setCellValue("C$row", "")
                        ->setCellValue("D$row", "Total")
                        ->setCellValue("E$row", "Total gastos")
                        ->setCellValue("F$row", "")
                        ->setCellValue("G$row", "")
                        ->setCellValue("H$row", "")
                        ->setCellValue("I$row", "")
                        ->setCellValue("J$row", formatNum($arbol['total']['total_inicial']))
                        ->setCellValue("K$row", formatNum($arbol['total']['total_adicion']))
                        ->setCellValue("L$row", formatNum($arbol['total']['total_reduccion']))
                        ->setCellValue("M$row", formatNum($arbol['total']['total_credito']))
                        ->setCellValue("N$row", formatNum($arbol['total']['total_contracredito']))
                        ->setCellValue("O$row", formatNum($arbol['total']['total_definitivo']))
                        ->setCellValue("P$row", formatNum($arbol['total']['total_disponibilidad']))
                        ->setCellValue("Q$row", formatNum($arbol['total']['total_compromisos']))
                        ->setCellValue("R$row", formatNum($saldosPorComprometer))
                        ->setCellValue("S$row", formatNum($arbol['total']['total_obligacion']))
                        ->setCellValue("T$row", formatNum($compromisosEnEjecucion))
                        ->setCellValue("U$row", formatNum($arbol['total']['total_egreso']))
                        ->setCellValue("V$row", formatNum($cuentasPorPagar))
                        ->setCellValue("W$row", formatNum($arbol['total']['total_saldo']));
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->applyFromArray($borders);
                        $objPHPExcel-> getActiveSheet () -> getStyle ("J$row:W$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_RIGHT ,) );
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:W$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');
                        $row++;

                        //Total gastos
                        $saldosPorComprometer = round($arbol['funcionamiento']['total_definitivo']-$arbol['funcionamiento']['total_compromisos'], 2);
                        $compromisosEnEjecucion = round($arbol['funcionamiento']['total_compromisos']-$arbol['funcionamiento']['total_obligacion'], 2);
                        $cuentasPorPagar = round($arbol['funcionamiento']['total_obligacion']-$arbol['funcionamiento']['total_egreso'], 2);
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValue("A$row", "")
                        ->setCellValue("B$row", "")
                        ->setCellValue("C$row", "")
                        ->setCellValue("D$row", "Total")
                        ->setCellValue("E$row", "Total Gastos de Funcionamiento, servicio de la deuda")
                        ->setCellValue("F$row", "")
                        ->setCellValue("G$row", "")
                        ->setCellValue("H$row", "")
                        ->setCellValue("I$row", "")
                        ->setCellValue("J$row", formatNum($arbol['funcionamiento']['total_inicial']))
                        ->setCellValue("K$row", formatNum($arbol['funcionamiento']['total_adicion']))
                        ->setCellValue("L$row", formatNum($arbol['funcionamiento']['total_reduccion']))
                        ->setCellValue("M$row", formatNum($arbol['funcionamiento']['total_credito']))
                        ->setCellValue("N$row", formatNum($arbol['funcionamiento']['total_contracredito']))
                        ->setCellValue("O$row", formatNum($arbol['funcionamiento']['total_definitivo']))
                        ->setCellValue("P$row", formatNum($arbol['funcionamiento']['total_disponibilidad']))
                        ->setCellValue("Q$row", formatNum($arbol['funcionamiento']['total_compromisos']))
                        ->setCellValue("R$row", formatNum($saldosPorComprometer))
                        ->setCellValue("S$row", formatNum($arbol['funcionamiento']['total_obligacion']))
                        ->setCellValue("T$row", formatNum($compromisosEnEjecucion))
                        ->setCellValue("U$row", formatNum($arbol['funcionamiento']['total_egreso']))
                        ->setCellValue("V$row", formatNum($cuentasPorPagar))
                        ->setCellValue("W$row", formatNum($arbol['funcionamiento']['total_saldo']));
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->applyFromArray($borders);
                        $objPHPExcel-> getActiveSheet () -> getStyle ("J$row:W$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_RIGHT ,) );
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:W$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');
                        $row++;

                        //Total inversion
                        $saldosPorComprometer = round($arbol['total']['total_definitivo']-$arbol['total']['total_compromisos'], 2);
                        $compromisosEnEjecucion = round($arbol['total']['total_compromisos']-$arbol['total']['total_obligacion'], 2);
                        $cuentasPorPagar = round($arbol['total']['total_obligacion']-$arbol['total']['total_egreso'], 2);
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValue("A$row", "")
                        ->setCellValue("B$row", "")
                        ->setCellValue("C$row", "")
                        ->setCellValue("D$row", "Total")
                        ->setCellValue("E$row", "Total Gastos de Inversion")
                        ->setCellValue("F$row", "")
                        ->setCellValue("G$row", "")
                        ->setCellValue("H$row", "")
                        ->setCellValue("I$row", "")
                        ->setCellValue("J$row", formatNum($arbol['total']['total_inicial']))
                        ->setCellValue("K$row", formatNum($arbol['total']['total_adicion']))
                        ->setCellValue("L$row", formatNum($arbol['total']['total_reduccion']))
                        ->setCellValue("M$row", formatNum($arbol['total']['total_credito']))
                        ->setCellValue("N$row", formatNum($arbol['total']['total_contracredito']))
                        ->setCellValue("O$row", formatNum($arbol['total']['total_definitivo']))
                        ->setCellValue("P$row", formatNum($arbol['total']['total_disponibilidad']))
                        ->setCellValue("Q$row", formatNum($arbol['total']['total_compromisos']))
                        ->setCellValue("R$row", formatNum($saldosPorComprometer))
                        ->setCellValue("S$row", formatNum($arbol['total']['total_obligacion']))
                        ->setCellValue("T$row", formatNum($compromisosEnEjecucion))
                        ->setCellValue("U$row", formatNum($arbol['total']['total_egreso']))
                        ->setCellValue("V$row", formatNum($cuentasPorPagar))
                        ->setCellValue("W$row", formatNum($arbol['total']['total_saldo']));
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->applyFromArray($borders);
                        $objPHPExcel-> getActiveSheet () -> getStyle ("J$row:W$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_RIGHT ,) );
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:W$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');
                        $row++;
                        foreach ($arbol['info'] as $info) {
                            $saldosPorComprometer = round($info['total_definitivo']-$info['total_compromisos'], 2);
                            $compromisosEnEjecucion = round($info['total_compromisos']-$info['total_obligacion'], 2);
                            $cuentasPorPagar = round($info['total_obligacion']-$info['total_egreso'], 2);
                            $nombreNivel = isset($info['tipo_nombre']) != "" ? $info['tipo_nombre'].": ".$info['nombre'] : $info['nombre'];
                            $objPHPExcel->setActiveSheetIndex(0)
                            ->setCellValue("A$row", "")
                            ->setCellValue("B$row", "")
                            ->setCellValue("C$row", "")
                            ->setCellValue("D$row", $info['tipo_nombre'] == "Subprograma" ? $info['codigo_subprograma'] : $info['codigo'])
                            ->setCellValue("E$row", $nombreNivel)
                            ->setCellValue("F$row", $info['tipo'])
                            ->setCellValue("G$row", "")
                            ->setCellValue("H$row", "")
                            ->setCellValue("I$row", "")
                            ->setCellValue("J$row", formatNum($info['total_inicial']))
                            ->setCellValue("K$row", formatNum($info['total_adicion']))
                            ->setCellValue("L$row", formatNum($info['total_reduccion']))
                            ->setCellValue("M$row", formatNum($info['total_credito']))
                            ->setCellValue("N$row", formatNum($info['total_contracredito']))
                            ->setCellValue("O$row", formatNum($info['total_definitivo']))
                            ->setCellValue("P$row", formatNum($info['total_disponibilidad']))
                            ->setCellValue("Q$row", formatNum($info['total_compromisos']))
                            ->setCellValue("R$row", formatNum($saldosPorComprometer))
                            ->setCellValue("S$row", formatNum($info['total_obligacion']))
                            ->setCellValue("T$row", formatNum($compromisosEnEjecucion))
                            ->setCellValue("U$row", formatNum($info['total_egreso']))
                            ->setCellValue("V$row", formatNum($cuentasPorPagar))
                            ->setCellValue("W$row", formatNum($info['total_saldo']));
                            $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->setBold(true);
                            $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->applyFromArray($borders);
                            $objPHPExcel-> getActiveSheet () -> getStyle ("F$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
                            $objPHPExcel-> getActiveSheet () -> getStyle ("J$row:W$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_RIGHT ,) );
                            $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("A$row:W$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('d1f0ff');
                            $row++;
                            if(!empty($info['detalle'])){
                                foreach ($info['detalle'] as $det) {
                                    $saldosPorComprometer = round($det['definitivo']-$det['compromisos'], 2);
                                    $compromisosEnEjecucion = round($det['compromisos']-$det['obligacion'], 2);
                                    $cuentasPorPagar = round($det['obligacion']-$det['egreso'], 2);
                                    $objPHPExcel->setActiveSheetIndex(0)
                                    ->setCellValue("A$row", $det['codigo_unidad']." - ".$det['nombre_unidad'])
                                    ->setCellValue("B$row", $det['codigo_seccion'])
                                    ->setCellValue("C$row", $det['codigo_vigencia'])
                                    ->setCellValue("D$row", $det['codigo_cuenta'])
                                    ->setCellValue("E$row", $det['nombre_cuenta'])
                                    ->setCellValue("F$row", $det['tipo'])
                                    ->setCellValue("G$row", $det['codigo_fuente'])
                                    ->setCellValue("H$row", $det['nombre_fuente'])
                                    ->setCellValue("I$row", $det['codigo_pago'])
                                    ->setCellValue("J$row", formatNum($det['inicial']))
                                    ->setCellValue("K$row", formatNum($det['adicion']))
                                    ->setCellValue("L$row", formatNum($det['reduccion']))
                                    ->setCellValue("M$row", formatNum($det['credito']))
                                    ->setCellValue("N$row", formatNum($det['contracredito']))
                                    ->setCellValue("O$row", formatNum($det['definitivo']))
                                    ->setCellValue("P$row", formatNum($det['disponibilidad']))
                                    ->setCellValue("Q$row", formatNum($det['compromisos']))
                                    ->setCellValue("R$row", formatNum($saldosPorComprometer))
                                    ->setCellValue("S$row", formatNum($det['obligacion']))
                                    ->setCellValue("T$row", formatNum($compromisosEnEjecucion))
                                    ->setCellValue("U$row", formatNum($det['egreso']))
                                    ->setCellValue("V$row", formatNum($cuentasPorPagar))
                                    ->setCellValue("W$row", formatNum($det['saldo']));
                                    $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->applyFromArray($borders);
                                    $objPHPExcel-> getActiveSheet () -> getStyle ("B$row:C$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
                                    $objPHPExcel-> getActiveSheet () -> getStyle ("F$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
                                    $objPHPExcel-> getActiveSheet () -> getStyle ("J$row:W$row") -> getAlignment () -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_RIGHT ,) );
                                    if(round($det['saldo']) < 0 || round($det['disponibilidad']) < round($det['compromisos']) ||
                                        round($det['compromisos']) < round($det['obligacion']) || round($det['obligacion']) < round($det['egreso'])
                                        ){
                                            $objPHPExcel->getActiveSheet()->getStyle("A$row:W$row")->getFont()->setBold(true);"bg-warning fw-bold";
                                            $objPHPExcel-> getActiveSheet ()
                                            -> getStyle ("A$row:W$row")
                                            -> getFill ()
                                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                                            -> getStartColor ()
                                            -> setRGB ('f8ba00');
                                        }
                                    $row++;
                                }
                            }
                        }
                    }

                    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(80);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(10);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(50);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true);
                    //----Guardar documento----
                    header('Content-Type: application/vnd.ms-excel');
                    header('Content-Disposition: attachment;filename="informe_ejecucion_gastos.xlsx"');
                    header('Cache-Control: max-age=0');
                    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
                    $objWriter->save('php://output');
                }
            }
            die();
        }

    }

    if($_POST){
        $obj = new EjecucionExportControler();
        if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }
    }

?>
