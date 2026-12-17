<?php
namespace App\Http\Controllers\Presupuesto\Reportes\Otros;

use App\Http\Controllers\Controller;
 
    class ConsolidadoCdpController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/reportes/otros/consolidado-cdp');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function reporte(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-cdp")){
                $data['botones'] = [
                    "excel" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"exportData()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/otros/consolidado-cdp"],
                ];
                $data['titulo_pagina'] = "Reporte de disponibilidades";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Presupuesto/Reportes/Otros/consolidado_cdp.js";
                $this->view->getView($this,"Presupuesto/Reportes/Otros/consolidado-cdp",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-cdp")){
                $filtros = json_decode($_POST['filtros'],JSON_UNESCAPED_UNICODE);
                $request = $this->model->selectDatos([
                    "fecha_inicial"=>$filtros["fecha_inicial"],
                    "fecha_final"=>$filtros["fecha_final"],
                    "area"=>$filtros["area"],
                    "dependencia"=>$filtros["dependencia"],
                    "tipo"=>$filtros["tipo"],
                    "vigencia"=>$filtros["vigencia"]
                ]);
    
                $data['titulo_pagina'] = "REPORTE DE DISPONIBILIDADES";
                $data['nombre_archivo'] ="reporte_disponibilidades_".random_int(0, mt_getrandmax())*1000;
    
                $data['modulo'] = "PRESUPUESTO";
                $data['filtros'] = $filtros;
                $data['data'] = $request;
                $this->view->getView($this,"Presupuesto/Reportes/Otros/consolidado-cdp-excel",$data,true);
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-cdp")){
                $arrData = [
                    "dependencias"=>getSeccionesPresupuestales(),
                    "tipos"=>getTiposGastosCcpet(),
                    "areas"=>getAreasPlaneacion()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function generar(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-cdp")){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strArea = strClean($_POST['area']);
                $strDependencia = strClean($_POST['dependencia']);
                $strTipo = strClean($_POST['tipo']);
                $strVigencia = strClean($_POST['vigencia']);

                $request = $this->model->selectDatos([
                    "fecha_inicial"=>$strFechaInicial,
                    "fecha_final"=>$strFechaFinal,
                    "area"=>$strArea,
                    "dependencia"=>$strDependencia,
                    "tipo"=>$strTipo,
                    "vigencia"=>$strVigencia
                ]);

                $requestGraficas = $this->model->selectDatosGraficas([
                    "fecha_inicial"=>$strFechaInicial,
                    "fecha_final"=>$strFechaFinal,
                    "dependencia"=>$strDependencia,
                    "tipo"=>$strTipo,
                    "vigencia"=>$strVigencia
                ]);

                $arrDatos = $request;
                $total = count(is_countable($arrDatos) ? $arrDatos : (array) $arrDatos);
                $totalSaldo = 0;
                $totalRp = 0;
                $totalCdp = 0;
                $totalObligacion = 0;
                $totalPago = 0;

                $arrReporte = [];
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDatos[$i];

                    $det['descripcion'] = $det['nombre_cuenta'];
                    $det['format_saldo'] = formatNum($det['valor_saldo']);
                    $det['format_cdp'] = formatNum($det['valor_cdp']);
                    $det['format_rp'] = formatNum($det['valor_rp']);
                    $det['format_obligacion'] = formatNum($det['valor_obligacion']);
                    $det['format_egreso'] = formatNum($det['valor_egreso']);

                    
                    array_push($arrReporte,$det);
                    $totalSaldo += $det['valor_saldo'];
                    $totalRp += $det['valor_rp'];
                    $totalCdp += $det['valor_cdp'];
                    $totalObligacion += $det['valor_obligacion'];
                    $totalPago += $det['valor_egreso'];
                    

                }

                $arrMeses = [];

                for ($mes = 1; $mes <= 12; $mes++) {
                    $arrMeses[$mes] = [
                        "mes" => $mes,
                        "cantidad" => [],
                        "monto" => 0
                    ];
                }

                $totalCDPGrafica = [];
                $montoTotalCDPGrafica = 0;

                foreach ($requestGraficas as $det) {

                    $fecha = $det['fecha'];

                    if (!empty($fecha)) {

                        $mes = (int) date('m', strtotime($fecha));

                        if ($mes >= 1 && $mes <= 12) {

                            $arrMeses[$mes]["cantidad"][$det['cdp']] = true;

                            $arrMeses[$mes]["monto"] += (float) $det['valor'];
                        }
                    }

                    $totalCDPGrafica[$det['cdp']] = true;

                    $montoTotalCDPGrafica += (float) $det['valor'];
                }
                $arrNombresMeses = getMeses();
                $arrTendenciaCDP = [];

                foreach ($arrMeses as $mes) {
                    $numeroMes = str_pad($mes["mes"], 2, "0", STR_PAD_LEFT);
                    $arrTendenciaCDP[] = [
                        "mes" => $arrNombresMeses[$numeroMes],
                        "cantidad" => count($mes["cantidad"]),
                        "monto" => $mes["monto"]
                    ];
                }


                $arrData = [
                    "datos"=>$arrReporte,
                    "totales"=>[
                        "total_cdp"=>$totalCdp,
                        "total_rp"=>$totalRp,
                        "total_saldo"=>$totalSaldo,
                        "total_obligacion"=>$totalObligacion,
                        "total_egreso"=>$totalPago,
                        "format_saldo"=>formatNum($totalSaldo),
                        "format_cdp"=>formatNum($totalCdp),
                        "format_rp"=>formatNum($totalRp),
                        "format_obligacion"=>formatNum($totalObligacion),
                        "format_egreso"=>formatNum($totalPago),
                    ],
                    "tendencia_cdp"=>$arrTendenciaCDP,
                    "total_cdp_grafica" => count($totalCDPGrafica),
                    "monto_cdp_grafica" =>round($montoTotalCDPGrafica,2)
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>