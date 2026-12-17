<?php
namespace App\Http\Controllers\Tesoreria\Herramientas;

use App\Http\Controllers\Controller;
use HelperNomina;

    class DeclaracionRetencionesController extends Controller{
        private $data;

        public function __construct(){
            $this->data = json_decode(file_get_contents("php://input"),true);
            
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:tesoreria/herramientas/declaracion-retenciones/menu');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function menu(){
            if(checkPermiso("r","tesoreria/herramientas/declaracion-retenciones/menu")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/herramientas/declaracion-retenciones/menu"],
                ];

                $data['titulo_pagina'] = "Declaracion de retenciones";
                $data['nombre_tipo_pagina'] ="Menú";
                $data['js'] = "menu.js";
                $this->view->getView($this,"declaracion-retenciones-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function banco(){
            if(checkPermiso("r","tesoreria/herramientas/declaracion-retenciones/menu")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/herramientas/declaracion-retenciones/por-documento"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/herramientas/declaracion-retenciones/menu"],
                    "excel" => ["mostrar"=>true,"funcion"=>"isModal = true;selectMode=2"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"isModal = true;selectMode=1"],
                ];

                $data['titulo_pagina'] = "Declaracion de retenciones";
                $data['nombre_tipo_pagina'] ="Por banco";
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Herramientas/declaracion_retencion_banco.js";
                $this->view->getView($this,"declaracion-retenciones-banco",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function documento(){
            if(checkPermiso("r","tesoreria/herramientas/declaracion-retenciones/menu")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/herramientas/declaracion-retenciones/por-documento"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/herramientas/declaracion-retenciones/menu"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportar('excel','documento')"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportar('pdf','documento')"],
                ];

                $data['titulo_pagina'] = "Declaracion de retenciones";
                $data['nombre_tipo_pagina'] ="Por documento";
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Herramientas/declaracion_retencion_documento.js";
                $this->view->getView($this,"declaracion-retenciones-documento",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function exportar(){
            if(checkPermiso("r","tesoreria/herramientas/declaracion-retenciones/menu")){
                $tipo = $_POST["tipo"];
                $documento = $_POST["documento"];

                $arrInfo = $this->getInfo($documento);

                $data['titulo_pagina'] = $documento == "documento" 
                ? "DECLARACIÓN DE RETENCIONES POR DOCUMENTO" : "DECLARACIÓN DE RETENCIONES POR BANCO";
                $data['nombre_archivo'] ="{$data['titulo_pagina']}"."_".random_int(0, mt_getrandmax())*1000;
                $data['modulo'] = "TESORERIA";
                $data['data'] = $arrInfo;
                $data["banco"] = $arrInfo["banco"];
                $data["banco_det"] = $arrInfo["banco_det"];

                if(!empty($data['data'])){
                    if($tipo == "excel"){
                        $this->view->getView($this,"declaracion-retenciones-$documento-excel",$data);
                    }else{
                        $this->view->getView($this,"declaracion-retenciones-$documento-pdf",$data);
                    }

                }else{
                    echo "Error de datos";
                }

            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","tesoreria/herramientas/declaracion-retenciones/menu")){
                $arrData = array_merge(
                    $this->model->selectRetenciones(),
                    $this->model->selectIngresos(),
                    $this->model->selectVariablesRetenciones(),
                    $this->model->selectVariablesSsf(),
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function calcular(){
            if(checkPermiso("r","tesoreria/herramientas/declaracion-retenciones/menu")){
                $tipo = $_POST["tipo"];
                $arrInfo = $this->getInfo($tipo);

                if($tipo == "documento"){
                    $arrResponse = ["data"=>$arrInfo,"html"=>$this->getHtml($arrInfo['data'])];
                }else{
                    $arrResponse = $arrInfo;
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function getInfo($tipo="documento"){
            $arrInfo = [];
            $arrData = json_decode($_POST['data'],true);
            $strFechaInicial = $_POST['fecha_inicial'];
            $strFechaFinal = $_POST['fecha_final'];
            $strDestino = $_POST['destino'];

            $parametros = getTesoParametros()["conta_pago"];
            $retencionNomina = HelperNomina::getParametrosNomina()['retencion'];
            $totalData= count((array) $arrData);
            for ($i=0; $i < $totalData ; $i++) {
                $data = $arrData[$i];
                if($data['sigla']=="R"){

                    if($data['id']== $retencionNomina){
                        $arrRete34 = $this->model->selectRete34($strFechaInicial,$strFechaFinal,$data,$tipo);
                        array_push($arrInfo,$arrRete34);
                    }

                    $arrOrden = $this->model->selectOrdenPago($strFechaInicial,$strFechaFinal,$data,$strDestino,$parametros,$tipo);
                    $arrPagoTerceros = $this->model->selectPagoTerceros($strFechaInicial,$strFechaFinal,$data,$strDestino,$tipo);
                    if(!empty($arrOrden)){
                        
                        array_push($arrInfo,$arrOrden);
                    }
                    if(!empty($arrPagoTerceros)){
                        array_push($arrInfo,$arrPagoTerceros);
                    }

                }else if($data['sigla']=="I"){
                    $arrRecaudo = $this->model->selectRecaudos($strFechaInicial,$strFechaFinal,$data,$tipo);
                    $arrRecaudoPropio = $this->model->selectRecaudosPropios($strFechaInicial,$strFechaFinal,$data,$tipo);
                    $arrRecaudoTransferencia = $this->model->selectRecaudosTransferencias($strFechaInicial,$strFechaFinal,$data,$tipo);
                    if(!empty($arrRecaudo)){
                        array_push($arrInfo,$arrRecaudo);
                    }
                    if(!empty($arrRecaudoPropio)){
                        array_push($arrInfo,$arrRecaudoPropio);
                    }
                    if(!empty($arrRecaudoTransferencia)){
                        array_push($arrInfo,$arrRecaudoTransferencia);
                    }
                }else if($data['sigla']=="D"){
                    $arrNomina = $this->model->selectDescuentosNomina($strFechaInicial,$strFechaFinal,$data,$strDestino,$parametros,$tipo);
                    $arrNominaSsf = $this->model->selectDescuentosNominaSsf($strFechaInicial,$strFechaFinal,$data,$strDestino,$tipo);
                    
                    if(!empty($arrNomina)){
                        array_push($arrInfo,$arrNomina);
                    }

                    if(!empty($arrNominaSsf)){
                        array_push($arrInfo,$arrNominaSsf);
                    }
                }
            }

            if($tipo == "documento"){
                return $this->fixArrayInfo($arrInfo);
            }else{
                $arrInfo = $this->fixArrayInfo($arrInfo);
                $arrBanks = $this->filterByBanks($arrInfo['data']);
                $arrBanksDet = $this->filterByBanksDet($arrInfo['data']);
                return [
                    "data"=>$arrInfo,
                    "banco"=>$arrBanks,
                    "banco_det"=>$arrBanksDet,
                    "html"=>$this->getHtmlDetail($arrBanks),
                    "html_bancos"=>$this->getHtmlBancos($arrBanksDet)
                ];
            }
        }

        private function fixArrayInfo(array $arrInfo){
            $arrData = [];
            $total = 0;
            $cuentas = 0;
            foreach ($arrInfo as $cab) {
                foreach ($cab as $det) {
                    if($det['cuentas']>0 || $det['valor']>0){
                        $total+=$det['valor'];
                        $cuentas+=$det['cuentas'];
                        array_push($arrData,$det);
                    }
                }
            }
            return [
                "total_cuentas"=>$cuentas,
                "total_valor"=>$total,
                "total_valor_letras"=>convertir($total)." PESOS M/CTE",
                "data"=>$arrData
            ];
        }

        private function filterByBanks($data){
            $arrData = [];
            $total = count(is_countable($data) ? $data : (array) $data);
            for ($i=0; $i < $total ; $i++) {
                $totalData = count($arrData);
                if($totalData > 0){
                    $flag = false;
                    for ($j=0; $j < $totalData ; $j++) {
                        if($data[$i]['cuenta_banco'] == $arrData[$j]['cuenta_banco'] &&
                        $data[$i]['nombre'] == $arrData[$j]['nombre']){
                            $arrData[$j]['cuentas']+=$data[$i]['cuentas'];
                            $arrData[$j]['valor']+=$data[$i]['valor'];
                            $flag = true;
                            break;
                        }
                    }
                    if(!$flag){
                        array_push($arrData,$data[$i]);
                    }
                }else{
                    array_push($arrData,$data[$i]);
                }
            }
            return $arrData;
        }

        private function filterByBanksDet($data){
            $arrData = [];
            $bancos = array_unique(array_column($data,"cuenta_banco"));
            $retenciones = array_unique(array_column($data,"nombre"));

            foreach($bancos as $b){
                $arrDetalle = [];
                $detalle = array_values(is_array($data) ? array_filter($data,fn($e) => $e["cuenta_banco"] == $b) : []);
                $total = 0;

                foreach($retenciones as $ret){
                    $totalRet = 0;
                    $retDetalle = array_values(array_filter($detalle,fn($e) => $e["nombre"] == $ret));
                    foreach($retDetalle as $det){ 
                        $totalRet += $det["valor"];
                    }

                    $total+=$totalRet;
                    if($totalRet > 0){
                        $arrDetalle[] = [
                            "nombre"=>$retDetalle[0]["nombre_retencion"],
                            "codigo"=>$retDetalle[0]["codigo"],
                            "sigla"=>$retDetalle[0]["sigla"],
                            "valor"=>$totalRet
                        ];
                    }
                }
                

                $arrData[] = [
                    "nombre"=>$detalle[0]["tercero_banco"],
                    "cuenta"=>$detalle[0]["cuenta_banco"],
                    "total"=>$total,
                    "detalle"=>$arrDetalle,
                ];
            }
            
            return $arrData;
        }

        private function getHtml($data){
            $total = count(is_countable($data) ? $data : (array) $data);
            $retencion = !empty($data) ? $data[0]['nombre_descuentos'] : "";
            $acumulador = 0;
            $baseTotalRete = 0;
            $html ="";
            for ($i=0; $i < $total ; $i++) {
                $row = $data[$i];
                if($retencion != $row['nombre_descuentos']){
                    $html.= '
                    <tr class = "bg-blue-light fw-bold">
                        <td colspan = "6" > Total de retencion/ingreso '.$retencion.'</td>
                        <td class="text-right">'.formatNum(round($baseTotalRete,0),2).'</td>
                        <td class="text-right">'.formatNum(round($acumulador,0),2).'</td>
                    </tr>';
                    $acumulador = 0;
                    $baseTotalRete = 0;
                }
                $html.='
                    <tr>
                        <td>'.$row['nombre'].'</td>
                        <td class="w-15">'.$row['tercero'].'</td>
                        <td>'.$row['nombre_tercero'].'</td>
                        <td>'.$row['bancos'].'</td>
                        <td>'.$row['cuenta_bancos'].'</td>
                        <td>'.$row['concepto'].'</td>
                        <td class="text-right">'.formatNum($row['cuentas'],2).'</td>
                        <td class="text-right">'.formatNum($row['valor'],2).'</td>
                    </tr>';
                $retencion = $row['nombre_descuentos'];
                $acumulador += round($row['valor'],0);
                $baseTotalRete += round($row['cuentas'],0);
                if($i == $total - 1){
                    $html.= '<tr class = "bg-blue-light fw-bold">
                            <td colspan = "6" >
                                Total de retencion/ingreso '.$retencion.'
                            </td>
                            <td class="text-right"> '.formatNum(round($baseTotalRete,0),2).' </td>
                            <td class="text-right"> '.formatNum(round($acumulador,0),2).'</td>
                        </tr>';
                    $acumulador = 0;
                    $baseTotalRete = 0;
                }
            }
            return $html;
        }

        private function getHtmlBancos($data){
            $html ="";

            foreach($data as $d){
                $estilo = $d['nombre'] !="" ? "bg-blue-light"  : "bg-danger text-white";
                $cuenta = $d["cuenta"] != "" ? $d["cuenta"] : "Sin egreso";

                $html.= '
                <tr class = "'.$estilo.' fw-bold">
                    <td>'.$cuenta.'</td>
                    <td>'.$d["nombre"].'</td>
                    <td class="text-right">'.formatNum($d["total"]).'</td>
                </tr>';

                foreach($d["detalle"] as $det){
                    $html.= '
                    <tr>
                        <td>'.$det["sigla"]."-".$det["codigo"].'</td>
                        <td>'.$det["nombre"].'</td>
                        <td class="text-right">'.formatNum($det["valor"],0).'</td>
                    </tr>';
                }
            }
            return $html;
        }

        private function getHtmlDetail($data){
            $total = count(is_countable($data) ? $data : (array) $data);
            $retencion = !empty($data) ? $data[0]['nombre_descuentos'] : "";
            $acumulador = 0;
            $baseTotalRete = 0;
            $html ="";
            for ($i=0; $i < $total ; $i++) {
                $row = $data[$i];
                if($retencion != $row['nombre_descuentos']){
                    $html.= '
                    <tr class = "bg-blue-light fw-bold">
                        <td colspan = "3" > Total de retencion/ingreso '.$retencion.'</td>
                        <td class="text-right">'.formatNum(round($baseTotalRete,0),0).'</td>
                        <td class="text-right">'.formatNum(round($acumulador,0),0).'</td>
                    </tr>';
                    $acumulador = 0;
                    $baseTotalRete = 0;
                }

                $estilo = $row['cuenta_banco'] !="" ? ""  : "bg-danger text-white";
                $cuenta = $row["cuenta_banco"] != "" ? $row["cuenta_banco"] : "Sin egreso";

                $html.='
                    <tr class="'.$estilo.'">
                        <td>'.$row['nombre'].'</td>
                        <td>'.$cuenta.'</td>
                        <td>'.$row['tercero_banco'].'</td>
                        <td class="text-right">'.formatNum($row['cuentas']).'</td>
                        <td class="text-right">'.formatNum($row['valor']).'</td>
                    </tr>';
                $retencion = $row['nombre_descuentos'];
                $acumulador += round($row['valor'],0);
                $baseTotalRete += round($row['cuentas'],0);
                if($i == $total - 1){
                    $html.= '<tr class = "bg-blue-light fw-bold" >
                            <td colspan = "3" >
                                Total de retencion/ingreso '.$retencion.'
                            </td>
                            <td class="text-right">
                                '.formatNum(round($baseTotalRete,0),0).'
                            </td>
                            <td class="text-right">
                                '.formatNum(round($acumulador,0),0).'
                            </td>
                        </tr>';
                    $acumulador = 0;
                    $baseTotalRete = 0;
                }
            }
            return $html;
        }
    }
?>
