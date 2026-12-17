<?php
namespace App\Http\Controllers\Presupuesto\Reportes\Detalle;

use App\Http\Controllers\Controller;
use AuxiliarGastosModel;
use AuxiliarIngresosModel;
use HelperPaginacion;

    require "Modelos/Presupuesto/Reportes/Detalle/AuxiliarGastosModel.php";
    require "Modelos/Presupuesto/Reportes/Detalle/AuxiliarIngresosModel.php";
    class AuxiliarController extends Controller{
        private $gastos;
        private $ingresos;

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/reportes/auxiliar/gastos');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }

            $this->gastos = new AuxiliarGastosModel();
            $this->ingresos = new AuxiliarIngresosModel();
        }

        public function gastos(){
            if(checkPermiso("r","presupuesto/reportes/auxiliar/gastos")){
                $data['botones'] = [
                    "excel" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"exportData()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/auxiliar/gastos"],
                ];
                $data['titulo_pagina'] = "Auxiliar de gastos";
                $data['nombre_tipo_pagina'] = "";
                $data['tipo_pagina'] = "G";
                $data['fecha_inicial'] = $_GET['fecha_inicial'];
                $data['fecha_final'] = $_GET['fecha_final'];
                $data['rubro'] = $_GET['rubro'];
                $data['rubro_tipo'] = $_GET['tipo'];
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Reportes/Detalle/auxiliar.js";
                $this->view->getView($this,"Presupuesto/Reportes/Detalle/auxiliar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ingresos(){
            if(checkPermiso("r","presupuesto/reportes/auxiliar/ingresos")){
                $data['botones'] = [
                    "excel" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"exportData()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/auxiliar/ingresos"],
                ];
                $data['titulo_pagina'] = "Auxiliar de ingresos";
                $data['nombre_tipo_pagina'] = "";
                $data['tipo_pagina'] = "I";
                $data['vue'] =true;
                $data['fecha_inicial'] = $_GET['fecha_inicial'];
                $data['fecha_final'] = $_GET['fecha_final'];
                $data['rubro'] = $_GET['rubro'];
                $data['rubro_tipo'] = $_GET['tipo'];
                $data['js'] = "Presupuesto/Reportes/Detalle/auxiliar.js";
                $this->view->getView($this,"Presupuesto/Reportes/Detalle/auxiliar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        

        public function excel(){
           if(checkPermiso("r","presupuesto/reportes/auxiliar/ingresos") || checkPermiso("r","presupuesto/reportes/auxiliar/gastos")){
               if(!empty($_POST)){
                    $filtros = json_decode($_POST['data'],JSON_UNESCAPED_UNICODE);
                    $strTipo = strtoupper(replaceChar(strClean($filtros['tipo_cuenta'])));
                    if($strTipo=="I"){
                        $request = $this->getIngresos($filtros);
                        $data['titulo_pagina'] = "REPORTE AUXILIAR DE INGRESOS";
                        $data['nombre_archivo'] ="reporte_auxiliar_ingresos_".random_int(0, mt_getrandmax())*1000;
                    }else{
                        $request = $this->getGastos($filtros);
                        $data['titulo_pagina'] = "REPORTE AUXILIAR DE GASTOS";
                        $data['nombre_archivo'] ="reporte_auxiliar_gastos_".random_int(0, mt_getrandmax())*1000;
                    }

                    $data['modulo'] = "PRESUPUESTO";
                    $data['data'] = $request;
                    $data['filtros'] = $filtros;
                    $this->view->getView($this,"Presupuesto/Reportes/Detalle/auxiliar-excel",$data,true);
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
            if(checkPermiso("r","presupuesto/reportes/auxiliar/ingresos") || checkPermiso("r","presupuesto/reportes/auxiliar/gastos")){
                $arrResponse = [
                    "dependencias"=>getSeccionesPresupuestales(),
                    "vigencias"=>getVigenciasGasto(),
                    "areas"=>getAreasPlaneacion(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function generar(){
            if(checkPermiso("r","presupuesto/reportes/auxiliar/ingresos") || checkPermiso("r","presupuesto/reportes/auxiliar/gastos")){
                if($_POST){
                    $filtros = json_decode($_POST['data'],true);
                    $strTipo = strtoupper(replaceChar(strClean($filtros['tipo_cuenta'])));
                    $html="";

                    if($strTipo=="I"){
                        $html = $this->getHeadTable(["Tipo comprobante","Consecutivo","Tercero","Objeto","Fecha","Estado","Valor"]);
                        $arrData = $this->getIngresos($filtros);
                    }else{
                        $html = $this->getHeadTable(["Tipo comprobante","Consecutivo","Tercero","Objeto","Fecha","Estado","Valor"]);
                        $arrData = $this->getGastos($filtros);
                    }
                    
                    $html .= $this->getBodyTable($arrData);
                    echo json_encode($html,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/reportes/auxiliar/ingresos") || checkPermiso("r","presupuesto/reportes/auxiliar/gastos")){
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
                        $arrRubro[0] = str_replace("_","-",$arrRubro[0]); 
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
                        $arrRubro[0] = str_replace("_","-",$arrRubro[0]); 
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
                        if(count($arrRubro) == 7){
                            $filtros['indicador'] = $arrRubro[0];
                            $filtros['bpin'] = $arrRubro[1];
                            $filtros['meta'] = $arrRubro[2];
                            $filtros['fuente'] = $arrRubro[3];
                            $filtros['dependencia'] = $arrRubro[4];
                            $filtros['vigencia'] = $arrRubro[5];
                            $filtros['medio_pago'] = $arrRubro[6];
                        }else{
                            $filtros['indicador'] = $arrRubro[0];
                            $filtros['bpin'] = $arrRubro[1];
                            $filtros['fuente'] = $arrRubro[2];
                            $filtros['dependencia'] = $arrRubro[3];
                            $filtros['vigencia'] = $arrRubro[4];
                            $filtros['medio_pago'] = $arrRubro[5];
                        }
                        $strBuscar ="";
                    }
                    $request = HelperPaginacion::rubrosInversion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function getIngresos($filtros){
            $arrData = [];
            
            $arrInicial = $this->ingresos->selectInicial($filtros);
            $arrAdicion = $this->ingresos->selectAdicion($filtros);
            $arrReduccion = $this->ingresos->selectReduccion($filtros);
            $arrReservas = $this->ingresos->selectReservas($filtros);
            $arrRecibos = $this->ingresos->selectRecibos($filtros);
            $arrSuperavit = $this->ingresos->selectSuperavit($filtros);
            $arrSinRecibo = $this->ingresos->selectSinRecibo($filtros);
            $arrBienesYServicios = $this->ingresos->selectBienesYServicios($filtros);
            $arrNotasBancarias = $this->ingresos->selectNotasBancarias($filtros);
            $arrTransferencias = $this->ingresos->selectTransferencias($filtros);
            $arrCumariboSp = $this->ingresos->selectCumariboSp($filtros);
            $arrEgresos = $this->ingresos->selectRetencionEgresos($filtros);
            $arrOtrosEgresos = $this->ingresos->selectRetencionOtrosEgresos($filtros);
            $arrPagoTerceros = $this->ingresos->selectRetencionPagoTerceros($filtros);
            $arrPagoTercerosRet = $this->ingresos->selectRetencionPagoTercerosRet($filtros);
            $arrOrdenPago = $this->ingresos->selectRetencionOrdenPago($filtros);
            $arrRecaudoFactura = $this->ingresos->selectRecaudoFactura($filtros);
            $arrCumariboSpAntiguo = $this->ingresos->selectCumariboSpAntiguo($filtros);
            $arrRecaudoFacturaAcuerdo = $this->ingresos->selectRecaudoFacturaAcuerdo($filtros);
            $arrIndustria = $this->ingresos->selectRecaudoIndustria($filtros);

            $total = $arrReservas['total']+$arrRecibos['total']+$arrSuperavit['total']+$arrSinRecibo['total']+$arrNotasBancarias['total']+$arrTransferencias['total']+$arrBienesYServicios['total']
            +$arrCumariboSp['total']+$arrEgresos['total']+$arrOtrosEgresos['total']+$arrOrdenPago['total']+$arrRecaudoFactura['total']+$arrCumariboSpAntiguo['total']
            +$arrRecaudoFacturaAcuerdo['total']+$arrIndustria['total']+$arrPagoTerceros["total"]+$arrPagoTercerosRet["total"];

            $definitivo = $arrInicial['total'] + $arrAdicion['total'] - $arrReduccion['total'];
            $saldo = $definitivo-$total;
            //Inicial
            array_push($arrData,$arrInicial['data']);
            //Adicion
            array_push($arrData,$arrAdicion['data']);
            //Reducción
            array_push($arrData,$arrReduccion['data']);
            //Definitivo
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Definitivo","valor"=>$definitivo]]);
            //Reservas
            array_push($arrData,$arrReservas['data']);
            //Recibos
            array_push($arrData,$arrRecibos['data']);
            //Superavit
            array_push($arrData,$arrSuperavit['data']);
            //Sin recibos
            array_push($arrData,$arrSinRecibo['data']);
            //Bienes y servicios
            array_push($arrData,$arrBienesYServicios['data']);
            //Notas bancarias
            array_push($arrData,$arrNotasBancarias['data']);
            //Transferencias
            array_push($arrData,$arrTransferencias['data']);
            //Cumaribo
            array_push($arrData,$arrCumariboSp['data']);
            //Egresos
            array_push($arrData,$arrEgresos['data']);
            //Otros egresos
            array_push($arrData,$arrOtrosEgresos['data']);
            //Pago terceros
            array_push($arrData,$arrPagoTerceros['data']);
            //Pago terceros ret
            array_push($arrData,$arrPagoTercerosRet['data']);
            //Orden pago
            array_push($arrData,$arrOrdenPago['data']);
            //Facturas
            array_push($arrData,$arrRecaudoFactura['data']);
            //Cumaribo antiguo
            array_push($arrData,$arrCumariboSpAntiguo['data']);
            //Facturas acuerdo de pago
            array_push($arrData,$arrRecaudoFacturaAcuerdo['data']);
            //Retenciones industria y comercio
            array_push($arrData,$arrIndustria['data']);
            //Total consulta
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Total consulta","valor"=>$total]]);
            //Total recaudos
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Total recaudos","valor"=>$total]]);
            //Saldo por recaudar
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Saldo por recaudar","valor"=>$saldo]]);

            $arrData = $this->fixArrayInfo($arrData);
            return $arrData;
        }

        private function getGastos($filtros){
            $arrInicial = $this->gastos->selectInicial($filtros);
            $arrAdicion = $this->gastos->selectAdicion($filtros);
            $arrReduccion = $this->gastos->selectReduccion($filtros);
            $arrCredito = $this->gastos->selectTraslados($filtros,"C");
            $arrContraCredito = $this->gastos->selectTraslados($filtros,"R");
            $arrCdp = $this->gastos->selectCdp($filtros);
            $arrRp = $this->gastos->selectRp($filtros);
            $arrCxp = $this->gastos->selectCxp($filtros);
            $arrNomina = $this->gastos->selectNomina($filtros);
            $arrEgresos = $this->gastos->selectEgresos($filtros);
            $arrEgresosNomina = $this->gastos->selectEgresosNomina($filtros);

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
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Definitivo","valor"=>$definitivo]]);
            //Cdp
            array_push($arrData,$arrCdp['data']);
            //Rp
            array_push($arrData,$arrRp['data']);
            //CXP
            array_push($arrData,$arrCxp['data']);
            //Nomina
            array_push($arrData,$arrNomina['data']);
            //Total obligaciones
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Total obligaciones","valor"=>$totalObligaciones]]);
            //Egresos
            array_push($arrData,$arrEgresos['data']);
            array_push($arrData,$arrEgresosNomina['data']);
            //Total egresos
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Total egresos","valor"=>$totalEgresos]]);
            //Total saldo
            array_push($arrData,[["tipo"=>"T","comprobante"=>"Total saldo","valor"=>$totalSaldo]]);
            $arrData = $this->fixArrayInfo($arrData);            
            return $arrData;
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

        private function getHeadTable(array $headers){
            $html = "<thead><tr>";

            foreach ($headers as $h) {
                $html.='<th>'.$h.'</th>';
            }

            $html .= "</tr></thead>";
            return $html;
        }

        private function getBodyTable($data){
            $html ="";
            foreach ($data as $row) {
                $strFechaFormat ="";
                if(!empty($row['fecha'])){
                    $strFecha = date_create($row['fecha']);
                    $strFechaFormat = $strFecha ? date_format($strFecha,"d/m/Y") : $row['fecha'];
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
                        <td class="text-right">$'.number_format((float)$row['valor']).'</td>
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
                        <td class="text-right">$'.number_format((float)$row['valor']).'</td>
                    </tr>
                    ';
                }
            }
            return $html;
        }

        
    }
?>
