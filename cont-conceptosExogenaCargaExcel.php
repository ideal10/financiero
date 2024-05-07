<?php

	header("Content-Type: text/html;charset=utf-8");
    require_once 'PHPExcel/Classes/PHPExcel.php';
    require "comun.inc";
    require "funciones.inc";
    require 'funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/

    session_start();

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function selectData(){
            $sql = "SELECT codigo,nombre,formato
            FROM contexogenaconceptos
            ORDER BY id";
            $arrData = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $arrData;
        }
    }

    $obj = new Plantilla();
    $request = $obj->selectData();
    $objPHPExcel = new PHPExcel();
    $objPHPExcel->getActiveSheet()->getStyle('A:C')->applyFromArray(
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
    ->mergeCells('A1:C1')
    ->mergeCells('A2:C2')
    ->setCellValue('A1', 'CONTABILIDAD')
    ->setCellValue('A2', 'PLANTILLA PARA CARGA DE CONCEPTOS PARA EXÓGENA');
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
    -> getStyle ('A3:C3')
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
    ->setCellValue('A3', 'Codigo de concepto')
    ->setCellValue('C3', "Codigo de formato")
    ->setCellValue('B3', "Concepto");
    $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A3:C3")
        -> getFill ()
        -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
    $objPHPExcel->getActiveSheet()->getStyle("A3:C3")->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle('A1:C1')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A2:C2')->applyFromArray($borders);
    $objPHPExcel->getActiveSheet()->getStyle('A3:C3')->applyFromArray($borders);

    $objWorksheet = $objPHPExcel->getActiveSheet();

    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);

    if(!empty($request)){
        $total = count($request);
        $row = 4;
        for ($i=0; $i < $total ; $i++) {
            $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue("A$row", $request[$i]['codigo'])
            ->setCellValue("B$row", $request[$i]['nombre'])
            ->setCellValue("C$row", $request[$i]['formato']);
            $row++;
        }
    }
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="plantilla-conceptos.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
    $objWriter->save('php://output');
    die();

?>
