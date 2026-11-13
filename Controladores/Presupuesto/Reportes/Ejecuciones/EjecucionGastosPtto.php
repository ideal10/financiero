<?php
    HelperVarios::getFile("/Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasReporte");
    class EjecucionGastosPtto extends Controllers{
        private $cuentas;

        public function __construct(){
            session_start();
            parent::__construct();
            
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

            $this->cuentas = new EjecucionCuentasReporte("gastos");
        }

        public function reporte(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/gastos"],
                    "excel" => ["mostrar"=>true,"funcion"=>"isModalExcel = true"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de gastos";
                $data['modulo'] = "ccpet";
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_ptto.js";
                $this->view->getView($this,"ejecucion-gastos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                if($_POST){
                    $data = [
                        "secciones"=> json_decode($_POST['secciones'],true),
                        "sectores"=> json_decode($_POST['sectores'],true),
                        "programas"=> json_decode($_POST['programas'],true),
                        "productos" => json_decode($_POST['productos'],true),
                        "indicadores" => json_decode($_POST['indicadores'],true),
                        "metas" => json_decode($_POST['metas'],true),
                        "fuentes" => json_decode($_POST['fuentes'],true),
                        "dependencias" => json_decode($_POST['dependencias'],true),
                        "clasificadores" => json_decode($_POST['clasificadores'],true),
                        "tipos"=> json_decode($_POST['tipos'],true),
                        "vigencias" => json_decode($_POST['vigencias'],true),
                        "areas" => json_decode($_POST['areas'],true),   
                        "medio_pago" => strClean($_POST['situacion']),
                        "fecha_inicial" => strClean($_POST['fecha_inicial']),
                        "fecha_final" => strClean($_POST['fecha_final']),
                        "cuenta_inicial" => strClean($_POST['cuenta_inicial']),
                        "cuenta_final" => strClean($_POST['cuenta_final']),
                    ];
                    $request = $this->getReporte($data);
                    $entidad = configBasica();
                    $intTipo = intval($_POST['tipo']);
                    $data['titulo_pagina'] = "REPORTE EJECUCIÓN PRESUPUESTAL DE GASTOS";
                    $data['modulo'] = "PRESUPUESTO - $entidad[razonsocial]";
                    $data['objeto'] = $this;
                    $data['data'] = $request;
                    if($intTipo == 1){
                        $data['nombre_archivo'] ="reporte_ejecucion_gastos_general_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
                        $this->view->getView($this,"ejecucion-gastos-ptto-excel-general",$data);
                    }else{
                        $data['nombre_archivo'] ="reporte_ejecucion_gastos_detallado_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
                        $this->view->getView($this,"ejecucion-gastos-ptto-excel-detallado",$data);
                    }
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatos(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                $arrData = $this->cuentas->getDatosIniciales();
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getCuentasCcpet(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                if($_POST){
                    $tipo = strClean($_POST['tipo']);
                    $request = getArbolCuentasGastos($tipo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function generar(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                if($_POST){
                    $data = [
                        "secciones"=> json_decode($_POST['secciones'],true),
                        "sectores"=> json_decode($_POST['sectores'],true),
                        "programas"=> json_decode($_POST['programas'],true),
                        "productos" => json_decode($_POST['productos'],true),
                        "indicadores" => json_decode($_POST['indicadores'],true),
                        "metas" => json_decode($_POST['metas'],true),
                        "fuentes" => json_decode($_POST['fuentes'],true),
                        "dependencias" => json_decode($_POST['dependencias'],true),
                        "clasificadores" => json_decode($_POST['clasificadores'],true),
                        "tipos"=> json_decode($_POST['tipos'],true),
                        "vigencias" => json_decode($_POST['vigencias'],true),
                        "areas" => json_decode($_POST['areas'],true),   
                        "medio_pago" => strClean($_POST['situacion']),
                        "fecha_inicial" => strClean($_POST['fecha_inicial']),
                        "fecha_final" => strClean($_POST['fecha_final']),
                        "cuenta_inicial" => strClean($_POST['cuenta_inicial']),
                        "cuenta_final" => strClean($_POST['cuenta_final']),
                    ];

                    $request = $this->getReporte($data);
                    
                    $html = $this->cuentas->getHtml($request);
                    $arrResponse = ["datos"=>$request,"html"=>$html];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        private function generarGraficas( $con, $arrFiltros){
            return $this->cuentas->getDatosVistaGastos($con, $arrFiltros);
        }

        public function getReporte($arrFiltros){
            $this->cuentas->setArbolGastos();
            $this->cuentas->setArbolInversion();

            $arrFiltros['clasificadores'] = $this->cuentas->getClasificadores("det",$arrFiltros['clasificadores']);
            $basesPreparadas = $this->cuentas->basesPreparadas($arrFiltros);
            $arrMeses = $this->cuentas->getMeses($arrFiltros["fecha_inicial"],$arrFiltros["fecha_final"]);
            
            
            /*
             * Condiciones de búsqueda
             */
            $intVigenciaInicial = explode("-",$arrFiltros['fecha_inicial'])[0];
            $intVigenciaFinal = explode("-",$arrFiltros['fecha_final'])[0];
            $arrFiltros["fecha_inicial_formato"]=date_format(date_create($arrFiltros['fecha_inicial']),"d/m/Y");
            $arrFiltros["fecha_final_formato"]=date_format(date_create($arrFiltros['fecha_final']),"d/m/Y");
            $arrFiltros["vigencia_inicial"]=$intVigenciaInicial;
            $arrFiltros["vigencia_final"]=$intVigenciaFinal;

            /*
             * Consultas presupuestales
             */
            $arrGeneralBaseFuncionamiento = [];
            $arrGeneralBaseInversion = [];
            $arrGeneralBaseGastos = [];
            $arrBases = $basesPreparadas["bases"];
            $arrDependenciasLoop = $basesPreparadas["dependencias"];

            $arrDatosMensuales = [];
            $arrRegistrosGraficas=[];
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $registrosBase = $this->generarGraficas($con, $arrFiltros);
                $arrRegistrosGraficas= array_merge ($arrRegistrosGraficas,$registrosBase);
                $arrGeneralDependenciaFuncionamiento = [];
                $arrGeneralDependenciaInversion = [];
                $arrGeneralDependenciaGastos = [];
                $arrSectores=[];
                $arrDependenciasBase = array_filter($arrDependenciasLoop,function($e) use($base){return $base['codigo'] == $e['unidad'];});
                foreach ($arrDependenciasBase as &$dependencia) {
                    $arrFiltros['dependencia'] = "'$dependencia[codigo]'";
                    $arrDetalle = $this->cuentas->filtrarCuentas($con,$arrFiltros);
                    $dependencia['funcionamiento'] = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                    $dependencia['inversion'] = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"inversion");
                    $dependencia['gastos'] = $this->cuentas->setCuentaGeneralDatos([$dependencia['funcionamiento'],$dependencia['inversion']],"general");

                    foreach($arrDetalle as $item){

                        if ($item['tipo_inversion'] == "sector" && $item['longitud'] == 2) {

                            $codigo = $item['codigo'];
                            if (!isset($arrSectores[$codigo])) {
                                $arrSectores[$codigo] = [
                                    "codigo" => $codigo,
                                    "nombre" => $item['nombre'],
                                    "definitivo" => 0,
                                    "compromisos" => 0,
                                    "obligacion" => 0,
                                    "pagos" => 0
                                ];
                            }

                            $arrSectores[$codigo]['definitivo'] += $item['definitivo'];
                            $arrSectores[$codigo]['compromisos']+=$item['compromisos'];
                            $arrSectores[$codigo]['obligacion']+=$item['obligacion'];
                            $arrSectores[$codigo]['pagos']+=$item['pagos'];
                        }    

                    }
                    
                    $dependencia['detalle'] = $arrDetalle;
                    $arrGeneralDependenciaFuncionamiento[] = $dependencia['funcionamiento'];
                    $arrGeneralDependenciaInversion[] = $dependencia['inversion'];
                    $arrGeneralDependenciaGastos[] = $dependencia['gastos'];

                    foreach ($arrMeses as $meses) {
                        $filtrosMeses = $arrFiltros;
                        $filtrosMeses['fecha_inicial'] = $meses['fecha_inicial'];
                        $filtrosMeses['fecha_final'] = $meses['fecha_final'];

                        $arrDetalle = $this->cuentas->filtrarCuentas($con,$filtrosMeses);
                        $funcionamiento = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                        $inversion = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"inversion");

                        $meses['gastos'] = $this->cuentas->setCuentaGeneralDatos([$funcionamiento, $inversion],"general");
                        $arrDatosMensuales[] = $meses;        
                    }

                }

                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);

                $base['funcionamiento'] = $this->cuentas->setCuentaGeneralDatos($arrGeneralDependenciaFuncionamiento,"general");
                $base['inversion'] = $this->cuentas->setCuentaGeneralDatos($arrGeneralDependenciaInversion,"general");
                $base['gastos'] = $this->cuentas->setCuentaGeneralDatos($arrGeneralDependenciaGastos,"general");
                $base['dependencias'] = $arrDependenciasBase;
                $base['sectores'] = array_values($arrSectores);

                $arrGeneralBaseFuncionamiento[] = $base['funcionamiento'];
                $arrGeneralBaseInversion[] = $base['inversion'];
                $arrGeneralBaseGastos[] = $base['gastos'];
            }

           $datosGraficas = $this->cuentas->generarResumenGraficasGastos($arrRegistrosGraficas,$arrFiltros['fecha_inicial'], $arrFiltros['fecha_final']);

            return [
                "datos"=>$arrBases,
                "gastos"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseGastos,"general"),
                "funcionamiento"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseFuncionamiento,"general"),
                "inversion"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseInversion,"general"),
                "graficas"=>$datosGraficas 
            ];
        }

        
        public function validarPresupuesto($definitivo,$disponibilidad,$compromiso,$obligacion,$egreso,$saldo){
            return $this->cuentas->validarPresupuesto($definitivo,$disponibilidad,$compromiso,$obligacion,$egreso,$saldo);
        }
    }
?>
