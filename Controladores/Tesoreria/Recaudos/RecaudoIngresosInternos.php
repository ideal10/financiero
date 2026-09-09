<?php
class RecaudoIngresosInternos extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(checkPermiso("r","tesoreria/recaudos/transferencia/buscar")){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/recaudos/ingresos-internos/crear"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/ingresos-internos/buscar"],
            ];

            $data['titulo_pagina'] = "Recaudo de ingresos internos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudo_ingresos_internos.js";
            $this->view->getView($this,"Tesoreria/Recaudos/recaudo-ingresos-internos-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function crear(){
        if(checkPermiso("w","tesoreria/recaudos/transferencia/buscar")){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/ingresos-internos/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo de ingresos internos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudo_ingresos_internos.js";

            $this->view->getView($this,"Tesoreria/Recaudos/recaudo-ingresos-internos-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(checkPermiso("r","tesoreria/recaudos/transferencia/buscar")){
            $intId = $params;
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/tesoreria/recaudos/ingresos-internos/crear"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/ingresos-internos/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/recaudos/ingresos-internos/ver/$intId"],
                "pdf" => ["mostrar"=>true,"funcion"=>"pdf()"],
                "anular" => ["mostrar"=>true,"funcion"=>"del($intId)"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Recaudo de ingresos internos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudo_ingresos_internos.js";
            $this->view->getView($this,"Tesoreria/Recaudos/recaudo-ingresos-internos-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function pdf($params){
        if(checkPermiso("r","tesoreria/recaudos/transferencia/buscar")){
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
        if(checkPermiso("w","tesoreria/recaudos/transferencia/buscar")){
            $data = json_decode(file_get_contents("php://input"),true);
            if(!empty($data)){
                if(checkBlock($_SESSION['cedulausu'],$data["fecha"])){

                    $arrValid = [
                        "liquidacion"=>$data["liquidacion"]['id_recaudo'],
                        "fecha"=>$data["fecha"],
                    ];
    
                    $arrFields = [
                        "liquidacion"=>"required",
                        "fecha"=>"required",
                    ];
    
                    if($data["forma"] == "banco"){
                        $arrValid["cuenta"] = $data["banco"]["cuenta"];
                        $arrFields["cuenta"] = "required";
                    }else{
                        $arrValid["caja"] = $data["caja"]["cuenta"];
                        $arrFields["caja"] = "required";
                    }
    
                    $errores = validator()->validate($arrFields, $arrValid)->getErrors();
                    if(!empty($errores)){
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                    }else{
                        try {
                            $this->model->beginTransaction();
                            $consecutivo = $data["consecutivo"];
                            if($consecutivo == ""){
                                $request = $this->model->selectIngresoRecaudo($data["liquidacion"]['id_recaudo'],"S","101");
                                if(empty($request)){
                                    $intId = searchConsec("tesosinreciboscaja","id_recibos");
    
                                    $request = $this->model->insertComprobanteCab(
                                        $data["fecha"],
                                        $data['liquidacion']["concepto"],
                                        $data["liquidacion"]['valortotal'],
                                        $intId
                                    );
    
                                    $isSSF = $data["liquidacion"]['medio_pago'] == 1 ? true : false;
                                    $banco = $data["forma"] == "banco" ? $data["banco"] : $data["caja"];
    
                                    $requestRecibo = $this->model->insertReciboCab(
                                        $request,
                                        $data["fecha"],
                                        $data["liquidacion"]['valortotal'],
                                        $data["forma"],
                                        $data["liquidacion"]['id_recaudo'],
                                        $banco,
                                        $data["liquidacion"]['medio_pago'], 
                                        $isSSF
                                    );
    
                                    $this->model->insertReciboDet(
                                        $requestRecibo,
                                        $data['tercero']["cedulanit"],
                                        $data["fecha"],
                                        $data['liquidacion']["detalle"],
                                        $banco,
                                        $data["forma"], 
                                        $isSSF
                                    );
    
                                    $this->model->updateRecaudo($data["liquidacion"]['id_recaudo']);
    
                                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados.","id"=>$intId);
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"Esta liquidación ya se guardó, intente con otro.");
                                }
                            }else{
                                $this->model->updateDatos($data);
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados.");
                            }
    
                            $this->model->commit();
                        } catch (Exception $e) {
                            $this->model->rollback();
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getTraceAsString());
                        }
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"No es posible guardar, la fecha está bloqueada.");
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getBuscar(){
        if(checkPermiso("r","tesoreria/recaudos/transferencia/buscar")){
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
                }else if($strTipo == "medios_pago"){
                    $request = HelperPaginacion::mediosDePago($intPaginas,$intPaginaActual,$strBuscar);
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
        if(checkPermiso("r","tesoreria/recaudos/transferencia/buscar")){
            $request = HelperTesoreria::getCuentaCaja();
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatos(){
        if(checkPermiso("r","tesoreria/recaudos/transferencia/buscar")){
            if($_POST){
                $id = intval($_POST['codigo']);
                $request = $this->model->selectDato($id);
                if(!empty($request)){
                    $cuenta = HelperPaginacion::cuentasBancarias(1,1,$request['ncuentaban'])['data'][0];
                    $request['banco'] = $cuenta;

                    $obj = [
                        "consecutivo"=>$request["id_recibos"],
                        "fecha"=>$request["fecha"],
                        "forma"=>$request["recaudado"],
                        "banco"=>$cuenta,
                        "tercero"=>[ "cedulanit"=> $request["tercero"], "nombre"=> $request["nombre"]],
                        "caja"=>HelperTesoreria::getCuentaCaja(),
                        "estado"=>$request["estado"],
                        "liquidacion"=>[
                            "medio_pago"=>$request["medio_pago"],
                            "codigo"=>$request["id_recaudo"],
                            "id_recaudo"=>$request["id_recaudo"],
                            "valortotal"=>$request["valor"],
                            "nombre"=>$request["nombre"],
                            "tercero"=>$request["tercero"],
                            "concepto"=>$request["concepto"],
                            "detalle"=>$request["detalle"],
                            "presupuesto"=>$request["presupuesto"],
                        ]
                    ];
                    
                    $arrResponse = array(
                        "status"=>true,
                        "data"=>$obj,
                        "consecutivos"=>getConsecutivos("tesosinreciboscaja","id_recibos"),
                    );
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("tesosinreciboscaja ","id_recibos")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function delDatos(){
        if(checkPermiso("d","tesoreria/recaudos/transferencia/buscar")){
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