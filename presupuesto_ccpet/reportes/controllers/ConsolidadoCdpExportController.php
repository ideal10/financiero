<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ConsolidadoCdpExportController {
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
                    $fileName = "reporte_consolidado_cdp_".$arrFechaInicial[2].$arrFechaInicial[1].$arrFechaInicial[0].$arrFechaFinal[2].$arrFechaFinal[1].$arrFechaFinal[0].".xlsx";
                    $objPHPExcel = new PHPExcel();
                    $objPHPExcel->getActiveSheet()->getStyle('A:J')->applyFromArray(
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
                    ->mergeCells('A1:K1')
                    ->mergeCells('A2:K2')
                    ->mergeCells('B3:K3')
                    ->mergeCells('B4:K4')
                    ->mergeCells('B5:K5')
                    ->mergeCells('B6:K6')
                    ->mergeCells('B7:K7')
                    ->setCellValue('A1', 'PRESUPUESTO - '.$strRazon)
                    ->setCellValue('A2', 'CONSOLIDADO DE DISPONIBILIDADES PRESUPUESTALES')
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
                    -> getStyle ('A4:K4')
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
                    $formato = "#,##0.00";
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('A8', 'CDP')
                    ->setCellValue('B8', "Rubro")
                    ->setCellValue('C8', "Descripción")
                    ->setCellValue('D8', "Fecha expedición")
                    ->setCellValue('E8', "Solicitante")
                    ->setCellValue('F8', "Objeto")
                    ->setCellValue('G8', "Disponibilidad")
                    ->setCellValue('H8', "Comprometido")
                    ->setCellValue('I8', "Saldo disponible")
                    ->setCellValue('J8', "Obligaciones")
                    ->setCellValue('K8', "Pagos");
                    $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A8:K8")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');

                    $objPHPExcel->getActiveSheet()->getStyle("A8:K8")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle('A1:K1')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A2:K2')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A3:K3')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A4:K4')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A5:K5')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A6:K6')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A7:K7')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A8:K8')->applyFromArray($borders);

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
                        ->setCellValueExplicit ("A$row", $data['cdp'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("B$row", $data['rubro'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("C$row", $data['descripcion'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("D$row", $data['fecha'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("E$row", $data['solicita'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("F$row", $data['objeto'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        ->setCellValueExplicit ("G$row", $data['valor_cdp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("H$row", $data['valor_rp'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("I$row", $data['valor_saldo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("J$row", $data['valor_obligacion'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        ->setCellValueExplicit ("K$row", $data['valor_egreso'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
                        $objPHPExcel->getActiveSheet()->getStyle("G$row:K$row")->getNumberFormat()->setFormatCode($formato);
                        $row++;
                    }

                    $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells("A$row:F$row")
                    ->setCellValue("A$row","Total:")
                    ->setCellValue("G$row",$arrTotal['total_cdp'])
                    ->setCellValue("H$row",$arrTotal['total_rp'])
                    ->setCellValue("I$row",$arrTotal['total_saldo'])
                    ->setCellValue("J$row",$arrTotal['total_obligacion'])
                    ->setCellValue("K$row",$arrTotal['total_egreso']);
                    $objPHPExcel->getActiveSheet()->getStyle("G$row:K$row")->getNumberFormat()->setFormatCode($formato);

                    $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:J$row")
                        -> getFill ()
                        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('99ddff');
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:K$row")->getFont()->setBold(true);

                    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(50);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(50);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);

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
        $obj = new ConsolidadoCdpExportController();
        if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }
    }

?>
