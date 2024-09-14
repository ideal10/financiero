<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/reporte_model.php';
    session_start();

    class ReporteController extends ReporteModel{

        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = array("fuentes"=>$this->selectFuentes());
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function genData(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $intVigenciaGasto = strClean($_POST['gasto']);
                $arrFuentes = json_decode($_POST['fuentes'],true);
                $arrData = [];
                if(!empty($arrFuentes)){
                    $arrData = $this->selectInicial($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $arrData = $this->selectAdiciones($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->selectReducciones($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->selectTraslados($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->selectRecaudos($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->selectPagos($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->orderData($arrData);
                }
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function orderData($arrData){
            $arrGastos = array(
                1=>"1 - Vigencia actual",
                2=>"2 - Reservas",
                3=>"3 - Cuentas por pagar",
                4=>"4 - Vigencias futuras - vigencia actual",
                5=>"5 - Vigencias futuras - reservas",
                6=>"6 - Vigencias futuras - cuentas por pagar",
            );
            $arrTempFuentes = array_values(array_unique(array_column($arrData,"llave")));
            $arrTempData = [];
            foreach ($arrTempFuentes as $data) {
                array_push($arrTempData,
                    array_values(array_filter($arrData,function($e)use($data){return $data==$e['llave'];}))
                );
            }
            $arrData = $arrTempData;
            $arrTempData = [];
            $totalData = count($arrData);
            for ($i=0; $i < $totalData; $i++) {
                $data = $arrData[$i];
                $inicialIngresos = 0;
                $inicialEgresos = 0;
                $adicionesIngresos = 0;
                $adicionesEgresos = 0;
                $reduccionesIngresos = 0;
                $reduccionesEgresos = 0;
                $trasladosCredito = 0;
                $trasladosContracredito = 0;
                $recaudos = 0;
                $pagos201 = 0;
                $pagos401 = 0;
                foreach ($data as $det) {
                    if($det['tipo'] == "ingreso" && $det['dato'] == "inicial")$inicialIngresos+=$det['total'];
                    if($det['tipo'] == "egreso" && $det['dato'] == "inicial")$inicialEgresos+=$det['total'];
                    if($det['tipo'] == "ingreso" && $det['dato'] == "adicion")$adicionesIngresos+=$det['total'];
                    if($det['tipo'] == "egreso" && $det['dato'] == "adicion")$adicionesEgresos+=$det['total'];
                    if($det['tipo'] == "ingreso" && $det['dato'] == "reduccion")$reduccionesIngresos+=$det['total'];
                    if($det['tipo'] == "egreso" && $det['dato'] == "reduccion")$reduccionesEgresos+=$det['total'];
                    if($det['tipo'] == "credito" && $det['dato'] == "traslado")$trasladosCredito+=$det['total'];
                    if($det['tipo'] == "contracredito" && $det['dato'] == "traslado")$trasladosContracredito+=$det['total'];
                    if($det['tipo'] == "ingreso" && $det['dato'] == "recaudo")$recaudos+=$det['total'];
                    if($det['movimiento'] == "201" && $det['dato'] == "pago")$pagos201+=$det['total'];
                    if($det['movimiento'] == "401" && $det['dato'] == "pago")$pagos401+=$det['total'];
                }
                $pagos = $pagos201-$pagos401;
                $diferencia = $recaudos -$pagos;
                $definitivoIngresos = $inicialIngresos+$adicionesIngresos-$reduccionesIngresos;
                $definitivoEgresos = ($inicialEgresos+$adicionesEgresos+$trasladosCredito)-($trasladosContracredito+$reduccionesEgresos);
                array_push($arrTempData,array(
                    "nombre"=>$data[0]['nombre'],
                    "codigo"=>$data[0]['codigo'],
                    "vigencia"=>$arrGastos[$data[0]['vigencia']],
                    "inicial_ingresos"=>$inicialIngresos,
                    "inicial_gastos"=>$inicialEgresos,
                    "inicial_estado"=>$inicialIngresos == $inicialEgresos ? 1 : 0,
                    "adiciones_ingresos"=>$adicionesIngresos,
                    "adiciones_gastos"=>$adicionesEgresos,
                    "adiciones_estado"=>$adicionesIngresos == $adicionesEgresos ? 1 : 0,
                    "reducciones_ingresos"=>$reduccionesIngresos,
                    "reducciones_gastos"=>$reduccionesEgresos,
                    "reducciones_estado"=>$reduccionesIngresos == $reduccionesEgresos ? 1 :0,
                    "traslados_credito"=>$trasladosCredito,
                    "traslados_contracredito"=>$trasladosContracredito,
                    "traslados_estado"=>$trasladosCredito == $trasladosContracredito ? 1 : 0,
                    "definitivo_ingresos"=>$definitivoIngresos,
                    "definitivo_gastos"=>$definitivoEgresos,
                    "definitivo_estado"=>$definitivoIngresos == $definitivoEgresos ? 1 : 0,
                    "recaudo"=>$recaudos,
                    "pago"=>$pagos,
                    "diferencia"=>$diferencia,
                    "diferencia_estado"=>$diferencia >= 0 ? 1 : 0
                ));
            }
            $arrData = array_values(array_filter($arrTempData,function($e){return $e['vigencia']!="";}));
            return $arrData;
        }
        public function exportExcel(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                $arrFechaInicial = explode("-",$_POST['fecha_inicial']);
                $arrFechaFinal = explode("-",$_POST['fecha_final']);
                $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
                $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];

                $objPHPExcel = new PHPExcel();
                $objPHPExcel->getActiveSheet()->getStyle('A:P')->applyFromArray(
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
                ->mergeCells('A1:P1')
                ->mergeCells('A2:P2')
                ->setCellValue('A1', 'PRESUPUESTO')
                ->setCellValue('A2', 'REPORTE FUENTE DE RECURSOS');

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
                -> getStyle ('A3:P3')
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
                ->setCellValue('B3', $strFechaInicial)
                ->setCellValue('B4', $strFechaFinal);

                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells('B3:P3')
                ->mergeCells('B4:P4')
                ->setCellValue('A3', "Fecha inicial")
                ->setCellValue('A4', "Fecha final");

                $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells('A5:C5')
                ->mergeCells('D5:E5')
                ->mergeCells('F5:G5')
                ->mergeCells('H5:I5')
                ->mergeCells('J5:K5')
                ->mergeCells('L5:M5')
                ->mergeCells('N5:P5')
                ->setCellValue('D5', "Inicial")
                ->setCellValue('F5', "Adición")
                ->setCellValue('H5', "Reducción")
                ->setCellValue('J5', "Traslados")
                ->setCellValue('L5', "Definitivo");

                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A6', 'Vigencia del gasto')
                ->setCellValue('B6', "Fuente")
                ->setCellValue('C6', "Nombre fuente")
                ->setCellValue('D6', "Ingresos")
                ->setCellValue('E6', "Gastos")
                ->setCellValue('F6', "Ingresos")
                ->setCellValue('G6', "Gastos")
                ->setCellValue('H6', "Ingresos")
                ->setCellValue('I6', "Gastos")
                ->setCellValue('J6', "Crédito")
                ->setCellValue('K6', "Contracrédito")
                ->setCellValue('L6', "Ingresos")
                ->setCellValue('M6', "Gastos")
                ->setCellValue('N6', "Recaudo")
                ->setCellValue('O6', "Pago")
                ->setCellValue('P6', "Diferencia (Recaudo - Pago)");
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
                    -> getStyle ("A5:P5")
                    -> getFill ()
                    -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                    -> getStartColor ()
                    -> setRGB ('3399cc');
                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A6:P6")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $objPHPExcel->getActiveSheet()->getStyle('A1:P1')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A2:P2')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A3:P3')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A4:P4')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A5:P5')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A6:P6')->applyFromArray($borders);

                $objPHPExcel->getActiveSheet()->getStyle('A3')->getFont()->getColor()->setRGB("ffffff");
                $objPHPExcel->getActiveSheet()->getStyle('A4')->getFont()->getColor()->setRGB("ffffff");
                $objPHPExcel->getActiveSheet()->getStyle('A5:P5')->getFont()->getColor()->setRGB("ffffff");

                $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);


                $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("B5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("C5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("D5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("E5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("F5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("G5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("H5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("I5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("J5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("K5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("L5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("M5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("N5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("O5")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("P5")->getFont()->setBold(true);

                $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("B6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("C6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("D6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("E6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("F6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("G6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("H6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("I6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("J6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("K6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("L6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("M6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("N6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("O6")->getFont()->setBold(true);
                $objPHPExcel->getActiveSheet()->getStyle("P6")->getFont()->setBold(true);


                $row = 7;
                foreach ($arrData as $data) {
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValueExplicit ("A$row", $data['vigencia'], PHPExcel_Cell_DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("B$row", $data['codigo'], PHPExcel_Cell_DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("C$row", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("D$row", $data['inicial_ingresos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("E$row", $data['inicial_gastos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("F$row", $data['adiciones_ingresos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("G$row", $data['adiciones_gastos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("H$row", $data['reducciones_ingresos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("I$row", $data['reducciones_gastos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("J$row", $data['traslados_credito'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("K$row", $data['traslados_contracredito'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("L$row", $data['definitivo_ingresos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("M$row", $data['definitivo_gastos'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("N$row", $data['recaudo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("O$row", $data['pago'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                    ->setCellValueExplicit ("P$row", $data['diferencia'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->applyFromArray($borders);
                    if($data['inicial_estado']== 0){
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("D$row:E$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('FF0000');
                        $objPHPExcel->getActiveSheet()->getStyle("D$row:E$row")->getFont()->getColor()->setRGB("ffffff");
                    }
                    if($data['adiciones_estado']== 0){
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("F$row:G$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('FF0000');
                        $objPHPExcel->getActiveSheet()->getStyle("F$row:G$row")->getFont()->getColor()->setRGB("ffffff");
                    }
                    if($data['reducciones_estado']== 0){
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("H$row:I$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('FF0000');
                        $objPHPExcel->getActiveSheet()->getStyle("H$row:I$row")->getFont()->getColor()->setRGB("ffffff");
                    }
                    if($data['traslados_estado']== 0){
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("J$row:K$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('FF0000');
                        $objPHPExcel->getActiveSheet()->getStyle("J$row:k$row")->getFont()->getColor()->setRGB("ffffff");
                    }
                    if($data['definitivo_estado']== 0){
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("L$row:M$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('FF0000');
                        $objPHPExcel->getActiveSheet()->getStyle("L$row:M$row")->getFont()->getColor()->setRGB("ffffff");
                    }
                    if($data['diferencia_estado']== 0){
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("P$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('FF0000');
                        $objPHPExcel->getActiveSheet()->getStyle("P$row")->getFont()->getColor()->setRGB("ffffff");
                    }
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
                $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension(pColumn: 'P')->setAutoSize(true);

                header('Content-Type: application/vnd.ms-excel');
                header('Content-Disposition: attachment;filename="reporte_fuente_de_recursos.xlsx"');
                header('Cache-Control: max-age=0');
                $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
                $objWriter->save('php://output');
                die();
            }
            die();
        }
    }
    if($_POST){
        $obj = new ReporteController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if($_POST['action'] == "gen"){
            $obj->genData();
        }else if($_POST['action']=="excel"){
            $obj->exportExcel();
        }
    }

?>
