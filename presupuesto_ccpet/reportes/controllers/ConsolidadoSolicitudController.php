<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/ConsolidadoSolicitudModel.php';
    session_start();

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
                $strArea = strClean($_POST['area']);
                $strVigencia = date_format(date_create("now"),"Y");
                $request = $this->selectData($strFechaInicial,$strFechaFinal,$strArea,$strVigencia);
                $arrDatos = $request;
                $total = 0;
                foreach ($arrDatos as &$data) {$total+=$data['total']; $data['format_total'] = formatNum($data['total']);}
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
