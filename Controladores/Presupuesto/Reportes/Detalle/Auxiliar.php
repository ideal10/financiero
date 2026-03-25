<?php
    class Auxiliar extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function buscar($params){
            if(true){
                $data['botones'] = [
                    "excel" => ["mostrar"=>true,"evento"=>"@click"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                ];
                $data['titulo_pagina'] = "Auxiliar de gastos";
                $data['nombre_tipo_pagina'] = "";
                $data['tipo_pagina'] = 3;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Reportes/Detalle/auxiliar-gastos.js";
                $this->view->getView($this,"Presupuesto/Reportes/Detalle/auxiliar-gastos-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel($params){
           if(true){
                list($modificacion,$acto) = explode(",",$params);
                $request = $this->model->selectActoDetalle($modificacion,$acto);
                if(!empty($request)){
                    if($modificacion == 1){
                        $data['titulo_pagina'] = "CERTIFICADO DE ADICIÓN PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_adicion_presupuestal_".rand()*1000;
                    }else if($modificacion == 2){
                        $data['titulo_pagina'] = "CERTIFICADO DE REDUCCIÓN PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_reducción_presupuestal_".rand()*1000;
                    }else{
                        $data['titulo_pagina'] = "CERTIFICADO DE TRASLADO PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_traslado_presupuestal_".rand()*1000;
                    }

                    $data['modulo'] = "PRESUPUESTO";
                    $data['data'] = $request;
                    $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-excel",$data,true);
                }else{
                    header("location: ".URL);
                    die();
                }
            }else{
                header("location: ".URL);
                die();
            } 
        }

        public function getDatosIniciales(){
            if(true){
                $arrResponse = [
                    "dependencias"=>getSeccionesPresupuestales("",getVigenciaActual()),
                    "vigencias"=>getVigenciasGasto(),
                    "areas"=>getAreasPlaneacion(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function generar(){
            if(true){
                if($_POST){
                    $filtros = json_decode($_POST['data'],true);
                    $strTipo = strtolower(replaceChar(strClean($filtros['tipo'])));

                    if($strTipo=="rubro_ingreso"){
                        $request = HelperPaginacion::rubrosIngresos($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                    }else if($strTipo=="rubro_gasto" || $strTipo=="proyecto_bpin"){
                        $arrInicial = $this->model->selectInicial($filtros);
                        $arrAdicion = $this->model->selectAdicion($filtros);
                        $arrReduccion = $this->model->selectReduccion($filtros);
                        $arrCredito = $this->model->selectTraslados($filtros,"C");
                        $arrContraCredito = $this->model->selectTraslados($filtros,"R");
                        $arrCdp = $this->model->selectCdp($filtros);
                        $arrRp = $this->model->selectRp($filtros);
                        $arrCxp = $this->model->selectCxp($filtros);
                        $arrNomina = $this->model->selectNomina($filtros);
                        $arrEgresos = $this->model->selectEgresos($filtros);
                        $arrEgresosNomina = $this->model->selectEgresosNomina($filtros);

                        $definitivo = $arrInicial['total'] + $arrAdicion['total'] - $arrReduccion['total'] + $arrCredito['total'] - $arrContraCredito['total'];
                        $totalObligaciones = $arrCxp['total'] + $arrNomina['total'];
                        $totalEgresos = $arrEgresos['total'] + $arrEgresosNomina['total'];
                        $totalSaldo = $definitivo - $arrCdp['total'];

                        $arrData = [];

                        //Inicial
                        array_push($arrData,$arrInicial['data']);
                        //Adicion
                        array_push($arrData,$arrAdicion['data']);
                        //Reducción
                        array_push($arrData,$arrReduccion['data']);
                        //Crédito
                        array_push($arrData,$arrCredito['data']);
                        //Contra crédito
                        array_push($arrData,$arrContraCredito['data']);
                        //Definitivo
                        array_push($arrData,[array("tipo"=>"T","comprobante"=>"Definitivo","valor"=>$definitivo)]);
                        //Cdp
                        array_push($arrData,$arrCdp['data']);
                        //Rp
                        array_push($arrData,$arrRp['data']);
                        //CXP
                        array_push($arrData,$arrCxp['data']);
                        //Nomina
                        array_push($arrData,$arrNomina['data']);
                        //Total obligaciones
                        array_push($arrData,[array("tipo"=>"T","comprobante"=>"Total obligaciones","valor"=>$totalObligaciones)]);
                        //Egresos
                        array_push($arrData,$arrEgresos['data']);
                        array_push($arrData,$arrEgresosNomina['data']);
                        //Total egresos
                        array_push($arrData,[array("tipo"=>"T","comprobante"=>"Total egresos","valor"=>$totalEgresos)]);
                        //Total saldo
                        array_push($arrData,[array("tipo"=>"T","comprobante"=>"Total saldo","valor"=>$totalSaldo)]);
                        $arrData = $this->fixArrayInfo($arrData);
                        $arrData = $this->getHtml($arrData);
                    }

                    echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        

        private function fixArrayInfo(array $arrInfo){
            $arrData = [];
            foreach ($arrInfo as $cab) {
                foreach ($cab as $det) {
                    array_push($arrData,$det);
                }
            }
            return $arrData;
        }

        private function getHtml($data){
            $html ="";
            foreach ($data as $row) {
                $strFechaFormat ="";
                if(isset($row['fecha'])){
                    $strFecha = date_create($row['fecha']);
                    $strFechaFormat = date_format($strFecha,"d/m/Y");
                }
                if($row['tipo'] == "T"){
                    $html.='
                    <tr class="bg-blue-light fw-bold">
                        <td>'.$row['comprobante'].'</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="text-right">$'.number_format($row['valor']).'</td>
                    </tr>
                    ';
                }else{
                    $event = "";
                    if(isset($row['url'])){
                        $link = "window.open('".$row['url']."','_blank')";
                        $event = 'ondblclick="'.$link.'"';
                    }
                    $html.='
                    <tr '.$event.'>
                        <td>'.$row['comprobante'].'</td>
                        <td>'.$row['consecutivo'].'</td>
                        <td>'.$row['tercero'].'</td>
                        <td>'.$row['objeto'].'</td>
                        <td>'.$strFechaFormat.'</td>
                        <td>'.$row['estado'].'</td>
                        <td class="text-right">$'.number_format($row['valor']).'</td>
                    </tr>
                    ';
                }
            }
            return $html;
        }

        public function getBuscar(){
            if(true){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strSector = strClean($_POST['buscar_sector']);
                $strPrograma = strClean($_POST['buscar_programa']);
                $strProducto = strClean($_POST['buscar_producto']);
                $strRubro = strClean($_POST['rubro']);
                if($strTipo=="rubro_ingreso"){
                    if($strRubro != ""){
                        $arrRubro = explode("-",$strRubro);
                        $filtros['cuenta'] = $arrRubro[0];
                        $filtros['fuente'] = $arrRubro[1];
                        $filtros['dependencia'] = $arrRubro[2];
                        $filtros['vigencia'] = $arrRubro[3];
                        $filtros['medio_pago'] = $arrRubro[4];
                        $strBuscar ="";
                    }
                    $request = HelperPaginacion::rubrosIngresos($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                }else if($strTipo=="rubro_gasto"){
                    if($strRubro != ""){
                        $arrRubro = explode("-",$strRubro);
                        $filtros['cuenta'] = $arrRubro[0];
                        $filtros['fuente'] = $arrRubro[1];
                        $filtros['dependencia'] = $arrRubro[2];
                        $filtros['vigencia'] = $arrRubro[3];
                        $filtros['medio_pago'] = $arrRubro[4];
                        $strBuscar ="";
                    }
                    $request = HelperPaginacion::rubrosGastos($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                }else if($strTipo=="proyecto_bpin"){
                    if($strRubro != ""){
                        $arrRubro = explode("-",$strRubro);
                        $filtros['indicador'] = $arrRubro[0];
                        $filtros['bpin'] = $arrRubro[1];
                        $filtros['meta'] = $arrRubro[2];
                        $filtros['fuente'] = $arrRubro[3];
                        $filtros['dependencia'] = $arrRubro[4];
                        $filtros['vigencia'] = $arrRubro[5];
                        $filtros['medio_pago'] = $arrRubro[6];
                        $strBuscar ="";
                    }
                    $request = HelperPaginacion::rubrosInversion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
