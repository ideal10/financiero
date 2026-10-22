<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/ReporteComisionModel.php';

    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    class ReporteComisionController extends ReporteComisionModel{

        public function getSearch(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['obligacion']);
                $strDocumento = strtoupper(replaceChar(strClean($_POST['documento'])));
                $arrObligaciones = $this->selectObligaciones($strFechaInicial,$strFechaFinal,$strCodigo,$strDocumento);
                $arrLegalizacion = $this->selectLegalizacion($strFechaInicial,$strFechaFinal,$strCodigo,$strDocumento);
                $arrDevolucion = $this->selectDevolucion($strFechaInicial,$strFechaFinal,$strCodigo,$strDocumento);
                $arrData = $this->orderData($arrLegalizacion,$arrDevolucion,$arrObligaciones);
                $html = $this->getHtml($arrData);
                $arrResponse = array("data"=>$arrData,"html"=>$html);
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getHtml($arrData){
            $html="";
            foreach ($arrData as $data) {
                $arrDet = $data['detalle'];
                $html.='
                    <tr class="text-center bg-primary text-white fw-bold">
                        <td>N. Obligación</td>
                        <td>Concepto</td>
                        <td>CC/NIT</td>
                        <td>Nombre</td>
                        <td colspan="2">Valor</td>
                    </tr>
                    <tr>
                        <td class="text-center">'.$data['obligacion'].'</td>
                        <td>'.$data['concepto'].'</td>
                        <td>'.$data['tercero'].'</td>
                        <td>'.$data['nombre_tercero'].'</td>
                        <td colspan="2" class="text-right">'.formatNum($data['valor_obligacion']).'</td>
                    </tr>
                    <tr class="text-center bg-blue-water fw-bold">
                        <td>Consecutivo</td>
                        <td>Detalle</td>
                        <td>Tipo</td>
                        <td>Fecha</td>
                        <td>Porcentaje</td>
                        <td>Valor</td>
                    </tr>
                ';
                foreach ($arrDet as $det) {
                    $html.='
                        <tr>
                            <td class="text-center">'.$det['consecutivo'].'</td>
                            <td>'.$det['detalle'].'</td>
                            <td class="text-center">'.$det['tipo'].'</td>
                            <td class="text-center">'.$det['fecha'].'</td>
                            <td class="text-center">'.$det['porcentaje'].'%</td>
                            <td class="text-right">'.formatNum($det['valor']).'</td>
                        </tr>
                    ';
                }
                $html.='
                    <tr class="fw-bold bg-blue-light">
                        <td colspan="4" class="text-right">Total</td>
                        <td class="text-center">'.$data['total_porcentaje'].'%</td>
                        <td class="text-right">'.formatNum($data['total_valor']).'</td>
                    </tr>
                ';

            }
            return $html;
        }
        public function orderData($arrLegalizacion,$arrDevolucion,$arrObligaciones){
            $arrNewData = [];
            foreach ($arrObligaciones as $data) {
                $arrLega = array_values(array_filter(is_array($arrLegalizacion ?? null) ? $arrLegalizacion : [],function($e) use($data){return $data['obligacion'] == $e['obligacion'];}));
                $arrDevo = array_values(array_filter(is_array($arrDevolucion ?? null) ? $arrDevolucion : [],function($e) use($data){return $data['obligacion'] == $e['obligacion'];}));
                $arrDet = [];
                $totalValor = 0;
                $totalPorcentaje = 0;
                foreach ($arrLega as $det) {
                    $totalValor+=$det['valor_legalizacion'];
                    $det['tipo'] = "Legalización";
                    $det['valor'] = $det['valor_legalizacion'];
                    $det['porcentaje'] =  intval(($det['valor_legalizacion']/$data['valor_obligacion'])*100);
                    array_push($arrDet,$det);
                }
                foreach ($arrDevo as $det) {
                    $totalValor+=$det['valor_devolucion'];
                    $det['tipo'] = "Devolución";
                    $det['valor'] = $det['valor_devolucion'];
                    $det['porcentaje'] =  intval(($det['valor_devolucion']/$data['valor_obligacion'])*100);
                    array_push($arrDet,$det);
                }
                $totalPorcentaje = intval(($totalValor/$data['valor_obligacion'])*100);
                $data['nombre_tercero'] = getNombreTercero($data['tercero']);
                $data['total_porcentaje'] = $totalPorcentaje;
                $data['total_valor'] = $totalValor;
                $data['detalle'] = $arrDet;
                array_push($arrNewData,$data);
            }
            usort($arrNewData,function($a,$b){return $a['obligacion'] > $b['obligacion'];});
            return $arrNewData;
        }
    }

    if($_POST){
        $obj = new ReporteComisionController();
        if($_POST['action'] == "search"){
            $obj->getSearch();
        }

    }

?>
