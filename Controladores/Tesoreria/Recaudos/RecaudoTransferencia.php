<?php
class RecaudoTransferencia extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(true){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/recaudos/transferencia/crear"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/transferencia/buscar"],
            ];

            $data['titulo_pagina'] = "Recaudo transferencia";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudo_transferencia.js";
            $this->view->getView($this,"Tesoreria/Recaudos/recaudo-transferencia-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function crear(){
        if(true){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/transferencia/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/transferencia/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo transferencia";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudo_transferencia.js";

            $this->view->getView($this,"Tesoreria/Recaudos/recaudo-transferencia-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(true){
            $intId = $params;
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/recaudos/transferencia/crear"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/transferencia/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/transferencia/ver/$intId"],
                "pdf" => ["mostrar"=>true,"funcion"=>"pdf()"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Recaudo transferencia";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudo_transferencia.js";
            $this->view->getView($this,"Tesoreria/Recaudos/recaudo-transferencia-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function pdf($params){
        if(true){
            $intId = intval($params);
            $request = $this->model->selectDato($intId);
            if(!empty($request)){
                $cuenta = HelperPaginacion::cuentasBancarias(1,1,$request['ncuentaban'])['data'][0];
                $request['banco'] = $cuenta;

                $data['titulo_pagina'] = "RECAUDO TRANSFERENCIA";
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] ="recaudo_transferencia_$intId";
                $data['data'] = $request;
                $this->view->getView($this,"recaudo-transferencia-pdf",$data);
            }else{
                echo "Error de datos";
            }

        }else{
            header("location: ".URL);
            die();
        }
    }

    public function guardar(){
        if(!empty($_SESSION)){
            if($_POST){
                $strTipoRecaudo = strClean($_POST['tipo']);
                $strFecha = strClean($_POST['fecha']);
                $arrData = json_decode($_POST['data'],true);
                $arrBanco = json_decode($_POST['cuenta'],true);
                $strMov = strClean($_POST['mov']);
                
                $isSsf = $_POST['is_ssf'] == "true" ? 1 : 2;

                $arrValid = [
                    "liquidacion"=>$arrData['id_recaudo'],
                    "fecha"=>$strFecha,
                    "cuenta"=>$arrBanco['cuenta_banco'],
                ];

                $errores = validator()->validate([ 
                    "liquidacion"=>"required",
                    "fecha"=>"required",
                    "cuenta"=>"required",
                ], $arrValid)->getErrors();

                if(!empty($errores)){
                    $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                }else{
                    try {
                        $this->model->beginTransaction();

                        $intId = searchConsec("tesorecaudotransferencia","id_recaudo");
                        $request = $this->model->selectIngresoRecaudo($arrData['id_recaudo'],"S","101");

                        if(empty($request)){
                            $request = $this->model->insertComprobanteCab($strFecha,$arrData['concepto'],$arrData['valortotal'],$intId);
                            if($request > 0){
                                $this->model->insertReciboCab($request,$strFecha,$arrData['valortotal'],$strTipoRecaudo,$arrData,$arrBanco,$intId, $isSsf);
                                $this->model->insertReciboDet($requestRecibo,$arrData['tercero'],$strFecha,$arrData['det'],$arrBanco,$strTipoRecaudo, $isSsf);

                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$intId);
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"Error en cabecera de comprobante, inténtelo de nuevo.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Esta liquidación ya se guardó, intente con otro.");
                        }

                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getTraceAsString());
                    }
                }
                
                /* if(checkBlock($_SESSION['cedulausu'],$strFecha)){
                    if(!empty($arrData)){
                        $flag = true;
                        if($strTipoRecaudo == "banco"){
                            if(empty($arrBanco)){
                                $flag = false;
                                $arrResponse = array("status"=>false,"msg"=>"Error en cuenta bancaria");
                            }
                        }
                        if($flag){
                            $intId = searchConsec("tesorecaudotransferencia","id_recaudo");
                            $request = $this->selectIngresoRecaudo($arrData['id_recaudo'],"S","101");
                            if(empty($request)){
                                $request = $this->insertComprobanteCab($strFecha,$arrData['concepto'],$arrData['valortotal'],$intId);
                                if($request > 0){
                                    $requestRecibo = $this->insertReciboCab($request,$strFecha,$arrData['valortotal'],$strTipoRecaudo,$arrData,$arrBanco,$intId, $isSsf);
                                    if($requestRecibo > 0){
                                        $requestDet = $this->insertReciboDet($requestRecibo,$arrData['tercero'],$strFecha,$arrData['det'],$arrBanco,$strTipoRecaudo, $isSsf);
                                        if($requestDet > 0){
                                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$intId);
                                        }else if($requestDet == "comp"){
                                            $arrResponse = array("status"=>false,"msg"=>"Error en detalle de comprobante, inténtelo de nuevo.");
                                        }else if($requestDet == "ptto"){
                                            $arrResponse = array("status"=>false,"msg"=>"Error en presupuesto, inténtelo de nuevo.");
                                        }else if($requestDet == "det"){
                                            $arrResponse = array("status"=>false,"msg"=>"Error en detalle de recibo, inténtelo de nuevo.");
                                        }
                                    }else{
                                        $arrResponse = array("status"=>false,"msg"=>"Error en cabecera de recibo, inténtelo de nuevo.");
                                    }
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"Error en cabecera de comprobante, inténtelo de nuevo.");
                                }
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"Este ingreso ya se ha guardado, intente con otro.");
                            }
                        }
                    } else{
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda.");
                } */
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getBuscar(){
        if(true){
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

                if($strTipo == "bancos"){
                    $request = HelperPaginacion::cuentasBancarias($intPaginas,$intPaginaActual,$strBuscar);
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
        if(true){
            $request = getMediosDePago();
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatos(){
        if(!empty($_SESSION)){
            if($_POST){
                $id = intval($_POST['codigo']);
                $request = $this->model->selectDato($id);
                if(!empty($request)){
                    $cuenta = HelperPaginacion::cuentasBancarias(1,1,$request['ncuentaban'])['data'][0];
                    $request['banco'] = $cuenta;
                    $arrResponse = array(
                        "status"=>true,
                        "data"=>$request,
                        "consecutivos"=>getConsecutivos("tesorecaudotransferencia","id_recaudo"),
                        "medios_pago" => getMediosDePago()
                    );
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("tesorecaudotransferencia ","id_recaudo")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function delDatos(){
        if(true){
            if($_POST){
                $id = intval($_POST['id']);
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
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

}