<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/ConsolidadoRpModel.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    class ConsolidadoRpController extends ConsolidadoRpModel{
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = [
                    "dependencias"=>$this->selectDependencias(),
                    "tipos"=>$this->selectTipos(),
                    "areas"=>$this->selectAreas()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function genData(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strArea = strClean($_POST['area']);
                $strDependencia = strClean($_POST['dependencia']);
                $strTipo = strClean($_POST['tipo']);
                $strVigencia = strClean($_POST['vigencia']);
                $strFiltroSaldo = strClean($_POST['filtro_saldo']);
                $strFiltroPagar = strClean($_POST['filtro_pagar']);

                $request = $this->selectData($strFechaInicial,$strFechaFinal,$strArea,$strDependencia,$strTipo,$strVigencia);
                $arrDatos = $request;
                $total = count(is_array($arrDatos ?? null) ? $arrDatos : []);
                $totalSaldo = 0;
                $totalRp = 0;
                $totalObligacion = 0;
                $totalPago = 0;
                $totalPagar = 0;

                $arrReporte = [];
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDatos[$i];

                    $det['valor_rp'] = $this->selectSaldoRp(
                        $det['cdp'],
                        $det['vigencia'],
                        $det['cuenta'],
                        $det['fuente'],
                        $det['bpin'],
                        $det['indicador_producto'],
                        $det['dependencia'],
                        $det['area'],
                        $det['medio_pago'],
                        $det['vigencia_gasto'],
                        $det['valor_rp'],
                        $det['productoservicio'],
                        $det['detalle_sectorial'],
                        $det['documento'],
                        $det['rp'],
                    );

                    $det['valor_obligacion'] = $this->selectSaldoObligacion(
                        $strFechaInicial,
                        $strFechaFinal,
                        $det['vigencia'],
                        $det['cuenta'],
                        $det['fuente'],
                        $det['bpin'],
                        $det['indicador_producto'],
                        $det['dependencia'],
                        $det['area'],
                        $det['medio_pago'],
                        $det['vigencia_gasto'],
                        $det['rp'],
                        $det['productoservicio'],
                        $det['detalle_sectorial'],
                        $det['documento'],
                    );

                    $det['valor_egreso'] = $this->selectSaldoPagos(
                        $strFechaInicial,
                        $strFechaFinal,
                        $det['vigencia'],
                        $det['cuenta'],
                        $det['fuente'],
                        $det['bpin'],
                        $det['indicador_producto'],
                        $det['dependencia'],
                        $det['area'],
                        $det['medio_pago'],
                        $det['vigencia_gasto'],
                        $det['rp'],
                        $det['productoservicio'],
                        $det['detalle_sectorial'],
                        $det['documento'],
                    );

                    $det['valor_pagar']= $det['valor_obligacion']-$det['valor_egreso'];
                    $det['valor_saldo']= $det['valor_rp']-$det['valor_obligacion'];
                    $det['descripcion'] = $det['nombre_cuenta'];

                    $det['format_saldo'] = formatNum($det['valor_rp']-$det['valor_obligacion']);
                    $det['format_pagar'] = formatNum($det['valor_obligacion']-$det['valor_egreso']);
                    $det['format_rp'] = formatNum($det['valor_rp']);
                    $det['format_obligacion'] = formatNum($det['valor_obligacion']);
                    $det['format_egreso'] = formatNum($det['valor_egreso']);

                    if($det['bpin'] != ""){
                        $det['rubro'] = $det['indicador_producto']."-".$det['bpin']."-".$det['fuente']."-".$det['dependencia']."-".$det['vigencia_gasto']."-".$det['medio_pago'];
                        $det['descripcion'] = $det['nombre_proyecto'];
                    }else if($det['bpin'] == "" && $det['productoservicio'] != ""){
                        $det['rubro'] = $det['cuenta']."-".$det['productoservicio']."-".$det['fuente']."-".$det['dependencia']."-".$det['vigencia_gasto']."-".$det['medio_pago'];
                    }else{
                        $det['rubro'] = $det['cuenta']."-".$det['fuente']."-".$det['dependencia']."-".$det['vigencia_gasto']."-".$det['medio_pago'];
                    }

                    if($this->filtroDatos($strFiltroSaldo,$strFiltroPagar,$det)){
                        array_push($arrReporte,$det);
                        $totalSaldo += $det['valor_saldo'];
                        $totalRp += $det['valor_rp'];
                        $totalObligacion += $det['valor_obligacion'];
                        $totalPago += $det['valor_egreso'];
                        $totalPagar += $det['valor_pagar'];
                    }

                }
                $arrData = [
                    "datos"=>$arrReporte,
                    "totales"=>[
                        "total_saldo"=>$totalSaldo,
                        "total_rp"=>$totalRp,
                        "total_obligacion"=>$totalObligacion,
                        "total_egreso"=>$totalPago,
                        "total_pagar"=>$totalPagar,
                        "format_saldo"=>formatNum($totalSaldo),
                        "format_rp"=>formatNum($totalRp),
                        "format_obligacion"=>formatNum($totalObligacion),
                        "format_egreso"=>formatNum($totalPago),
                        "format_pagar"=>formatNum($totalPagar)
                    ]
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function filtroDatos($strFiltroSaldo,$strFiltroPagar,$det){
            $flag = false;
            if($strFiltroSaldo == 1 && $strFiltroPagar == "" && $det['valor_saldo'] > 0){
                $flag = true;
            }
            if($strFiltroPagar == 1 && $strFiltroSaldo == "" && $det['valor_pagar'] > 0){
                $flag = true;
            }
            if($strFiltroSaldo == 2 && $strFiltroPagar == "" && $det['valor_saldo'] == 0){
                $flag = true;
            }
            if($strFiltroPagar == 2 && $strFiltroSaldo == "" && $det['valor_pagar'] == 0){
                $flag = true;
            }
            if($strFiltroSaldo == 1 && $strFiltroPagar == 1 && $det['valor_saldo'] > 0 && $det['valor_pagar'] > 0){
                $flag = true;
            }
            if($strFiltroSaldo == 1 && $strFiltroPagar == 2 && $det['valor_saldo'] > 0 && $det['valor_pagar'] == 0){
                $flag = true;
            }
            if($strFiltroSaldo == 2 && $strFiltroPagar == 2 && $det['valor_saldo'] == 0 && $det['valor_pagar'] == 0){
                $flag = true;
            }
            if($strFiltroSaldo == 2 && $strFiltroPagar == 1 && $det['valor_saldo'] == 0 && $det['valor_pagar'] > 0){
                $flag = true;
            }
            if($strFiltroSaldo == "" && $strFiltroPagar == ""){
                $flag = true;
            }

            return $flag;
        }
    }

    if($_POST){
        $obj = new ConsolidadoRpController();
        if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "gen"){
            $obj->genData();
        }
    }

?>
