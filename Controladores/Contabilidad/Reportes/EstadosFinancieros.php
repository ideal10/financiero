<?php

    class EstadosFinancieros extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

        }

        public function menu(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/menu"],
                ];
                $data['titulo_pagina'] = "Estados financieros";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['js'] = "menu.js";
                $this->view->getView($this,"estados-financieros-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function situacionFinanciera(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){

                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/situacion-financiera"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/menu"],
                ];

                $data['titulo_pagina'] = "Estado de situación financiera";
                $data['tipo_pagina'] = "situacion_financiera";
                $data['vue'] = 1;
                $data['js'] = "/Contabilidad/Reportes/situacion_financiera.js";
                $this->view->getView($this,"Contabilidad/Reportes/estados-situacion-financiera",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function resultados(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){

                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/resultados"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/menu"],
                ];

                $data['titulo_pagina'] = "Estado de resultados";
                $data['tipo_pagina'] = "resultados";
                $data['vue'] = 1;
                $data['js'] = "/Contabilidad/Reportes/situacion_financiera.js";
                $this->view->getView($this,"Contabilidad/Reportes/estados-resultados",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){
                $request = getAllCentroCostos();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }

        public function getReporte(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){
                $data = json_decode(file_get_contents("php://input"),true);
        
                if(!empty($data)){
                    try {
                        $strFechaInicialActual = strClean($data['fecha_inicial']);
                        $strFechaFinalActual = strClean($data['fecha_final']);
                        $arrFechaInicial = explode("-",$strFechaInicialActual);
                        $arrFechaFinal = explode("-",$strFechaFinalActual);

                        $strFechaInicialAnterior = ($arrFechaInicial[0]-1)."-".$arrFechaInicial[1]."-".$arrFechaInicial[2];
                        $strFechaFinalAnterior = ($arrFechaFinal[0]-1)."-".$arrFechaFinal[1]."-".$arrFechaFinal[2];
    
                        $actual = $this->model->selectDatos($data);

                        $data['fecha_inicial'] = $strFechaInicialAnterior;
                        $data['fecha_final'] = $strFechaFinalAnterior;

                        $anterior = $this->model->selectDatos($data);
                        $combinado = $this->combinarDatos($actual,$anterior);

                        $arrResponse = [
                            "status"=>true,
                            "combinado"=>$combinado,
                            "totales"=>[
                                "actual"=>$actual['totales'],
                                "anterior"=>$anterior['totales']
                            ],
                            "vigencia_actual"=>$arrFechaInicial[0],
                            "vigencia_anterior"=>$arrFechaInicial[0]-1
                        ];
    
                    } catch (Exception $e) {
                        $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.","error"=>$e->getMessage()];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }
    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }

        private function combinarDatos($actual,$anterior){
            $datos = [];
            $secciones = [
                "activo_corriente",
                "activo_no_corriente",
                "pasivo_corriente",
                "pasivo_no_corriente",
                "ingresos_operacionales",
                "ingresos_no_operacionales",
                "gastos_operacionales",
                "gastos_no_operacionales",
                "costos_venta",
                "patrimonio"
            ];

            foreach ($secciones as $seccion) {
                $arrActual = $this->asignarIndices($actual[$seccion],$seccion);
                $arrAnterior = $this->asignarIndices($anterior[$seccion],$seccion);

                foreach ($arrActual as $d) { $datos[$d['cuenta']] = $d;}

                foreach ($arrAnterior as $d) {
                    if(!isset($datos[$d['cuenta']])){
                        $d['saldo_anterior'] = $d['saldo_final'];
                        $datos[$d['cuenta']] = $d;
                    }else{
                        $datos[$d['cuenta']]['saldo_anterior'] = $d['saldo_final'];
                    }
                }
            }

            $datos = $this->normalizarDatos($datos,$secciones);
            
            return $datos;
        }

        private function asignarIndices($data,$seccion){
            $datos = [];
            foreach ($data as $d) { 

                $d['seccion'] = $seccion;
                $datos[$d['cuenta']] = $d; 
            }
            return $datos;
        }

        private function normalizarDatos($data,$secciones){
            $datos = [];
            foreach ($secciones as $seccion) {
                foreach ($data as $d) {
                    if($seccion == $d['seccion']){
                        $d['saldo_anterior_formato'] = formatNum($d['saldo_anterior']);
                        $d['saldo_final_formato'] = formatNum($d['saldo_final']);
                        $datos[$seccion][] = $d;
                    }
                }
            }

            return $datos;
        }
    }
?>
