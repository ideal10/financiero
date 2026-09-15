<?php
class LiquidacionIngresosInternos extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(checkPermiso("r","tesoreria/liquidaciones/ingresos-internos/buscar")){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/liquidaciones/ingresos-internos/crear"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/ingresos-internos/buscar"],
            ];

            $data['titulo_pagina'] = "Liquidación de ingresos internos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidacion_ingresos_internos.js";
            $this->view->getView($this,"Tesoreria/Recaudos/liquidacion-ingresos-internos-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function crear(){
        if(checkPermiso("w","tesoreria/liquidaciones/ingresos-internos/buscar")){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/ingresos-internos/crear"],
            ];
            $data['titulo_pagina'] = "Liquidación de ingresos internos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidacion_ingresos_internos.js";

            $this->view->getView($this,"Tesoreria/Recaudos/liquidacion-ingresos-internos-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(checkPermiso("r","tesoreria/liquidaciones/ingresos-internos/buscar")){
            $intId = $params;
            $request = $this->model->selectDato($intId);
            $estado = $request["estado"] == "S" && $request["id_comp"] == 0 ? true: false;

            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/liquidaciones/ingresos-internos/crear"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/ingresos-internos/ver/$intId"],
                "pdf" => ["mostrar"=>true,"funcion"=>"pdf($intId)"],
                "guardar" => ["mostrar"=>$estado && checkPermiso("u"),"funcion"=>"save()"],
                "anular" => ["mostrar"=>$estado && checkPermiso("d"),"funcion"=>"anular($intId)"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Liquidación de ingresos internos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidacion_ingresos_internos.js";
            $this->view->getView($this,"Tesoreria/Recaudos/liquidacion-ingresos-internos-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function pdf($params){
        if(checkPermiso("r","tesoreria/liquidaciones/ingresos-internos/buscar")){
            $intId = intval($params);
            $request = $this->model->selectDato($intId);
            if(!empty($request)){
                $data['titulo_pagina'] = "LIQUIDACIÓN DE INGRESOS INTERNOS";
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] ="liquidacion_ingresos_internos_$intId";
                $data['data'] = $request;
                $this->view->getView($this,"liquidacion-transferencia-pdf",$data);
            }else{
                echo "Error de datos";
            }

        }else{
            header("location: ".URL);
            die();
        }
    }

    public function guardar(){
        if($_POST){
            $intConsecutivo = intval($_POST["consecutivo"]);
            $detalle = json_decode($_POST['detalle'],true);
            $_POST['detalle'] = $detalle;

            $validar = [ 
                "causacion"=>"required",
                "fecha"=>"required",
                "concepto"=>"required",
                "tercero"=>"required",
                "mediopago"=>"required;medio de pago",
                "detalle"=>"min:1"
            ];

            $errores = validator()->validate($validar)->getErrors();

            if(!empty($errores)){
                $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
            }else{
                $strMedioPago = strClean($_POST['mediopago']) == "CSF" ? 1 : 2;
                $intCausacion = strClean($_POST['causacion']);
                $strFecha = strClean($_POST['fecha']);
                $strConcepto = strClean(replaceChar($_POST['concepto']));
                $strTercero = strClean($_POST['tercero']);
                $strConcepto = $intCausacion == 2 ? "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ".$strConcepto : $strConcepto;
                $strConcepto = strtoupper($strConcepto);
                $floatTotal = floatval($_POST['total']);

                if(checkBlock($_SESSION['cedulausu'],$strFecha)){
                    $infoDetalle = [];
                    foreach($detalle as $det){
                        $infoDetalle[] = $det["ingreso"]["codigo"]."-".$det["ingreso"]["nombre"].
                        "|".$det["seccion"]["codigo"]."-".$det["ingreso"]["nombre"].
                        "|".$det["fuente"]["codigo"]."-".$det["fuente"]["nombre"].
                        "|".formatNum($det["valor"],2);
                    }

                    $info = [
                        "cabecera"=>[
                            "Consecutivo|",
                            "Fecha de documento|".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$strFecha]),
                            "Forma de pago|".strClean($_POST['mediopago']),
                            "Tercero|".$strTercero."-".strClean($_POST["tercero_nombre"]),
                            "Concepto|".$strConcepto
                        ],
                        "detalle"=>[
                            "columnas"=>["Ingreso","Seccion presupuestal","Fuente","Valor"],
                            "contenido"=>$infoDetalle,
                        ]
                    ];

                    try {
                        $this->model->beginTransaction();

                        if($intConsecutivo == 0 && checkPermiso("w","tesoreria/liquidaciones/ingresos-internos/buscar")){
                            $intConsecutivo = searchConsec("tesosinrecaudos", "id_recaudo");
                            $request = $this->model->insertComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$floatTotal);
                            $request = $this->model->insertLiquidacionCab($intConsecutivo, $strFecha, $floatTotal, $strConcepto, $strTercero, $strMedioPago);
                            $request = $this->model->insertLiquidacionDet($intConsecutivo, $detalle, $intCausacion, $strTercero);
                            
                            $info["cabecera"][0] = "Consecutivo|".$intConsecutivo;
                            HelperVarios::auditoria($intConsecutivo, 'crear',"",$info);

                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados.","id"=>$intConsecutivo);
                        }else if($intConsecutivo != 0 && checkPermiso("u","tesoreria/liquidaciones/ingresos-internos/buscar")){
                            $request = $this->model->selectDato($intConsecutivo);
                            if($request["estado"] == "S"){
                                $data = [
                                    "consecutivo"=>$intConsecutivo,
                                    "causacion"=>$intCausacion,
                                    "detalle"=>$detalle,
                                    "fecha"=>$strFecha,
                                    "total"=>$floatTotal,
                                    "concepto"=>$strConcepto,
                                    "tercero"=>$strTercero,
                                    "medio_pago"=>$strMedioPago
                                ];
                                $this->model->updateDatos($data);

                                $info["cabecera"][0] = "Consecutivo|".$intConsecutivo;
                                HelperVarios::auditoria($intConsecutivo, 'editar',"",$info);

                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"Este documento está anulado o pagado, no se puede actualizar.","errores"=>[]);
                            }
                        }

                        $this->model->commit();
                    }catch (\Throwable $th) {
                        $this->model->rollBack();
                        $arrResponse = array("status" => false, "msg" => 'Ha ocurrido un error, intentelo de nuevo.');
                        error_log("Error liquidación de ingresos internos: " . $th->getMessage() . " en " . $th->getFile() . ":" . $th->getLine());
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"No es posible guardar, la fecha está bloqueada.");
                }

            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getBuscar(){
        if(checkPermiso("r","tesoreria/liquidaciones/ingresos-internos/buscar")){
            if($_POST){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strBuscar = strClean($_POST['buscar']);
                $strCodigo = strClean($_POST['codigo']);
                $strLiquidacion = strClean($_POST['liquidacion']);
                $strDocumento = strClean($_POST['documento']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaActual = intval($_POST['pagina']);
                $strTipo = strClean($_POST['tipo']);

                if($strTipo=="terceros"){
                    $request = HelperPaginacion::terceros($intPaginas,$intPaginaActual, $strBuscar);
                }else{
                    $request = $this->model->selectDatos([
                        "fecha_inicial"=>$strFechaInicial,
                        "fecha_final"=>$strFechaFinal,
                        "buscar"=>$strBuscar,
                        "codigo"=>$strCodigo,
                        "liquidacion"=>$strLiquidacion,
                        "documento"=>$strDocumento,
                        "paginas"=>$intPaginas,
                        "pagina"=>$intPaginaActual
                    ]);
                }
                
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getDatosIniciales(){
        if(checkPermiso("r","tesoreria/liquidaciones/ingresos-internos/buscar")){
            $arrResponse = [
                "secciones"=>getSeccionesPresupuestales(),
                "ingresos"=>HelperTesoreria::getParametrosIngresos(),
            ];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatos(){
        if(checkPermiso("r","tesoreria/liquidaciones/ingresos-internos/buscar")){
            if($_POST){
                $id = intval($_POST['codigo']);
                $request = $this->model->selectDato($id);
                if(!empty($request)){
                    $arrResponse = array(
                        "status"=>true,
                        "data"=>$request,
                        "secciones"=>getSeccionesPresupuestales(),
                        "ingresos"=>HelperTesoreria::getParametrosIngresos(),
                        "consecutivos"=>getConsecutivos("tesosinrecaudos","id_recaudo"),
                    );
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("tesosinrecaudos ","id_recaudo")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function delDatos(){
        if(checkPermiso("d","tesoreria/liquidaciones/ingresos-internos/buscar")){
            if($_POST){
                $id = intval($_POST['id']);
                $request = $this->model->selectDato($id);
                if(checkBlock($_SESSION['cedulausu'],$request['fecha'])){
                    try {
                        $this->model->beginTransaction();
                        if(!empty($request)){
                            if($request["estado"] == "S"){
                                $infoDetalle = [];
                                foreach($request['det'] as $det){
                                    $infoDetalle[] = $det["codigo_ingreso"]."-".$det["nombre_ingreso"].
                                    "|".$det["codigo_seccion"]."-".$det["nombre_seccion"].
                                    "|".$det["codigo_fuente"]."-".$det["nombre_fuente"].
                                    "|".formatNum($det["valor"],2);
                                }

                                $formaPago = $request['medio_pago'] == 1 ? "CSF" : "SSF";
                                $info = [
                                    "cabecera"=>[
                                        "Consecutivo|".$id,
                                        "Fecha de documento|".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$request["fecha"]]),
                                        "Forma de pago|".$formaPago,
                                        "Tercero|".$request['tercero']."-".$request['nombre_tercero'],
                                        "Concepto|".$request['concepto']
                                    ],
                                    "detalle"=>[
                                        "columnas"=>["Ingreso","Seccion presupuestal","Fuente","Valor"],
                                        "contenido"=>$infoDetalle,
                                    ]
                                ];
                                
                                $this->model->deleteDatos($id);
                                HelperVarios::auditoria($id, 'anular',"",$info);
                                $arrResponse = array("status"=>true,"msg"=>"Se ha anulado correctamente.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"La liquidaciòn ya se encuentra anulada o pagada.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"El registro que intenta anular no existe.");
                        }
    
                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.","error"=>$e->getMessage());
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada.");
                }
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

}