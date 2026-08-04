<?php
    class DeclaracionRetenciones extends Controllers{
        private $data;

        public function __construct(){
            $this->data = json_decode(file_get_contents("php://input"),true);
            
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function menu(){
            if(true){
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

        public function documento(){
            if(true){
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
            if(true){
                $tipo = $_POST["tipo"];
                $documento = $_POST["documento"];

                $data['titulo_pagina'] = $documento == "documento" 
                ? "DECLARACIÓN DE RETENCIONES POR DOCUMENTO" : "DECLARACIÓN DE RETENCIONES POR BANCO";
                $data['nombre_archivo'] ="declaracion_retenciones_{$data['titulo_pagina']}"."_".rand()*1000;
                $data['modulo'] = "TESORERIA";
                $data['data'] = json_decode($_POST["data"],true);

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
            if(!empty($_SESSION)){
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
            if(!empty($_SESSION)){
                $arrInfo = $this->getInfo();
                $arrResponse = array("data"=>$arrInfo,"html"=>$this->getHtml($arrInfo['data']));
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function getInfo(){
            $arrInfo = [];
            $arrData = json_decode($_POST['data'],true);
            $strFechaInicial = $_POST['fecha_inicial'];
            $strFechaFinal = $_POST['fecha_final'];
            $strDestino = $_POST['destino'];

            $parametros = getTesoParametros()["conta_pago"];
            $retencionNomina = HelperNomina::getParametrosNomina()['retencion'];

            $totalData= count($arrData);
            for ($i=0; $i < $totalData ; $i++) {
                $data = $arrData[$i];
                if($data['sigla']=="R"){
                    if($data['id']== $retencionNomina){
                        $arrRete34 = $this->model->selectRete34($strFechaInicial,$strFechaFinal,$data);
                        array_push($arrInfo,$arrRete34);
                    }

                    $arrOrden = $this->model->selectOrdenPago($strFechaInicial,$strFechaFinal,$data,$strDestino,$parametros);
                    $arrPagoTerceros = $this->model->selectPagoTerceros($strFechaInicial,$strFechaFinal,$data,$strDestino);
                    if(!empty($arrOrden)){
                        array_push($arrInfo,$arrOrden);
                    }
                    if(!empty($arrPagoTerceros)){
                        array_push($arrInfo,$arrPagoTerceros);
                    }

                }else if($data['sigla']=="I"){
                    $arrRecaudo = $this->model->selectRecaudos($strFechaInicial,$strFechaFinal,$data);
                    $arrRecaudoPropio = $this->model->selectRecaudosPropios($strFechaInicial,$strFechaFinal,$data);
                    $arrRecaudoTransferencia = $this->model->selectRecaudosTransferencias($strFechaInicial,$strFechaFinal,$data);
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
                    $arrNomina = $this->model->selectDescuentosNomina($strFechaInicial,$strFechaFinal,$data,$strDestino,$parametros);
                    $arrNominaSsf = $this->model->selectDescuentosNominaSsf($strFechaInicial,$strFechaFinal,$data,$strDestino);
                    
                    if(!empty($arrNomina)){
                        array_push($arrInfo,$arrNomina);
                    }

                    if(!empty($arrNominaSsf)){
                        array_push($arrInfo,$arrNominaSsf);
                    }
                }
            }

            return $this->fixArrayInfo($arrInfo);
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
            return array(
                "total_cuentas"=>$cuentas,
                "total_valor"=>$total,
                "total_valor_letras"=>convertir($total)." PESOS M/CTE",
                "data"=>$arrData
            );
        }

        private function getHtml($data){
            $total = count($data);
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
                        <td class="text-nowrap">'.$row['nombre'].'</td>
                        <td class="w-15">'.$row['tercero'].'</td>
                        <td class="text-nowrap">'.$row['nombre_tercero'].'</td>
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
    }
?>
