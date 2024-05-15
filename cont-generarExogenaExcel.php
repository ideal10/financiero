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
        public function getExogena(){
            if(!empty($_SESSION)){
                if($_GET){
                    if(empty($_GET['formato']) || empty($_GET['fecha'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $formato = $_GET['formato'];
                        $fecha = $_GET['fecha'];
                        $columnas = $this->selectColumnas($formato);
                        $filas = $this->selectFilas($formato,$fecha,$columnas);
                        $data = $this->fillCeldas($columnas,$filas);
                        $arrResponse = array("status"=>true,"data"=>$data);
                    }
                    return $arrResponse;
                }
            }
            die();
        }
        public function fillCeldas($columnas,$filas){
            $totalColumnas = count($columnas);
            $totalFilas = count($filas);
            for ($i=0; $i < $totalColumnas ; $i++) {
                for ($j=0; $j < $totalFilas ; $j++) {
                    $tercero = $filas[$j]['tercero'] != null ? $filas[$j]['tercero'] : "";
                    $colFilas = $filas[$j]['columnas'];
                    $totalColFilas = count($colFilas);
                    //Celdas de columnas fijas
                    if($i==0)$columnas[$i]['celdas'][$j] = $filas[$j]['concepto'];
                    if($i==1)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['tipodoc']:"";
                    if($i==2)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['cedulanit']:"";
                    if($i==3)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['codver']:"";
                    if($i==4)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['apellido1']:"";
                    if($i==5)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['apellido2']:"";
                    if($i==6)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['nombre1']:"";
                    if($i==7)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['nombre2']:"";
                    if($i==8)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['razonsocial']:"";
                    if($i==9)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['direccion']:"";
                    if($i==10)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['depto']:"";
                    if($i==11)$columnas[$i]['celdas'][$j] = $tercero != ""? $tercero['mnipio']:"";
                    if($i==12)$columnas[$i]['celdas'][$j] = 167;
                    //Celdas de columnas calculadas
                    if($i>12){
                        $columnas[$i]['celdas'][$j] = 0;
                        for ($k=0; $k < $totalColFilas ; $k++) {
                            if($columnas[$i]['columna'] == $colFilas[$k]['columna']){
                                $columnas[$i]['celdas'][$j] = $colFilas[$k]['valor_cuenta'] ? $colFilas[$k]['valor_cuenta'] :0;
                                break;
                            }
                        }
                    }
                }
            }
            return $columnas;
        }
        public function selectFilas($formato,$fecha,$columnas){
            $arrColumnas = array_values(array_filter($columnas,function($e){return $e['tipo'] == 2;}));
            $arrMovimientosCuenta = $this->selectMovimientosCuenta($fecha,$formato);
            $totalColumnas = count($arrColumnas);
            $arrFilas = $this->filtrarMovimientosTercero($arrMovimientosCuenta);
            $totalFilas = count($arrFilas);

            //Itero filas a mostrar
            for ($i=0; $i < $totalFilas; $i++) {
                $arrNewColumnas = $arrColumnas;
                $columnasInfo = $arrFilas[$i]['columnas_info'];
                $totalColumnasInfo = count($columnasInfo);
                for ($j=0; $j< $totalColumnasInfo; $j++) {
                    //Filtro el valor por tipo de cuenta, si es debito,crédito,saldo, debito/credito
                    if($columnasInfo[$j]['tipo'] == 1){
                        $valor = $arrFilas[$i]['debito'];
                    }else if($columnasInfo[$j]['tipo'] == 2 ){
                        $valor = $arrFilas[$i]['credito'];
                    }else if($columnasInfo[$j]['tipo'] == 3){
                        $valor = $arrFilas[$i]['saldo_anterior']+$arrFilas[$i]['debito']-$arrFilas[$i]['credito'];
                    }else if($columnasInfo[$j]['tipo'] == 4){
                        $valor = $arrFilas[$i]['debito']-$arrFilas[$i]['credito'];
                    }
                    //Asigno el valor a su respectiva columna
                    $columnasInfo[$j]['valor'] = $valor;
                }
                //Ahora, recorro las columnas originales.
                for ($k=0; $k < $totalColumnasInfo; $k++) {
                    for ($j=0; $j< $totalColumnas; $j++) {
                        /*
                        Aquí, asigno el valor de columnas info en las columnas originales para posteriormente guardarlas en las filas
                        Ya que las columnas originales son las que se muestran en la vista.
                        */
                        if($columnasInfo[$k]['columna'] == $arrNewColumnas[$j]['columna'] && $columnasInfo[$k]['valor'] >= $arrNewColumnas[$j]['valor']){
                            $arrNewColumnas[$j]['valor_cuenta'] += $columnasInfo[$k]['valor'];
                            break;
                        }
                    }
                }
                $arrFilas[$i]['columnas'] = $arrNewColumnas;
            }
            usort($arrFilas,function($a,$b){
                return strcmp($a['cedulanit'],$b['cedulanit']);
            });
            return $arrFilas;
        }
        public function filtrarMovimientosTercero($arrMovimientosCuenta){
            $arrFilas = [];
            $totalMovimientos = count($arrMovimientosCuenta);
            //Filtro los movimientos por tercero y los agrego a un nuevo array
            for ($i=0; $i < $totalMovimientos; $i++) {
                $totalFilas = count($arrFilas);
                if($totalFilas>0){
                    $flag = true;
                    for ($j=0; $j < $totalFilas; $j++) {
                        //Si el tercero ya existe, se deben sumar los valores
                        if($arrFilas[$j]['cedulanit'] == $arrMovimientosCuenta[$i]['cedulanit']){
                            $arrFilas[$j]['debito']+=$arrFilas[$j]['debito'];
                            $arrFilas[$j]['credito']+=$arrFilas[$j]['credito'];
                            $arrFilas[$j]['saldo_anterior']+=$arrFilas[$j]['saldo_anterior'];
                            $arrColumnas = $arrFilas[$j]['columnas_info'];
                            $nuevaCol = $arrMovimientosCuenta[$i]['columnas_info'][0];
                            array_push($arrColumnas,$nuevaCol);
                            $arrFilas[$j]['columnas_info'] = $arrColumnas;
                            $flag = false;
                            break;
                        }
                    }
                    if($flag){
                        array_push($arrFilas,$arrMovimientosCuenta[$i]);
                    }
                }else{
                    array_push($arrFilas,$arrMovimientosCuenta[$i]);
                }
            }
            return $arrFilas;
        }
        public function selectMovimientosCuenta($fecha,$formato){
            $arrConceptos = mysqli_fetch_all(mysqli_query($this->linkbd,"SELECT * FROM contexogenaparametros_det WHERE formato = '$formato'"),MYSQLI_ASSOC);
            $arrMovimientosCuenta = [];
            $totalConceptos = count($arrConceptos);
            //Itero conceptos configurados
            for ($i=0; $i < $totalConceptos ; $i++) {
                //Movimientos de cuentas
                $sql = "SELECT distinct
                comprobante_det.cuenta,
                comprobante_det.tercero,
                sum(comprobante_det.valdebito) as debito,
                sum(comprobante_det.valcredito) as credito
                from comprobante_cab,comprobante_det
                where comprobante_det.cuenta = '{$arrConceptos[$i]['cuenta']}'
                and comprobante_cab.fecha between '{$fecha}-01-01' and '{$fecha}-12-31' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp
                and comprobante_det.numerotipo=comprobante_cab.numerotipo and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7'
                and comprobante_cab.tipo_comp <> '102' and comprobante_cab.tipo_comp <> '100' and comprobante_cab.tipo_comp <> '101'
                and comprobante_cab.tipo_comp <> '103' and comprobante_cab.tipo_comp <> '104' and comprobante_det.tipo_comp <> 19
                group by comprobante_det.cuenta, comprobante_det.tercero order by comprobante_det.cuenta, comprobante_cab.fecha,
                comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det;";
                $movimientos = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
                $totalMov = count($movimientos);

                //Itero movimientos de las cuentas configuradas
                for ($j=0; $j < $totalMov; $j++) {

                    $tercero = $this->selectTercero($movimientos[$j]['tercero']);
                    //Saldo anterior
                    $sqlPeriodoAnterior = "SELECT
                    comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof
                    from comprobante_cab,comprobante_det
                    where comprobante_det.cuenta =	'{$arrConceptos[$i]['cuenta']}' and  comprobante_cab.fecha
                    between '{$fecha}-01-01' and '{$fecha}-12-31'
                    and comprobante_det.tipo_comp=comprobante_cab.tipo_comp
                    and comprobante_det.numerotipo=comprobante_cab.numerotipo
                    and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7'
                    group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";

                    $periodoAnterior = mysqli_query($this->linkbd,$sqlPeriodoAnterior)->fetch_assoc();
                    $saldoAnterior = $periodoAnterior['saldof'];

                    //Busco saldo comprobante inicial
                    $sqlComprobanteInicial = "SELECT distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof
                    from comprobante_cab,comprobante_det
                    where comprobante_det.tercero='{$tercero['cedulanit']}' and comprobante_det.cuenta = '{$saldoAnterior['cuenta']}'
                    and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo
                    and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='7'
                    AND YEAR(comprobante_cab.fecha) = '$fecha' AND comprobante_cab.tipo_comp <> '7'
                    group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";

                    $saldoComprobanteInicial = mysqli_query($this->linkbd,$sqlComprobanteInicial)->fetch_assoc()['saldof'];
                    $saldoAnterior = round($saldoAnterior+$saldoComprobanteInicial,2);
                    $movimientos[$j]['cedulanit'] = $movimientos[$j]['tercero'];
                    $movimientos[$j]['tercero'] = $tercero;
                    $movimientos[$j]['concepto'] = $arrConceptos[$i]['concepto'];
                    $movimientos[$j]['saldo_anterior'] = $saldoAnterior;
                    $movimientos[$j]['columnas_info'] = [array(
                        "columna"=>$arrConceptos[$i]['columna_id'],
                        "tipo"=>$arrConceptos[$i]['tipo']
                    )];
                    array_push($arrMovimientosCuenta,$movimientos[$j]);
                }
            }
            return $arrMovimientosCuenta;
        }
        public function selectTercero($tercero){
            $sql="SELECT * FROM terceros WHERE cedulanit = '$tercero'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            return $request;
        }
        public function selectColumnas($formato){
            $sql ="SELECT cab.valor,cab.columna,cab.visible,cab.tipo,col.nombre
            FROM contexogenaparametros_cab cab
            INNER JOIN contexogenacolumnas col
            ON cab.columna = col.id
            WHERE formato = '$formato'";
            $columnas = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $totalCol = count($columnas);
            for ($i=0; $i < $totalCol ; $i++) {
                $columnas[$i]['check'] = boolval($columnas[$i]['visible']);
            }
            return $columnas;
        }
    }
    if($_GET){

        $obj = new Plantilla();
        $request = $obj->getExogena();
        if($request['status']){
            $formato = $_GET['formato'];
            $fecha = $_GET['fecha'];
            $arrColumnas = array_values(array_filter($request['data'],function($e){return $e['visible'] == 1;}));
            $objPHPExcel = new PHPExcel();

            $objPHPExcel->getSheet(0)->setTitle("Exogena");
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
            -> getStyle ("A1")
            -> getFill ()
            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
            -> getStartColor ()
            -> setRGB ('C8C8C8');
            $objPHPExcel->getSheet(0)
            -> getStyle ("A1:A2")
            -> getFont ()
            -> setBold ( true )
            -> setName ( 'Verdana' )
            -> setSize ( 10 )
            -> getColor ()
            -> setRGB ('000000');
            $objPHPExcel->getSheet(0)
            -> getStyle ('A1:A2')
            -> getAlignment ()
            -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );
            $objPHPExcel->getSheet(0)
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
            $totalColumnas = count($arrColumnas);
            $colChar = "A";

            //Itero columnas
            for ($i=0; $i < $totalColumnas; $i++) {

                $objPHPExcel->getSheet(0)->setCellValue($colChar."3", $arrColumnas[$i]['nombre']);
                $objPHPExcel->getSheet(0)
                -> getStyle ("A3:".$colChar."3")
                -> getFill ()
                -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('99ddff');
                $objPHPExcel->getSheet(0)->getStyle("A3:".$colChar."3")->getFont()->setBold(true);
                $objPHPExcel->getSheet(0)->getStyle("A1:".$colChar."1")->applyFromArray($borders);
                $objPHPExcel->getSheet(0)->getStyle("A2:".$colChar."2")->applyFromArray($borders);
                $objPHPExcel->getSheet(0)->getStyle("A3:".$colChar."3")->applyFromArray($borders);
                $objPHPExcel->getSheet(0)->getColumnDimension($colChar)->setAutoSize(true);

                //Itero celdas de cada columna
                $celdas = $arrColumnas[$i]['celdas'];
                $totalCeldas = count($celdas);
                $row = 4;
                for ($j=0; $j < $totalCeldas ; $j++) {
                    $objPHPExcel->getSheet(0)->setCellValue($colChar.$row, $celdas[$j]);
                    $row++;
                }

                $colChar++;
            }
            /*
            //Filas
            $totalFilas = count($arrFilas);
            $row = 4;
            for ($i=0; $i < $totalFilas; $i++) {
                $tercero = $arrFilas[$i]['tercero'] != null ? $arrFilas[$i]['tercero'] : "";
                $columnas = $arrFilas[$i]['columnas'];
                $totalColumnas = count($columnas);
                if($arrColumnas[0]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("A$row", $arrFilas[$i]['concepto']);
                if($arrColumnas[1]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("B$row", $tercero != "" ? $tercero['tipodoc'] : "");
                if($arrColumnas[2]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("C$row", $tercero != "" ? $tercero['cedulanit'] : "");
                if($arrColumnas[3]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("D$row", $tercero != "" ? $tercero['codver'] : "");
                if($arrColumnas[4]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("E$row", $tercero != "" ? $tercero['apellido1'] : "");
                if($arrColumnas[5]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("F$row", $tercero != "" ? $tercero['apellido2'] : "");
                if($arrColumnas[6]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("G$row", $tercero != "" ? $tercero['nombre1'] : "");
                if($arrColumnas[7]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("H$row", $tercero != "" ? $tercero['nombre2'] : "");
                if($arrColumnas[8]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("I$row", $tercero != "" ? $tercero['razonsocial'] : "");
                if($arrColumnas[9]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("J$row", $tercero != "" ? $tercero['direccion'] : "");
                if($arrColumnas[10]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("K$row", $tercero != "" ? $tercero['depto'] : "");
                if($arrColumnas[11]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("L$row", $tercero != "" ? $tercero['mnpio'] : "");
                if($arrColumnas[12]['visible']==1)$objPHPExcel->getSheet(0)->setCellValue("M$row", 167);
                //$objPHPExcel->getSheet(0)->setCellValue($colChar."3", $arrColumnasAct[$i]['nombre']);
                $row++;
            }*/

            $objPHPExcel->getSheet(0)->getStyle('A:'.$colChar)->applyFromArray(
                array(
                    'alignment' => array(
                        'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                        'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                    )
                )
            );
            $objPHPExcel->getSheet(0)
            ->mergeCells('A1:'.$colChar."1")
            ->mergeCells('A2:'.$colChar."2")
            ->setCellValue('A1', 'CONTABILIDAD')
            ->setCellValue('A2', 'INFORME EXÓGENA FORMATO '.$formato." AÑO ".$fecha);

            $objPHPExcel->getSheet(0)
            -> getStyle ('A3:'.$colChar."3")
            -> getAlignment ()
            -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) );

            $objPHPExcel->setActiveSheetIndex(0);
            //----Guardar documento----
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment;filename="exogena_formato_'.$formato.'_'.$fecha.'.xlsx"');
            header('Cache-Control: max-age=0');
            $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel2007');
            $objWriter->save('php://output');
        }else{
            echo "Error de datos";
        }
        die();
    }

?>
