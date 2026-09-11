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
        if(checkPermiso("r","tesoreria/liquidaciones/transferencia/buscar")){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/liquidaciones/transferencia/crear"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/transferencia/buscar"],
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
        if(checkPermiso("w","tesoreria/liquidaciones/transferencia/buscar")){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/transferencia/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/transferencia/crear"],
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
        if(checkPermiso("r","tesoreria/liquidaciones/transferencia/buscar")){
            $intId = $params;
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/liquidaciones/transferencia/crear"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/transferencia/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/liquidaciones/transferencia/ver/$intId"],
                "pdf" => ["mostrar"=>true,"funcion"=>"pdf()"],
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
        if(checkPermiso("r","tesoreria/liquidaciones/transferencia/buscar")){
            $intId = intval($params);
            $request = $this->model->selectDato($intId);
            if(!empty($request)){
                $data['titulo_pagina'] = "LIQUIDACIÓN DE RECAUDO TRANSFERENCIA";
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
        if(checkPermiso("w","tesoreria/liquidaciones/transferencia/buscar")){
            if($_POST){
                $detalle = json_decode($_POST['detalle'],true);
                $_POST['detalle'] = $detalle;

                $errores = validator()->validate([ 
                    "causacion"=>"required",
                    "fecha"=>"required",
                    "concepto"=>"required",
                    "tercero"=>"required",
                    "mediopago"=>"required;medio de pago",
                    "detalle"=>"min:1"
                ])->getErrors();

                if(!empty($errores)){
                    $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                }else{
                    $intConsecutivo = searchConsec("tesorecaudotransferencialiquidar", "id_recaudo");
                    $strMedioPago = strClean($_POST['mediopago']) == "CSF" ? 1 : 2;
                    $intCausacion = strClean($_POST['causacion']);
                    $strFecha = strClean($_POST['fecha']);
                    $strConcepto = strClean(replaceChar($_POST['concepto']));
                    $strTercero = strClean($_POST['tercero']);
                    $strConcepto = $intCausacion == 2 ? "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ".$strConcepto : $strConcepto;
                    $strConcepto = strtoupper($strConcepto);
                    $floatTotal = floatval($_POST['total']);

                    try {
                        $this->model->beginTransaction();

                        $request = $this->model->insertComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$floatTotal);
                        $request = $this->model->insertLiquidacionCab($intConsecutivo, $strFecha, $floatTotal, $strConcepto, $strTercero, $strMedioPago);
                        $request = $this->model->insertLiquidacionDet($request, $detalle, $intCausacion, $intConsecutivo, $strTercero);

                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados.","id"=>$intConsecutivo);

                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getTraceAsString());
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getBuscar(){
        if(checkPermiso("r","tesoreria/liquidaciones/transferencia/buscar")){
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
                }else if($strTipo == "liquidaciones"){
                    $request = $this->model->selectLiquidaciones([
                        "paginas"=>$intPaginas,
                        "pagina"=>$intPaginaActual,
                        "buscar"=>$strBuscar
                    ]);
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
        if(checkPermiso("r","tesoreria/liquidaciones/transferencia/buscar")){
            $arrResponse = [
                "secciones"=>getSeccionesPresupuestales(),
                "ingresos"=>HelperTesoreria::getParametrosIngresos(),
            ];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatos(){
        if(checkPermiso("r","tesoreria/liquidaciones/transferencia/buscar")){
            if($_POST){
                $id = intval($_POST['codigo']);
                $request = $this->model->selectDato($id);
                if(!empty($request)){
                    $arrResponse = array(
                        "status"=>true,
                        "data"=>$request,
                        "consecutivos"=>getConsecutivos("tesorecaudotransferencialiquidar","id_recaudo"),
                    );
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("tesorecaudotransferencialiquidar ","id_recaudo")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function delDatos(){
        if(checkPermiso("d","tesoreria/liquidaciones/transferencia/buscar")){
            if($_POST){
                $id = intval($_POST['id']);
                $request = $this->model->selectDato($id);
                if(checkBlock($_SESSION['cedulausu'],$request['fecha'])){
                    try {
                        $this->model->beginTransaction();
                        $request = $this->model->deleteDatos($id);
                        if($request == 1){
                            $arrResponse = array("status"=>true,"msg"=>"Se ha anulado correctamente.");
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