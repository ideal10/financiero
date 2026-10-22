<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ConsolidadoRpExportController {
        public function exportExcel(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $arrTotal = json_decode($_POST['total'],true);
                    $request = configBasica();
                    $strNit = $request['nit'];
                    $strRazon = $request['razonsocial'];
                    $arrArea = $_POST['area'] != "undefined" ? json_decode($_POST['area'],true) : [];
                    $arrDependencia = $_POST['dependencia'] != "undefined" ? json_decode($_POST['dependencia'],true) : [];
                    $arrTipo = $_POST['tipo'] != "undefined" ? json_decode($_POST['tipo'],true) : [];
                    $strVigencia = $_POST['vigencia'] != "" ? strClean($_POST['vigencia']) : "Todas";
                    $arrFechaInicial = explode("-",$_POST['fecha_inicial']);
                    $arrFechaFinal = explode("-",$_POST['fecha_final']);
                    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
                    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
                    $fileName = "reporte_consolidado_rp_".$arrFechaInicial[2].$arrFechaInicial[1].$arrFechaInicial[0].$arrFechaFinal[2].$arrFechaFinal[1].$arrFechaFinal[0].".xlsx";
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
                    foreach ($arrData as $data) {
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValueExplicit ("A$row", $data['rp'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("B$row", $data['rubro'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("C$row", $data['descripcion'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("D$row", $data['fecha'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("E$row", $data['cdp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("F$row", $data['documento'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("G$row", $data['nombre_tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("H$row", $data['objeto'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("I$row", $data['contrato'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("J$row", $data['valor_rp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("K$row", $data['valor_obligacion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("L$row", $data['valor_rp']-$data['valor_obligacion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("M$row", $data['valor_egreso'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("N$row", $data['valor_obligacion']-$data['valor_egreso'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:N$row")->applyFromArray($borders);
                        $row++;
                    }

                    $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells("A$row:I$row")
                    ->setCellValue("A$row","Total:")
                    ->setCellValue("J$row",$arrTotal['total_rp'])
                    ->setCellValue("K$row",$arrTotal['total_obligacion'])
                    ->setCellValue("L$row",$arrTotal['total_saldo'])
                    ->setCellValue("M$row",$arrTotal['total_egreso'])
                    ->setCellValue("N$row",$arrTotal['total_pagar']);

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
                    header('Content-Disposition: attachment;filename="'.$fileName.'"');
                    header('Cache-Control: max-age=0');
                    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
                    $objWriter->save('php://output');
                }
            }
            die();
        }
        public function exportExcelInv(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $arrTotal = json_decode($_POST['total'],true);
                    $request = configBasica();
                    $strNit = $request['nit'];
                    $strRazon = $request['razonsocial'];
                    $arrArea = $_POST['area'] != "undefined" ? json_decode($_POST['area'],true) : [];
                    $arrDependencia = $_POST['dependencia'] != "undefined" ? json_decode($_POST['dependencia'],true) : [];
                    $arrTipo = $_POST['tipo'] != "undefined" ? json_decode($_POST['tipo'],true) : [];
                    $strVigencia = $_POST['vigencia'] != "" ? strClean($_POST['vigencia']) : "Todas";
                    $arrFechaInicial = explode("-",$_POST['fecha_inicial']);
                    $arrFechaFinal = explode("-",$_POST['fecha_final']);
                    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
                    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
                    $fileName = "reporte_consolidado_inversion_".$arrFechaInicial[2].$arrFechaInicial[1].$arrFechaInicial[0].$arrFechaFinal[2].$arrFechaFinal[1].$arrFechaFinal[0].".xlsx";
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
                    ->mergeCells('A1:S1')
                    ->mergeCells('A2:S2')
                    ->mergeCells('B3:S3')
                    ->mergeCells('B4:S4')
                    ->mergeCells('B5:S5')
                    ->mergeCells('B6:S6')
                    ->mergeCells('B7:S7')
                    ->setCellValue('A1', 'PRESUPUESTO - '.$strRazon)
                    ->setCellValue('A2', 'CONSOLIDADO DE REGISTROS PRESUPUESTALES DE INVERSIÓN')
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
                    -> getStyle ('A4:S4')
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
                    ->setCellValue('I8', "Compromiso")
                    ->setCellValue('J8', "Obligaciones")
                    ->setCellValue('K8', "Saldo compromiso")
                    ->setCellValue('L8', "Pagos")
                    ->setCellValue('M8', "Por pagar")
                    ->setCellValue('N8', "Programa")
                    ->setCellValue('O8', "Producto")
                    ->setCellValue('P8', "Clasificador fuente")
                    ->setCellValue('Q8', "Nombre fuente")
                    ->setCellValue('R8', "Detalle sectorial")
                    ->setCellValue('S8', "Nombre detalle sectorial");
                    $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A8:S8")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');

                    $objPHPExcel->getActiveSheet()->getStyle("A8:S8")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle('A1:S1')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A2:S2')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A3:S3')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A4:S4')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A5:S5')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A6:S6')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A7:S7')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A8:S8')->applyFromArray($borders);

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
                    foreach ($arrData as $data) {
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValueExplicit ("A$row", $data['rp'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("B$row", $data['rubro'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("C$row", $data['descripcion'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("D$row", $data['fecha'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("E$row", $data['cdp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("F$row", $data['documento'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("G$row", $data['nombre_tercero'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("H$row", $data['objeto'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("I$row", $data['valor_rp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("J$row", $data['valor_obligacion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("K$row", $data['valor_rp']-$data['valor_obligacion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("L$row", $data['valor_egreso'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("M$row", $data['valor_obligacion']-$data['valor_egreso'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("N$row", $data['programa'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("O$row", $data['indicador_producto'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("P$row", $data['fuente'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("Q$row", $data['nombre_fuente'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("R$row", $data['detalle_sectorial'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("S$row", $data['nombre_detalle_sectorial'], PHPExcel_Cell_DataType :: TYPE_STRING);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:S$row")->applyFromArray($borders);
                        $row++;
                    }

                    $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells("A$row:H$row")
                    ->setCellValue("A$row","Total:")
                    ->setCellValue("I$row",$arrTotal['total_rp'])
                    ->setCellValue("J$row",$arrTotal['total_obligacion'])
                    ->setCellValue("K$row",$arrTotal['total_saldo'])
                    ->setCellValue("L$row",$arrTotal['total_egreso'])
                    ->setCellValue("M$row",$arrTotal['total_pagar']);

                    $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:M$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:M$row")->getFont()->setBold(true);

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
                    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(50);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setWidth(50);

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
        $obj = new ConsolidadoRpExportController();
        if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }else{
            $obj->exportExcelInv();
        }
    }

?>
