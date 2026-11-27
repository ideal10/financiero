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
            $nombresGrupo = $this->model->selectNombreCuentasGrupo();

            $cuentas = [
                "activo_corriente"=>[
                    [
                        "cuenta"=>11,
                        "nombre"=>$nombresGrupo[11],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>12,
                        "nombre"=>$nombresGrupo[12],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>13,
                        "nombre"=>$nombresGrupo[13],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>14,
                        "nombre"=>$nombresGrupo[14],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>15,
                        "nombre"=>$nombresGrupo[15],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>19,
                        "nombre"=>$nombresGrupo[16],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ]
                ],
                "activo_no_corriente"=>[
                    [
                        "cuenta"=>12,
                        "nombre"=>$nombresGrupo[12],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>13,
                        "nombre"=>$nombresGrupo[13],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>14,
                        "nombre"=>$nombresGrupo[14],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>16,
                        "nombre"=>$nombresGrupo[16],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>17,
                        "nombre"=>$nombresGrupo[17],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>18,
                        "nombre"=>$nombresGrupo[18],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>19,
                        "nombre"=>$nombresGrupo[19],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "pasivo_corriente"=>[
                    /* [
                        "cuenta"=>21,
                        "nombre"=>isset($nombresGrupo[21]) ? $nombresGrupo[21] : "Operaciones de banca central e instituciones financieras",
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ], */
                    [
                        "cuenta"=>22,
                        "nombre"=>$nombresGrupo[22],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>23,
                        "nombre"=>$nombresGrupo[23],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>24,
                        "nombre"=>$nombresGrupo[24],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>25,
                        "nombre"=>$nombresGrupo[25],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>26,
                        "nombre"=>$nombresGrupo[26],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>27,
                        "nombre"=>$nombresGrupo[27],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>29,
                        "nombre"=>$nombresGrupo[29],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "pasivo_no_corriente"=>[
                    [
                        "cuenta"=>22,
                        "nombre"=>$nombresGrupo[22],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>23,
                        "nombre"=>$nombresGrupo[23],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>24,
                        "nombre"=>$nombresGrupo[24],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>25,
                        "nombre"=>$nombresGrupo[25],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>26,
                        "nombre"=>$nombresGrupo[26],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>27,
                        "nombre"=>$nombresGrupo[27],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>29,
                        "nombre"=>$nombresGrupo[29],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "patrimonio"=>[
                    [
                        "cuenta"=>31,
                        "nombre"=>$nombresGrupo[31],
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
                        "nombre"=>$nombresGrupo[81],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>82,
                        "nombre"=>$nombresGrupo[82],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>83,
                        "nombre"=>$nombresGrupo[83],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>89,
                        "nombre"=>$nombresGrupo[89],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "acreedoras"=>[
                    [
                        "cuenta"=>91,
                        "nombre"=>$nombresGrupo[91],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>92,
                        "nombre"=>$nombresGrupo[92],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>93,
                        "nombre"=>$nombresGrupo[93],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>99,
                        "nombre"=>$nombresGrupo[99],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "ingresos_operacionales"=>[
                    [
                        "cuenta"=>41,
                        "nombre"=>$nombresGrupo[41],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>43,
                        "nombre"=>$nombresGrupo[43],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>44,
                        "nombre"=>$nombresGrupo[44],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>47,
                        "nombre"=>$nombresGrupo[47],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>48,
                        "nombre"=>$nombresGrupo[48],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "costos_venta"=>[
                    [
                        "cuenta"=>63,
                        "nombre"=>$nombresGrupo[63],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "gastos_operacionales"=>[
                    [
                        "cuenta"=>51,
                        "nombre"=>$nombresGrupo[51],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>53,
                        "nombre"=>$nombresGrupo[53],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>52,
                        "nombre"=>$nombresGrupo[52],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>54,
                        "nombre"=>$nombresGrupo[54],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                    [
                        "cuenta"=>55,
                        "nombre"=>$nombresGrupo[55],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "ingresos_no_operacionales"=>[
                    [
                        "cuenta"=>48,
                        "nombre"=>$nombresGrupo[48],
                        "saldo_anterior"=>0,
                        "saldo_final"=>0,
                    ],
                ],
                "gastos_no_operacionales"=>[
                    [
                        "cuenta"=>58,
                        "nombre"=>$nombresGrupo[58],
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
