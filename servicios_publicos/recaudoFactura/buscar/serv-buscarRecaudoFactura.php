<?php
    
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    session_start();
  
    if($_POST){
        
        $obj = new RecaudoFactura();
        if($_POST['action'] == 'search'){
            $currentPage = intval($_POST['page']); 
            $obj->show(
                $_POST['intCodigoUsuario'],
                $_POST['intNumeroFactura'],
                $_POST['dateInicio'],
                $_POST['dateFinal'],
                $currentPage
            );
        }elseif($_POST['action']=='excel'){
            
            require_once 'PHPExcel/Classes/PHPExcel.php';
            $objPHPExcel = new PHPExcel();
            $objPHPExcel->getActiveSheet()->getStyle('A:J')->applyFromArray(
                array(
                    'alignment' => array(
                        'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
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
            ->mergeCells('A1:j1')
            ->mergeCells('A2:j2')
            ->setCellValue('A1', 'SERVICIOS PÚBLICOS')
            ->setCellValue('A2', 'REPORTE DE RECAUDOS');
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
            -> getStyle ('A3:j3')
            -> getAlignment ()
            -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) ); 
            $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A2")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('A6E5F3');
            $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A3:j3")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('22C6CB');
            $borders = array(
                'borders' => array(
                    'allborders' => array(
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array('argb' => 'FF000000'),
                    )
                ),
            );
            $objPHPExcel->getActiveSheet()->getStyle('A1:j1')->applyFromArray($borders);
            $objPHPExcel->getActiveSheet()->getStyle('A2:j2')->applyFromArray($borders);
            $objPHPExcel->getActiveSheet()->getStyle('A3:j3')->applyFromArray($borders);
            $objWorksheet = $objPHPExcel->getActiveSheet();

            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A3', 'Consecutivo de recaudo')
            ->setCellValue('B3', 'Codigos de usuario')
            ->setCellValue('C3', 'Nombre')
            ->setCellValue('D3', 'Número de factura')
            ->setCellValue('E3', 'Fecha de recaudo')
            ->setCellValue('F3', 'Descuento')
            ->setCellValue('G3', 'Medio de pago')
            ->setCellValue('H3', 'Valor de pago')
            ->setCellValue('I3', 'Realiza')
            ->setCellValue('J3', 'Estado');

            $request = $obj->print( 
                $_POST['intCodigoUsuario'],
                $_POST['intNumeroFactura'],
                $_POST['dateInicio'],
                $_POST['dateFinal']
            );
            $rowExcel = 4;

            foreach ($request as $data) {
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValueExplicit ("A$rowExcel", $data['consecutivo'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("B$rowExcel", $data['cod_usuario'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("C$rowExcel", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("D$rowExcel", $data['numero_factura'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("E$rowExcel", $data['fecha_recaudo'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("F$rowExcel", $data['descuento'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("G$rowExcel", $data['medio_pago'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("H$rowExcel", $data['valor_pago'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                ->setCellValueExplicit ("I$rowExcel", $data['realiza'], PHPExcel_Cell_DataType :: TYPE_STRING)
                ->setCellValueExplicit ("J$rowExcel", $data['estado'], PHPExcel_Cell_DataType :: TYPE_STRING);
                $objPHPExcel->getActiveSheet()->getStyle("A$rowExcel:J$rowExcel")->applyFromArray($borders);
                $rowExcel++;
            }

            $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
            $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(20);
            $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(20);
            $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(40);
            $objPHPExcel->getActiveSheet()->getStyle('B4:B'.$objPHPExcel->getActiveSheet()->getHighestRow())->getAlignment()->setWrapText(true); 
            $objPHPExcel->getActiveSheet()->getStyle('C4:C'.$objPHPExcel->getActiveSheet()->getHighestRow())->getAlignment()->setWrapText(true); 
            $objPHPExcel->getActiveSheet()->getStyle('D4:D'.$objPHPExcel->getActiveSheet()->getHighestRow())->getAlignment()->setWrapText(true); 
            $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
            $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
            $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true); 
            $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
            $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
            $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
            $objPHPExcel->getActiveSheet()->setTitle('Plan anual');
            $objPHPExcel->setActiveSheetIndex(0);

            //----Guardar documento----
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment;filename="reporte-plan-anual.xlsx"');
            header('Cache-Control: max-age=0');
            $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
            $objWriter->save('php://output');
            die();
        }
    }

    class RecaudoFactura{
        private $linkbd;
        private $strCodigo;
        private $strFactura;
        private $dateInicio;
        private $dateFinal;
        public function __construct(){
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }

        public function show(string $codigo,string $factura, string $fechaInicio, string $fechaFinal,int $currentPage){

            if($fechaInicio !="" && $fechaFinal ==""){
                $arrResponse = array("status"=>false,"msg"=>"Para buscar por fechas, debe llenar ambos campos. Inténtelo de nuevo.");
            }elseif($fechaInicio =="" && $fechaFinal !=""){
                $arrResponse = array("status"=>false,"msg"=>"Para buscar por fechas, debe llenar ambos campos. Inténtelo de nuevo.");
            }else{
                $this->strCodigo = $codigo;
                $this->strFactura = $factura;

                $dateRange ="";
                $perPage = 200;
                $startRows = ($currentPage-1) * $perPage;
                $totalRows = 0;
                if($fechaInicio !="" && $fechaFinal !=""){
                    $arrFechaInicio = explode("/",$fechaInicio);
                    $arrFechaFinal = explode("/",$fechaFinal);

                    $this->dateInicio = date_format(date_create($arrFechaInicio[2]."-".$arrFechaInicio[1]."-".$arrFechaInicio[0]),"Y-m-d");
                    $this->dateFinal = date_format(date_create($arrFechaFinal[2]."-".$arrFechaFinal[1]."-".$arrFechaFinal[0]),"Y-m-d");

                    $dateRange = " AND fecha_recaudo >= '$this->dateInicio' AND fecha_recaudo <= '$this->dateFinal'";
                }
                $sql = "SELECT 
                        codigo_recaudo as consecutivo,
                        DATE_FORMAT(fecha_recaudo,'%d/%m/%Y') as fecha_recaudo,
                        cod_usuario, 
                        suscriptor as nombre,
                        numero_factura,
                        descuento_intereses as descuento,
                        medio_pago,
                        valor_pago,
                        usuario as realiza,
                        estado 
                        FROM srv_recaudo_factura
                        WHERE cod_usuario LIKE '$this->strCodigo%' AND numero_factura LIKE '$this->strFactura%' $dateRange ORDER BY id DESC LIMIT $startRows, $perPage
                        
                ";
                $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
                $totalRows = intval(mysqli_query($this->linkbd,
                "SELECT count(*) as total 
                FROM srv_recaudo_factura
                WHERE cod_usuario LIKE '$this->strCodigo%' AND numero_factura LIKE '$this->strFactura%' $dateRange")->fetch_assoc()['total']);
                $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
                $arrResponse = array("status"=>true,"data"=>$request,"total"=>$totalRows,"total_pages"=>$totalPages);
            }
            
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
        public function print(string $codigo,string $factura, string $fechaInicio, string $fechaFinal){
            $this->strCodigo = $codigo;
            $this->strFactura = $factura;

            $dateRange ="";
            if($fechaInicio !="" && $fechaFinal !=""){
                $arrFechaInicio = explode("/",$fechaInicio);
                $arrFechaFinal = explode("/",$fechaFinal);

                $this->dateInicio = date_format(date_create($arrFechaInicio[2]."-".$arrFechaInicio[1]."-".$arrFechaInicio[0]),"Y-m-d");
                $this->dateFinal = date_format(date_create($arrFechaFinal[2]."-".$arrFechaFinal[1]."-".$arrFechaFinal[0]),"Y-m-d");

                $dateRange = " AND fecha_recaudo >= '$this->dateInicio' AND fecha_recaudo <= '$this->dateFinal'";
            }
            $sql = "SELECT 
                    codigo_recaudo as consecutivo,
                    DATE_FORMAT(fecha_recaudo,'%d/%m/%Y') as fecha_recaudo,
                    cod_usuario, 
                    suscriptor as nombre,
                    numero_factura,
                    descuento_intereses as descuento,
                    medio_pago,
                    valor_pago,
                    usuario as realiza,
                    estado 
                    FROM srv_recaudo_factura
                    WHERE cod_usuario LIKE '$this->strCodigo%' AND numero_factura LIKE '$this->strFactura%' $dateRange 
            ";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
    }