<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/ConsolidadoCdpModel.php';
    session_start();

    class ConsolidadoCdpController extends ConsolidadoCdpModel{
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
                $request = $this->selectData($strFechaInicial,$strFechaFinal,$strArea,$strDependencia,$strTipo);
                $arrDatos = $request['datos'];
                $arrReversado = $request['reversado'];
                $total = count($arrDatos);
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDatos[$i];
                    $rev = array_values(array_filter($arrReversado,function($e) use($det){
                        return $e['cuenta'] == $det['cuenta'] && $e['productoservicio'] == $det['productoservicio']
                        && $e['fuente'] == $det['fuente'] && $e['indicador_producto'] == $det['indicador_producto']
                        && $e['bpin'] == $det['bpin'] && $e['dependencia'] == $det['dependencia'] && $e['area'] == $det['area'];
                    }));
                    if(!empty($rev)){
                        $totalCdp = $arrDatos[$i]['valor_cdp'];
                        $totalRev = $rev[0]['valor_cdp'];
                        $arrDatos[$i]['valor_cdp'] = $totalCdp-$totalRev;
                    }
                    $arrDatos[$i]['valor_rp'] = $this->selectSaldoRp(
                        $det['cdp'],
                        $det['vigencia'],
                        $det['cuenta'],
                        $det['fuente'],
                        $det['bpin'],
                        $det['indicador_producto'],
                        $det['productoservicio'],
                        $det['dependencia'],
                        $det['area'],
                        $det['medio_pago'],
                        $det['vigencia_gasto']
                    );
                    $arrDatos[$i]['valor_obligacion'] = $this->selectSaldoObligacion(
                        $strFechaInicial,
                        $strFechaFinal,
                        $det['vigencia'],
                        $det['cuenta'],
                        $det['fuente'],
                        $det['bpin'],
                        $det['indicador_producto'],
                        $det['productoservicio'],
                        $det['dependencia'],
                        $det['area'],
                        $det['medio_pago'],
                        $det['vigencia_gasto']
                    );
                    $arrDatos[$i]['valor_egreso'] = $this->selectSaldoPagos(
                        $strFechaInicial,
                        $strFechaFinal,
                        $det['vigencia'],
                        $det['cuenta'],
                        $det['fuente'],
                        $det['bpin'],
                        $det['indicador_producto'],
                        $det['productoservicio'],
                        $det['dependencia'],
                        $det['area'],
                        $det['medio_pago'],
                        $det['vigencia_gasto']
                    );
                    $arrDatos[$i]['format_cdp'] = formatNum($arrDatos[$i]['valor_cdp']);
                    $arrDatos[$i]['format_rp'] = formatNum($arrDatos[$i]['valor_rp']);
                    $arrDatos[$i]['format_obligacion'] = formatNum($arrDatos[$i]['valor_obligacion']);
                    $arrDatos[$i]['format_egreso'] = formatNum($arrDatos[$i]['valor_egreso']);
                    $arrDatos[$i]['rubro'] = $det['cuenta']."-".$det['fuente'];
                    $arrDatos[$i]['descripcion'] = $det['nombre_cuenta'];
                    if($det['bpin'] != ""){
                        $arrDatos[$i]['rubro'] = $det['indicador_producto']."-".$det['bpin']."-".$det['fuente']."-".$det['dependencia']."-".$det['vigencia_gasto']."-".$det['medio_pago']."-".$det['area'];
                        $arrDatos[$i]['descripcion'] = $det['nombre_proyecto'];
                    }
                }
                echo json_encode($arrDatos,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new ConsolidadoCdpController();
        if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "gen"){
            $obj->genData();
        }
    }

?>
