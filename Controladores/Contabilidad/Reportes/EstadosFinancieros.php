<?php

    class EstadosFinancieros extends Controllers{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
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
                    "pdf" => ["mostrar"=>true,"funcion"=>"pdf()"],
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
                    "pdf" => ["mostrar"=>true,"funcion"=>"pdf()"],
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

        public function pdf(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){
                $tipoReporte = $_POST['tipo_reporte'];
                $tituloReporte = strtoupper(implode(" ",explode("_",$tipoReporte)));
                
                $data['titulo_pagina'] = $tituloReporte;
                $data['nombre_archivo'] ="estados_financieros_".$tipoReporte;
                $data['modulo'] = "CONTABILIDAD";

                if($tipoReporte == "situacion_financiera"){
                    $this->view->getView($this,"estados-situacion-financiera-pdf",$data);
                }else if($tipoReporte =="resultados") {
                    $this->view->getView($this,"estados-resultados-pdf",$data);
                }
                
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
            $defecto = $this->cuentasDefecto();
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
                "patrimonio",
                "deudoras",
                "acreedoras"
            ];

            foreach ($secciones as $seccion) {
                $arrDefecto = $this->asignarIndices($defecto[$seccion],$seccion);
                $arrActual = $this->asignarIndices($actual[$seccion],$seccion);
                $arrAnterior = $this->asignarIndices($anterior[$seccion],$seccion);

                foreach ($arrDefecto as $d) { $datos[$d['llave']] = $d;}

                foreach ($arrActual as $d) {

                    if(!isset($datos[$d['llave']])){
                        $d['saldo_final'] = $d['saldo_final'];
                        $datos[$d['llave']] = $d;
                    }else{
                        $datos[$d['llave']]['saldo_final'] = $d['saldo_final'];
                    }
                }

                foreach ($arrAnterior as $d) {
                    if(!isset($datos[$d['llave']])){
                        $d['saldo_anterior'] = $d['saldo_final'];
                        $datos[$d['llave']] = $d;
                    }else{
                        $datos[$d['llave']]['saldo_anterior'] = $d['saldo_final'];
                    }
                }
            }

            $datos = $this->normalizarDatos($datos,$secciones);
            
            return $datos;
        }

        private function cuentasDefecto(){
            $cuentas = [
                "activo_corriente"=>[
                    [
                        "cuenta"=>11,
                        "nombre"=>"Efectivo",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>12,
                        "nombre"=>"Inversiones",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>13,
                        "nombre"=>"Rentas por cobrar",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>14,
                        "nombre"=>"Deudores",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>15,
                        "nombre"=>"Inventario",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>19,
                        "nombre"=>"Otros activos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ]
                ],
                "activo_no_corriente"=>[
                    [
                        "cuenta"=>12,
                        "nombre"=>"Inversiones",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>13,
                        "nombre"=>"Rentas por cobrar",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>14,
                        "nombre"=>"Deudores",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>16,
                        "nombre"=>"Propiedades, planta y equipo",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>17,
                        "nombre"=>"Bienes de beneficio y uso público",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>18,
                        "nombre"=>"Recursos naturales y del ambiente",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>19,
                        "nombre"=>"Otros activos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "pasivo_corriente"=>[
                    [
                        "cuenta"=>21,
                        "nombre"=>"Operaciones de banca central e instituciones financieras",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>22,
                        "nombre"=>"Operaciones de crédito público",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>23,
                        "nombre"=>"Obligaciones financieras",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>24,
                        "nombre"=>"Obligaciones laborales y de seguridad",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>25,
                        "nombre"=>"Otros bonos y títulos emitidos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>26,
                        "nombre"=>"Operaciones de banca central e instituciones financieras",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>27,
                        "nombre"=>"Pasivos estimados",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>29,
                        "nombre"=>"Otros pasivos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "pasivo_no_corriente"=>[
                    [
                        "cuenta"=>22,
                        "nombre"=>"Operaciones de crédito público",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>23,
                        "nombre"=>"Obligaciones financieras",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>24,
                        "nombre"=>"Cuentas por pagar",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>25,
                        "nombre"=>"Obligaciones laborales y de seguridad social",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>26,
                        "nombre"=>"Otros bonos y títulos emitidos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>27,
                        "nombre"=>"Pasivos estimados",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>29,
                        "nombre"=>"Otros pasivos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "patrimonio"=>[
                    [
                        "cuenta"=>31,
                        "nombre"=>"Hacienda pública",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>32,
                        "nombre"=>"Utilidad del ejercicio",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "deudoras"=>[
                    [
                        "cuenta"=>81,
                        "nombre"=>"Derechos contingentes",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>82,
                        "nombre"=>"Deudoras fiscales",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>83,
                        "nombre"=>"Deudoras de control",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>89,
                        "nombre"=>"Deudoras por contra",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "acreedoras"=>[
                    [
                        "cuenta"=>91,
                        "nombre"=>"Repsonsabilidades contingentes",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>92,
                        "nombre"=>"Acreedoras fiscales",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>93,
                        "nombre"=>"Acreedoras de control",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>99,
                        "nombre"=>"Acreedoras por contra",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "ingresos_operacionales"=>[
                    [
                        "cuenta"=>41,
                        "nombre"=>"Ingresos fiscales",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>43,
                        "nombre"=>"Venta de servicios",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>44,
                        "nombre"=>"Transferencias",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>47,
                        "nombre"=>"Operaciones interistitucionales",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>48,
                        "nombre"=>"Otros ingresos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "costos_venta"=>[
                    [
                        "cuenta"=>63,
                        "nombre"=>"Costos de venta de los servicios públicos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "gastos_operacionales"=>[
                    [
                        "cuenta"=>51,
                        "nombre"=>"De administracion",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>53,
                        "nombre"=>"Provisiones, agotamiento, amortizacion",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>52,
                        "nombre"=>"De operación",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>54,
                        "nombre"=>"Transferencias",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>55,
                        "nombre"=>"Gasto social",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "ingresos_no_operacionales"=>[
                    [
                        "cuenta"=>48,
                        "nombre"=>"Otros ingresos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "gastos_no_operacionales"=>[
                    [
                        "cuenta"=>58,
                        "nombre"=>"Otros gastos",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
            ];

            return $cuentas;
        }

        private function asignarIndices($data,$seccion){
            $datos = [];
            foreach ($data as $d) { 
                $llave = $seccion.$d['cuenta'];
                $d['nombre'] = ucfirst(strtolower($d['nombre']));
                $d['llave'] = $llave;
                $d['seccion'] = $seccion;

                $datos[$llave] = $d; 
            }
            return $datos;
        }

        private function normalizarDatos($data,$secciones){
            $datos = [];
            foreach ($secciones as $seccion) {
                foreach ($data as $d) {
                    if($seccion == $d['seccion']){
                        
                        $d['saldo_anterior_formato'] = formatNum(abs($d['saldo_anterior']),2);
                        $d['saldo_final_formato'] = formatNum(abs($d['saldo_final']),2);
                        $datos[$seccion][] = $d;
                    }
                }
            }

            return $datos;
        }
    }
?>
