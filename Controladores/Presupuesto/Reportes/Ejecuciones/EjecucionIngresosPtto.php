<?php
    HelperVarios::getFile("/Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasReporte");
    class EjecucionIngresosPtto extends Controllers{
        private $cuentas;

        public function __construct(){
            session_start();
            parent::__construct();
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
                    $data['nombre_archivo'] ="reporte_ejecucion_ingresos_general_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
                    $this->view->getView($this,"ejecucion-ingresos-ptto-excel-general",$data);
                }else{
                    $data['nombre_archivo'] ="reporte_ejecucion_ingresos_detallado_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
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

        private function generarGraficas( $con, $strFechaInicial, $strFechaFinal){
            return $this->cuentas->getDatosVistaIngresos($con, $strFechaInicial, $strFechaFinal);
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
                "fecha_inicial_formato"=>date_format(date_create($strFechaInicial),"d/m/Y"),
                "fecha_final_formato"=>date_format(date_create($strFechaFinal),"d/m/Y"),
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
                $registrosBase = $this->generarGraficas($con, $strFechaInicial, $strFechaFinal);
                $arrRegistrosGraficas= array_merge ($arrRegistrosGraficas,$registrosBase);
                $arrGeneralResumen = [];
                $arrDependenciasBase = array_filter($arrDependenciasLoop,function($e) use($base){return $base['codigo'] == $e['unidad'];});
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

            $datosGraficas = $this->cuentas->generarResumenGraficasIngresos($arrRegistrosGraficas,$strFechaInicial,$strFechaFinal);

            $arrData = [
                "datos"=>$arrBases,
                "datosMensuales"=>$this->cuentas->setValoresMensuales($arrDatosMensuales,$arrMeses),
                "resumen"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseResumen,"general"),
                "graficas" => $datosGraficas
            ];
            return $arrData;
        }

        public function validarPresupuesto($definitivo){
            return $this->cuentas->validarPresupuesto($definitivo,0,0,0,0,0);
        }
    }
?>
