<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;


	header("Content-Type: text/html;charset=utf-8");
    require "comun.inc";
    require "funciones.inc";
    require 'funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/

    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function search(string $search){
            if(!empty($_SESSION)){
                $request = $this->selectData($search);
                return $request;
            }
        }
        public function selectData($search=""){
            $s="";
            if($search !=""){
                $s="WHERE id LIKE '$search%' OR cedulanit LIKE '$search%'";
            }
            $sql = "SELECT id,cedulanit, estado,  DATE_FORMAT(fecha,'%d/%m/%Y') as fecha
            FROM tesorepresentantelegal $s
            ORDER BY id DESC";
            $arrData = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $total = count(is_array($arrData ?? null) ? $arrData : []);
            for ($i=0; $i < $total; $i++) {
                $cedula = $arrData[$i]['cedulanit'];
                $sql = "SELECT CONCAT(razonsocial,' ',nombre1,' ',nombre2,' ',apellido1,' ',apellido2) as nombre
                FROM terceros WHERE cedulanit = $cedula";
                $nombre = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
                $arrData[$i]['nombre'] = $nombre !="" ? $nombre : "";
            }
            return $arrData;
        }
    }

    if($_GET){
        $obj = new Plantilla();
        $request = $obj->search($_GET['search']);
        //dep($request);exit;
        $objPHPExcel = new Spreadsheet();
        $objPHPExcel->getActiveSheet()->getStyle('A:J')->applyFromArray(
            [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]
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
        ->mergeCells('A1:E1')
        ->mergeCells('A2:E2')
        ->setCellValue('A1', 'TESORERÍA')
        ->setCellValue('A2', 'REPORTE INSCRITOS');
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A1")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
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
        -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ('A3:E3')
        -> getAlignment ()
        -> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
        $objPHPExcel-> getActiveSheet ()
        -> getStyle ("A2")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID);

        $borders = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => 'FF000000'],
                ]
            ],
        ];
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A3', 'ID')
        ->setCellValue('B3', "Documento")
        ->setCellValue('C3', "Nombre")
        ->setCellValue('D3', "Fecha registro")
        ->setCellValue('E3', "Estado");
        $objPHPExcel-> getActiveSheet ()
            -> getStyle ("A3:E3")
            -> getFill ()
            -> setFillType (Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('99ddff');
        $objPHPExcel->getActiveSheet()->getStyle("A3:E3")->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle('A1:E1')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A2:E2')->applyFromArray($borders);
        $objPHPExcel->getActiveSheet()->getStyle('A3:E3')->applyFromArray($borders);

        $objWorksheet = $objPHPExcel->getActiveSheet();
        $totalData = count(is_array($request ?? null) ? $request : []);
        $row = 4;
        for ($i=0; $i < $totalData ; $i++) {
            $objPHPExcel->getActiveSheet()->getStyle("A$row:E$row")->applyFromArray($borders);
            $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValueExplicit ("A$row", $request[$i]['id'], DataType :: TYPE_STRING)
                ->setCellValueExplicit ("B$row", $request[$i]['cedulanit'], DataType :: TYPE_STRING)
                ->setCellValueExplicit ("C$row", $request[$i]['nombre'], DataType :: TYPE_STRING)
                ->setCellValueExplicit ("D$row", $request[$i]['fecha'], DataType :: TYPE_STRING)
                ->setCellValueExplicit ("E$row", $request[$i]['estado'] =="S" || $request[$i]['estado'] =="A" ?"Matriculado":"Matricula cancelada" , DataType :: TYPE_STRING);
            if($request[$i]['estado'] == "S" || $request[$i]['estado'] == "A"){
                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("E$row")
                -> getFill ()
                -> setFillType (Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('198754');
                $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->getColor()->setRGB("ffffff");
                $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->setBold(true);
            }else{
                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("E$row")
                -> getFill ()
                -> setFillType (Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('ff0000');
                $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->getColor()->setRGB("ffffff");
                $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->setBold(true);
            }
            $row++;
        }
        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
        //----Guardar documento----
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="reporte-matriculados.xlsx"');
        header('Cache-Control: max-age=0');
        $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
        $objWriter->save('php://output');
        die();
    }
?>
