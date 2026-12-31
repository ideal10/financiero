<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Fill;


	header("Content-Type: text/html;charset=utf-8");
    require "comun.inc";
    require "funciones.inc";
    require 'funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        // ini_set('display_errors', '1');
        // ini_set('display_startup_errors', '1');
        // error_reporting(E_ALL);
        session_start();
    }

    class Plantilla{
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }

        public function vigencias() {
            $vigencias = [];
            $sql_pdt = "SELECT PG.vigencia_inicial, PG.vigencia_final FROM plan_pdt AS PDT INNER JOIN para_periodos_gobierno AS PG ON PDT.periodo_gobierno_id = PG.id LIMIT 1";
            $pdt = ($legacyQueryResult = mysqli_query($this->linkbd,$sql_pdt)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $i = $pdt[0]["vigencia_inicial"];
            for ($i; $i <= $pdt[0]["vigencia_final"] ; $i++) { 
                $vigencias[] = $i;
            }
            return $vigencias;
        }

        public function searchData() {
            $sql = "SELECT PI.id,
            PDT.nombre_pdt,
            PI.indicador_producto_id,
            P.codigo_indicador AS codigo_producto,
            P.indicador_producto AS nombre_producto,
            PIP.nombre AS nombre_personalizado,
            PIP.meta_cuatrienio,
            PI.tipo_acumulativo,
            PI.valor_meta_vig_01,
            PI.valor_meta_vig_02,
            PI.valor_meta_vig_03,
            PI.valor_meta_vig_04 
            FROM plan_indicativo AS PI
            INNER JOIN plan_pdt AS PDT 
            ON PDT.id = PI.pdt_id
            INNER JOIN plan_indicador_producto AS PIP
            ON PI.indicador_producto_id = PIP.id
            INNER JOIN ccpetproductos AS P
            ON PIP.codigo_producto_id = P.id
            WHERE PI.estado = 'S'
            ORDER BY PI.id";
            $data = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $data;
        }

        public function fuentes() {
            $sql = "SELECT 
            PID.plan_indicativo_id,
            PID.fuente_id, 
            PFP.nombre, 
            PID.valor_vig_01,
            PID.valor_vig_02,
            PID.valor_vig_03,
            PID.valor_vig_04 
            FROM plan_indicativo_det AS PID 
            INNER JOIN plan_fuentes_ppi AS PFP
            ON PID.fuente_id = PFP.id
            ORDER BY PID.plan_indicativo_id, PID.fuente_id";
            $data = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $data;
        }

        public function ejes($id) {
            $sql = "SELECT GROUP_CONCAT(eje_estrategico_id ORDER BY eje_estrategico_id ASC) AS ejes_concatenados FROM plan_indicador_producto_det WHERE indicador_producto_id = $id GROUP BY indicador_producto_id";      
            $data = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $data;
        }
    }

    function getExcelColumns($start = 'A', $end = 'BT') {
        $columns = [];
        $current = $start;
    
        // Generar las columnas
        while ($current !== $end) {
            $columns[] = $current;
            $current++;
        }
        $columns[] = $end; // Añadir el último valor
    
        return $columns;
    }

    $obj = new Plantilla();
    $data = $obj->searchData();
    $vigencias = $obj->vigencias();
    $fuentes = $obj->fuentes();
    $vig01 = $vigencias[0];
    $vig02 = $vigencias[1];
    $vig03 = $vigencias[2];
    $vig04 = $vigencias[3];
    $objPHPExcel = new Spreadsheet();

    $objPHPExcel->getSheet(0)->getStyle('A:BT')->applyFromArray(
        [
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]
    );
    $objPHPExcel->getSheet(0)->setTitle("ISGR");
    $objPHPExcel->getProperties()
    ->setCreator("IDEAL 10")
    ->setLastModifiedBy("IDEAL 10")
    ->setTitle("Exportar Excel con PHP")
    ->setSubject("Documento de prueba")
    ->setDescription("Documento generado con PHPExcel")
    ->setKeywords("usuarios phpexcel")
    ->setCategory("reportes");

    // ----Cuerpo de Documento----
    $objPHPExcel->getSheet(0)
    ->mergeCells('A1:BT1')
    ->mergeCells('A2:BT2')
    ->setCellValue('A1', 'PLANEACIÓN ESTRATEGICA')
    ->setCellValue('A2', 'PLAN INDICATIVOS CREADOS');
    $objPHPExcel->getSheet(0)
    -> getStyle ("A1")
    -> getFill ()
    -> setFillType (Fill :: FILL_SOLID)
    -> getStartColor ()
    -> setRGB ('C8C8C8');
    $objPHPExcel->getSheet(0)
    -> getStyle ("A1:BT2")
    -> getFont ()
    -> setBold ( true )
    -> setName ( 'Verdana' )
    -> setSize ( 10 )
    -> getColor ()
    -> setRGB ('000000');
    $objPHPExcel->getSheet(0)
    -> getStyle ('A1:BT2')
    -> getAlignment ()
    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
    $objPHPExcel->getSheet(0)
    -> getStyle ('A3:BT3')
    -> getAlignment ()
    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
    $objPHPExcel->getSheet(0)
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
    $columns = getExcelColumns('A', 'BT');
    $objPHPExcel->getSheet(0)
    ->setCellValue('A3', "Nombre PDT")
    ->setCellValue('B3', "Código plan indicativo")
    ->setCellValue('C3', "Linea estrategica")
    ->setCellValue('D3', "Código producto")
    ->setCellValue('E3', "Nombre producto")
    ->setCellValue('F3', "Nombre personalizado")
    ->setCellValue('G3', "Meta cuatrienio")
    ->setCellValue('H3', "Tipo acumulación")
    ->setCellValue('I3', "Valor del producto ó servicio $vig01")
    ->setCellValue('J3', "Valor del producto ó servicio $vig02")
    ->setCellValue('K3', "Valor del producto ó servicio $vig03")
    ->setCellValue('L3', "Valor del producto ó servicio $vig04")
    ->setCellValue('M3', "Recursos propios $vig01")
    ->setCellValue('N3', "SGP Educación $vig01")
    ->setCellValue('O3', "SGP Salud $vig01")
    ->setCellValue('P3', "SGP Deporte $vig01")
    ->setCellValue('Q3', "SGP Cultura $vig01")
    ->setCellValue('R3', "SGP Libre inversion $vig01")
    ->setCellValue('S3', "SGP Libre destinación $vig01")
    ->setCellValue('T3', "SGP Alimentación escolar $vig01")
    ->setCellValue('U3', "SGP Municipios rio Magdalena $vig01")
    ->setCellValue('V3', "SGP APSB $vig01")
    ->setCellValue('W3', "Credito $vig01")
    ->setCellValue('X3', "Transferencias de capital - Cofinanciacion departamento $vig01")
    ->setCellValue('Y3', "Transferencias de capital - Cofinanciacion nacion $vig01")
    ->setCellValue('Z3', "SGR $vig01")
    ->setCellValue('AA3', "Otros $vig01")
    ->setCellValue('AB3', "Recursos propios $vig02")
    ->setCellValue('AC3', "SGP Educación $vig02")
    ->setCellValue('AD3', "SGP Salud $vig02")
    ->setCellValue('AE3', "SGP Deporte $vig02")
    ->setCellValue('AF3', "SGP Cultura $vig02")
    ->setCellValue('AG3', "SGP Libre inversion $vig02")
    ->setCellValue('AH3', "SGP Libre destinación $vig02")
    ->setCellValue('AI3', "SGP Alimentación escolar $vig02")
    ->setCellValue('AJ3', "SGP Municipios rio Magdalena $vig02")
    ->setCellValue('AK3', "SGP APSB $vig02")
    ->setCellValue('AL3', "Credito $vig02")
    ->setCellValue('AM3', "Transferencias de capital - Cofinanciacion departamento $vig02")
    ->setCellValue('AN3', "Transferencias de capital - Cofinanciacion nacion $vig02")
    ->setCellValue('AO3', "SGR $vig02")
    ->setCellValue('AP3', "Otros $vig02")
    ->setCellValue('AQ3', "Recursos propios $vig03")
    ->setCellValue('AR3', "SGP Educación $vig03")
    ->setCellValue('AS3', "SGP Salud $vig03")
    ->setCellValue('AT3', "SGP Deporte $vig03")
    ->setCellValue('AU3', "SGP Cultura $vig03")
    ->setCellValue('AV3', "SGP Libre inversion $vig03")
    ->setCellValue('AW3', "SGP Libre destinación $vig03")
    ->setCellValue('AX3', "SGP Alimentación escolar $vig03")
    ->setCellValue('AY3', "SGP Municipios rio Magdalena $vig03")
    ->setCellValue('AZ3', "SGP APSB $vig03")
    ->setCellValue('BA3', "Credito $vig03")
    ->setCellValue('BB3', "Transferencias de capital - Cofinanciacion departamento $vig03")
    ->setCellValue('BC3', "Transferencias de capital - Cofinanciacion nacion $vig03")
    ->setCellValue('BD3', "SGR $vig03")
    ->setCellValue('BE3', "Otros $vig03")
    ->setCellValue('BF3', "Recursos propios $vig04")
    ->setCellValue('BG3', "SGP Educación $vig04")
    ->setCellValue('BH3', "SGP Salud $vig04")
    ->setCellValue('BI3', "SGP Deporte $vig04")
    ->setCellValue('BJ3', "SGP Cultura $vig04")
    ->setCellValue('BK3', "SGP Libre inversion $vig04")
    ->setCellValue('BL3', "SGP Libre destinación $vig04")
    ->setCellValue('BM3', "SGP Alimentación escolar $vig04")
    ->setCellValue('BN3', "SGP Municipios rio Magdalena $vig04")
    ->setCellValue('BO3', "SGP APSB $vig04")
    ->setCellValue('BP3', "Credito $vig04")
    ->setCellValue('BQ3', "Transferencias de capital - Cofinanciacion departamento $vig04")
    ->setCellValue('BR3', "Transferencias de capital - Cofinanciacion nacion $vig04")
    ->setCellValue('BS3', "SGR $vig04")
    ->setCellValue('BT3', "Otros $vig04");
    
    $objPHPExcel->getSheet(0)
        -> getStyle ("A3:BT3")
        -> getFill ()
        -> setFillType (Fill :: FILL_SOLID)
        -> getStartColor ()
        -> setRGB ('99ddff');
    $objPHPExcel->getSheet(0)->getStyle("A3:BT3")->getFont()->setBold(true);
    $objPHPExcel->getSheet(0)->getStyle('A1:BT3')->applyFromArray($borders);
    $objPHPExcel->getSheet(0)->getStyle('A2:BT3')->applyFromArray($borders);
    $objPHPExcel->getSheet(0)->getStyle('A3:BT3')->applyFromArray($borders);

    $columns = getExcelColumns('A', 'BT');
    foreach ($columns as $column) {
        $objPHPExcel->getSheet(0)->getColumnDimension("$column")->setAutoSize(true);
    }

    if(!empty($data)){
        $total = count(is_countable($data) ? $data : (array) $data);
        $row = 4;
        for ($i=0; $i < $total ; $i++) {
            $fuente_01 = $fuente_02 = $fuente_03  = $fuente_04  = $fuente_05 = $fuente_06  = $fuente_07  = $fuente_08  = $fuente_09  = $fuente_10  = $fuente_11  = $fuente_12  = $fuente_13  = $fuente_14  = $fuente_15 = [];
            foreach ($fuentes as $key => $fuente) {
                if ($fuente["plan_indicativo_id"] == $data[$i]["id"]) {
                    switch ($fuente["fuente_id"]) {
                        case "1":
                            $fuente_01["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_01["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_01["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_01["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "2":
                            $fuente_02["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_02["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_02["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_02["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "3":
                            $fuente_03["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_03["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_03["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_03["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "4":
                            $fuente_04["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_04["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_04["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_04["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "5":
                            $fuente_05["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_05["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_05["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_05["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "6":
                            $fuente_06["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_06["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_06["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_06["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "7":
                            $fuente_07["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_07["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_07["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_07["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "8":
                            $fuente_08["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_08["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_08["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_08["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "9":
                            $fuente_09["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_09["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_09["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_09["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "10":
                            $fuente_10["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_10["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_10["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_10["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "11":
                            $fuente_11["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_11["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_11["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_11["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "12":
                            $fuente_12["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_12["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_12["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_12["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "13":
                            $fuente_13["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_13["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_13["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_13["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "14":
                            $fuente_14["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_14["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_14["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_14["vig_04"] = $fuente["valor_vig_04"];
                            break;
                        case "15":
                            $fuente_15["vig_01"] = $fuente["valor_vig_01"];
                            $fuente_15["vig_02"] = $fuente["valor_vig_02"];
                            $fuente_15["vig_03"] = $fuente["valor_vig_03"];
                            $fuente_15["vig_04"] = $fuente["valor_vig_04"];
                            break;
                    }
                }
            }
            
            $ejes = $obj->ejes($data[$i]['indicador_producto_id']);
            foreach ($ejes as $key => $eje) {
                $numeros = explode(',', $eje['ejes_concatenados']);
                $numeros_prefijados = array_map(fn($numero) => 'LE' . $numero, $numeros);
                $ejes[$key]['ejes_concatenados'] = implode(',', $numeros_prefijados);
            }
            
            $objPHPExcel->getSheet(0)
    
            ->setCellValue("A$row", $data[$i]['nombre_pdt'])
            ->setCellValue("B$row", $data[$i]['id'])
            ->setCellValue("C$row", $ejes[0]["ejes_concatenados"])
            ->setCellValue("D$row", $data[$i]['codigo_producto'])
            ->setCellValue("E$row", $data[$i]['nombre_producto'])
            ->setCellValue("F$row", $data[$i]['nombre_personalizado'])
            ->setCellValue("G$row", $data[$i]['meta_cuatrienio'])
            ->setCellValue("H$row", $data[$i]['tipo_acumulativo'])
            ->setCellValue("I$row", $data[$i]['valor_meta_vig_01'])
            ->setCellValue("J$row", $data[$i]['valor_meta_vig_02'])
            ->setCellValue("K$row", $data[$i]['valor_meta_vig_03'])
            ->setCellValue("L$row", $data[$i]['valor_meta_vig_04'])

            ->setCellValue("M$row", $fuente_01["vig_01"])
            ->setCellValue("N$row", $fuente_02["vig_01"])
            ->setCellValue("O$row", $fuente_03["vig_01"])
            ->setCellValue("P$row", $fuente_04["vig_01"])
            ->setCellValue("Q$row", $fuente_05["vig_01"])
            ->setCellValue("R$row", $fuente_06["vig_01"])
            ->setCellValue("S$row", $fuente_07["vig_01"])
            ->setCellValue("T$row", $fuente_08["vig_01"])
            ->setCellValue("U$row", $fuente_09["vig_01"])
            ->setCellValue("V$row", $fuente_10["vig_01"])
            ->setCellValue("W$row", $fuente_11["vig_01"])
            ->setCellValue("X$row", $fuente_12["vig_01"])
            ->setCellValue("Y$row", $fuente_13["vig_01"])
            ->setCellValue("Z$row", $fuente_14["vig_01"])
            ->setCellValue("AA$row", $fuente_15["vig_01"])
            
            ->setCellValue("AB$row", $fuente_01["vig_02"])
            ->setCellValue("AC$row", $fuente_02["vig_02"])
            ->setCellValue("AD$row", $fuente_03["vig_02"])
            ->setCellValue("AE$row", $fuente_04["vig_02"])
            ->setCellValue("AF$row", $fuente_05["vig_02"])
            ->setCellValue("AG$row", $fuente_06["vig_02"])
            ->setCellValue("AH$row", $fuente_07["vig_02"])
            ->setCellValue("AI$row", $fuente_08["vig_02"])
            ->setCellValue("AJ$row", $fuente_09["vig_02"])
            ->setCellValue("AK$row", $fuente_10["vig_02"])
            ->setCellValue("AL$row", $fuente_11["vig_02"])
            ->setCellValue("AM$row", $fuente_12["vig_02"])
            ->setCellValue("AN$row", $fuente_13["vig_02"])
            ->setCellValue("AO$row", $fuente_14["vig_02"])
            ->setCellValue("AP$row", $fuente_15["vig_02"])

            ->setCellValue("AQ$row", $fuente_01["vig_03"])
            ->setCellValue("AR$row", $fuente_02["vig_03"])
            ->setCellValue("AS$row", $fuente_03["vig_03"])
            ->setCellValue("AT$row", $fuente_04["vig_03"])
            ->setCellValue("AU$row", $fuente_05["vig_03"])
            ->setCellValue("AV$row", $fuente_06["vig_03"])
            ->setCellValue("AW$row", $fuente_07["vig_03"])
            ->setCellValue("AX$row", $fuente_08["vig_03"])
            ->setCellValue("AY$row", $fuente_09["vig_03"])
            ->setCellValue("AZ$row", $fuente_10["vig_03"])
            ->setCellValue("BA$row", $fuente_11["vig_03"])
            ->setCellValue("BB$row", $fuente_12["vig_03"])
            ->setCellValue("BC$row", $fuente_13["vig_03"])
            ->setCellValue("BD$row", $fuente_14["vig_03"])
            ->setCellValue("BE$row", $fuente_15["vig_03"])

            ->setCellValue("BF$row", $fuente_01["vig_04"])
            ->setCellValue("BG$row", $fuente_02["vig_04"])
            ->setCellValue("BH$row", $fuente_03["vig_04"])
            ->setCellValue("BI$row", $fuente_04["vig_04"])
            ->setCellValue("BJ$row", $fuente_05["vig_04"])
            ->setCellValue("BK$row", $fuente_06["vig_04"])
            ->setCellValue("BL$row", $fuente_07["vig_04"])
            ->setCellValue("BM$row", $fuente_08["vig_04"])
            ->setCellValue("BN$row", $fuente_09["vig_04"])
            ->setCellValue("BO$row", $fuente_10["vig_04"])
            ->setCellValue("BP$row", $fuente_11["vig_04"])
            ->setCellValue("BQ$row", $fuente_12["vig_04"])
            ->setCellValue("BR$row", $fuente_13["vig_04"])
            ->setCellValue("BS$row", $fuente_14["vig_04"])
            ->setCellValue("BT$row", $fuente_15["vig_04"])
            ;
            $row++;
        }
    }
  
    $objPHPExcel->setActiveSheetIndex(0);
    //----Guardar documento----
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="plan_indicativos_creados.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
    die();

?>
