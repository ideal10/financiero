<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/ConsolidadoSolicitudModel.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    class ConsolidadoSolicitudController extends ConsolidadoSolicitudModel{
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
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strArea = strClean($_POST['area']);
                $strDependencia = strClean($_POST['dependencia']);
                $strTipo = strClean($_POST['tipo']);
                $strVigencia = date_format(date_create("now"),"Y");
                $request = $this->selectData($strFechaInicial,$strFechaFinal,$strArea,$strDependencia,$strTipo,$strVigencia);
                $arrDatos = $request;
                $total = 0;
                foreach ($arrDatos as &$data) {
                    $total+=$data['total']; $data['format_total'] = formatNum($data['total']);
                    if($data['bpin'] != ""){
                        $data['rubro'] = $data['indicador_producto']."-".$data['bpin']."-".$data['fuente']."-".$data['dependencia']."-".$data['vigencia_gasto']."-".$data['medio_pago']."-".$data['area'];
                        $data['descripcion'] = $data['nombre_proyecto'];
                    }else if($data['bpin'] == "" && $data['productoservicio'] != ""){
                        $data['rubro'] = $data['cuenta']."-".$data['productoservicio']."-".$data['fuente'];
                    }else{
                        $data['rubro'] = $data['cuenta']."-".$data['fuente'];
                    }
                }
                $arrData = [
                    "datos"=>$arrDatos,
                    "totales"=>[
                        "total"=>$total,
                        "format_total"=>formatNum($total),
                    ]
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new ConsolidadoSolicitudController();
        if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "gen"){
            $obj->genData();
        }
    }

?>
