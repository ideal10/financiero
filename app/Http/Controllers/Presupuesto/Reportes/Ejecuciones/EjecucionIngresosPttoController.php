<?php
namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

use App\Http\Controllers\Controller;
use DateTime;
use HelperVarios;

    class EjecucionIngresosPttoController extends Controller{
        private $cuentas;

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/reportes/ejecuciones/ingresos');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

            $this->cuentas = new EjecucionCuentasReporte("ingresos");
        }

        public function reporte(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/ingresos")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/ingresos"],
                    "excel" => ["mostrar"=>true,"funcion"=>"isModalExcel = true"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de ingresos";
                $data['modulo'] = "ccpet";
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_ingresos_ptto.js";
                $this->view->getView($this,"ejecucion-ingresos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/ingresos")){
                $entidad = configBasica();
                $intTipo = intval($_POST['tipo']);
                $data['titulo_pagina'] = "REPORTE EJECUCIÓN PRESUPUESTAL DE INGRESOS";
                $data['modulo'] = "PRESUPUESTO - $entidad[razonsocial]";
                $data['objeto'] = $this;
                if($intTipo == 1){
                    $data['nombre_archivo'] ="reporte_ejecucion_ingresos_general_$entidad[razonsocial]_$entidad[nit]_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"ejecucion-ingresos-ptto-excel-general",$data);
                }else{
                    $data['nombre_archivo'] ="reporte_ejecucion_ingresos_detallado_$entidad[razonsocial]_$entidad[nit]_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"ejecucion-ingresos-ptto-excel-detallado",$data);
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatos(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/ingresos")){
                $arrData = $this->cuentas->getDatosIniciales("ingresos");
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getCuentasCcpet(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/ingresos")){
                if($_POST){
                    $tipo = strClean($_POST['tipo']);
                    $request = getArbolCuentasGastos($tipo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function generar(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/ingresos")){
                if($_POST){
                    $arrSecciones = json_decode($_POST['secciones'],true);
                    $arrFuentes = json_decode($_POST['fuentes'],true);
                    $arrDependencias = json_decode($_POST['dependencias'],true);
                    $arrClasificadores = json_decode($_POST['clasificadores'],true);
                    $arrTipos = json_decode($_POST['tipos'],true);
                    $arrVigencias = json_decode($_POST['vigencias'],true);
                    $arrAreas = json_decode($_POST['areas'],true);   
                    $strSituacion = strClean($_POST['situacion']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCuentaInicial = strClean($_POST['cuenta_inicial']);
                    $strCuentaFinal = strClean($_POST['cuenta_final']);
                    $request = $this->getReporte(
                        $strFechaInicial,
                        $strFechaFinal,
                        $strSituacion,
                        $arrSecciones,
                        $arrDependencias,
                        $arrFuentes,
                        $arrVigencias,
                        $arrTipos,
                        $arrAreas,
                        $arrClasificadores,
                        $strCuentaInicial,
                        $strCuentaFinal,
                    );
                    $html = $this->cuentas->getHtml($request);
                    $arrResponse = ["datos"=>$request,"html"=>$html];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        private function generarGraficas($con, $arrFiltros){
            return $this->cuentas->getDatosVistaIngresos($con, $arrFiltros);
        }

        private function generarGraficasPredictivas( $arrRegistrosGraficas, $strFechaInicial, $strFechaFinal){

            $fechaInicial = new DateTime($strFechaInicial);
            $fechaFinal= new DateTime($strFechaFinal);
            
            $mesInicial = new DateTime($fechaInicial->format("Y-m-01"));
            $mesFinal = new DateTime($fechaFinal->format("Y-m-01"));

        
            $datosMensuales = [];
            $fecha = clone $mesInicial;

            while ($fecha <= $mesFinal) {

                $clave = $fecha->format("Y-m");

                $datosMensuales[$clave] = [
                    "nombre" => $fecha->format("F"),
                    "valor" => 0
                ];

                $fecha->modify("+1 month");
            }

        
            foreach ($arrRegistrosGraficas as $registro) {

                if ($registro["tipo_movimiento"] != "RECAUDO") {
                    continue;
                }

                if (strpos(trim($registro['fuente']), '1.2.4') !== 0){
                    continue;
                }
                

                if (empty($registro["fecha_movimiento"])) {
                    continue;
                }

                $fechaMovimiento = $registro["fecha_movimiento"];

            
                if ($fechaMovimiento < $strFechaInicial || $fechaMovimiento > $strFechaFinal) {
                    continue;
                }

                $mes = substr($fechaMovimiento, 0, 7);

                if (isset($datosMensuales[$mes])) {
                    $datosMensuales[$mes]["valor"] += (float)$registro["valor"];
                }
            }

            $hoy = new DateTime();

            $mesActual = $hoy->format("Y-m");
            $ultimoDiaMes = $hoy->format("Y-m-t");


            $mesParcial = (
                $mesFinal->format("Y-m") == $mesActual &&
                $hoy->format("Y-m-d") < $ultimoDiaMes
            );


            $recaudoMesActual = 0;

            if ($mesParcial && isset($datosMensuales[$mesActual])) {
                $recaudoMesActual = $datosMensuales[$mesActual]["valor"];
            }

            
            $muestras = [];
            $objetivos = [];
            

            foreach ($datosMensuales as $mes => $dato) {
                if ($mesParcial && $mes == $mesActual) {
                    continue;
                }

                $numeroMes = (int)substr($mes, 5, 2);


                $esTrimestral = in_array($numeroMes, [3, 6, 9, 12]) ? 1 : 0;


                $muestras[] = [$numeroMes, $esTrimestral];

                $objetivos[] = $dato["valor"];
            }

            $datosHistoricos = [];
            foreach ($datosMensuales as $mes => $dato) {
                if ($mesParcial && $mes == $mesActual) {
                    continue;
                }

                $datosHistoricos[] = $dato;
            }

            
            if (count($muestras) < 4) {
                return [
                    "disponible" => false,
                    "mensaje" => "Se necesitan al menos cuatro meses históricos para generar la predicción.",
                    "datosMensuales" => $datosHistoricos,
                    "datosProyectados" => [],
                    "totalHistorico" => array_sum($objetivos),
                    "totalProyectado" => 0
                ];
            }

            
            $modelo = new \Phpml\Regression\LeastSquares();

            $modelo->train($muestras, $objetivos);

            
            $datosFuturos = [];
            $muestrasFuturas = [];

            $fecha = clone $mesFinal;
            if (!$mesParcial) {
                $fecha->modify("+1 month");
            }

            $indiceFuturo = count($muestras) + 1;

            while ((int)$fecha->format("Y") == (int)$mesFinal->format("Y")
                && (int)$fecha->format("n") <= 12) {

                $datosFuturos[] = [
                    "nombre" => $fecha->format("F"),
                    "valor" => 0
                ];

                $numeroMes = (int)$fecha->format("n");

                $esTrimestral = in_array($numeroMes, [3, 6, 9, 12]) ? 1 : 0;

                $muestrasFuturas[] = [$numeroMes, $esTrimestral];

                $indiceFuturo++;
                $fecha->modify("+1 month");
            }

            
            if (!empty($muestrasFuturas)) {

                $predicciones = $modelo->predict($muestrasFuturas);

                foreach ($predicciones as $i => $prediccion) {
                    $valorProyectado = round(max(0, $prediccion), 2);

                    $datosFuturos[$i]["valor"] = $valorProyectado;

                    if (
                        $mesParcial &&
                        $datosFuturos[$i]["nombre"] == $hoy->format("F")
                    ) {
                        $datosFuturos[$i]["valorRealAcumulado"] = $recaudoMesActual;

                        $datosFuturos[$i]["valorPendiente"] = max(
                            0,
                            $valorProyectado - $recaudoMesActual
                        );

                    } else {

                        $datosFuturos[$i]["valorRealAcumulado"] = 0;
                        $datosFuturos[$i]["valorPendiente"] = $valorProyectado;
                    }
                }
            }

            $totalHistorico=array_sum($objetivos)+ $recaudoMesActual;
            $totalProyectado = array_sum(array_column($datosFuturos, "valorPendiente"));
            $totalRecaudo= $totalHistorico + $totalProyectado;
            
            return [
                    "disponible" => true,
                    "mensaje" => "Se necesitan al menos dos meses históricos para generar la predicción.",
                    "datosMensuales" => $datosHistoricos,
                    "datosProyectados" => $datosFuturos,
                    "totalHistorico" => $totalHistorico,
                    "totalProyectado" => $totalProyectado,
                    "totalRecaudo" => $totalRecaudo
            ];

            
        }

        private function getReporte($strFechaInicial,$strFechaFinal,$strSituacion,$arrSecciones,$arrDependencias,$arrFuentes,$arrVigencias,$arrTipos,$arrAreas,$arrClasificadores,$strCuentaInicial,$strCuentaFinal){
            $this->cuentas->setArbolIngresos();

            $arrClasificadores = $this->cuentas->getClasificadores("det",$arrClasificadores,"ingresos");
            $basesPreparadas = $this->cuentas->basesPreparadas([
                "secciones"=>$arrSecciones,
                "dependencias"=>$arrDependencias
            ]);
            $arrMeses = $this->cuentas->getMeses($strFechaInicial,$strFechaFinal);

            $arrDependenciasLoop = $basesPreparadas["dependencias"];
            $arrBases =  $basesPreparadas["bases"];
            
            $intVigenciaInicial = explode("-",$strFechaInicial)[0];
            $intVigenciaFinal = explode("-",$strFechaFinal)[0];
            $arrFiltros = [
                "fecha_inicial"=>$strFechaInicial,
                "fecha_final"=>$strFechaFinal,
                "fecha_inicial_formato"=>!empty($strFechaInicial) && ($legacyDate = date_create($strFechaInicial)) instanceof \DateTimeInterface ? date_format($legacyDate,"d/m/Y") : "",
                "fecha_final_formato"=>!empty($strFechaFinal) && ($legacyDate = date_create($strFechaFinal)) instanceof \DateTimeInterface ? date_format($legacyDate,"d/m/Y") : "",
                "vigencia_inicial"=>$intVigenciaInicial,
                "vigencia_final"=>$intVigenciaFinal,
                "medio_pago"=>$strSituacion,
                "dependencias"=>$arrDependencias,
                "fuentes"=>$arrFuentes,
                "vigencias"=>$arrVigencias,
                "tipos"=>$arrTipos,
                "areas"=>$arrAreas,
                "clasificadores"=>$arrClasificadores,
                "cuenta_inicial"=>$strCuentaInicial,
                "cuenta_final"=>$strCuentaFinal
            ];
            /*
             * Consultas presupuestales
             */
            $arrGeneralBaseResumen = [];
            $arrDatosMensuales = [];
            $arrRegistrosGraficas=[];
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $registrosBase = $this->generarGraficas($con, $arrFiltros);
                
                $arrRegistrosGraficas= array_merge ($arrRegistrosGraficas,$registrosBase);
                $arrGeneralResumen = [];
                $arrDependenciasBase = is_array($arrDependenciasLoop) ? array_filter($arrDependenciasLoop,fn($e) => $base['codigo'] == $e['unidad']) : [];
                foreach ($arrDependenciasBase as &$dependencia) {
                    $arrFiltros['dependencia'] = "'$dependencia[codigo]'";
                    $arrDetalle = $this->cuentas->filtrarCuentas($con,$arrFiltros);
                    $dependencia['resumen'] = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                    $dependencia['detalle'] = $arrDetalle;
                    $arrGeneralResumen[] = $dependencia['resumen'];

                    foreach ($arrMeses as $meses) {
                        $filtrosMeses = $arrFiltros;
                        $filtrosMeses['fecha_inicial'] = $meses['fecha_inicial'];
                        $filtrosMeses['fecha_final'] = $meses['fecha_final'];

                        $detalleMeses = $this->cuentas->filtrarCuentas($con,$filtrosMeses);
                        $meses['resumen'] = $this->cuentas->setCuentaGeneralDatos($detalleMeses,"funcionamiento");
                        $arrDatosMensuales[] = $meses;    
                    }

                }
                
                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);
                
                $base['resumen'] = $this->cuentas->setCuentaGeneralDatos($arrGeneralResumen,"general");
                $base['dependencias'] = $arrDependenciasBase;
                $arrGeneralBaseResumen[] = $base['resumen'];
            }

            $datosPredictivos= $this->generarGraficasPredictivas($arrRegistrosGraficas, $strFechaInicial, $strFechaFinal);
            $datosGraficas = $this->cuentas->generarResumenGraficasIngresos($arrRegistrosGraficas,$strFechaInicial,$strFechaFinal);

            $arrData = [
                "datos"=>$arrBases,
                "resumen"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseResumen,"general"),
                "graficas" => $datosGraficas,
                "graficas_predictivas"=>$datosPredictivos
            ];
            return $arrData;
        }

        public function validarPresupuesto($definitivo){
            return $this->cuentas->validarPresupuesto($definitivo,0,0,0,0,0);
        }
    }
?>
