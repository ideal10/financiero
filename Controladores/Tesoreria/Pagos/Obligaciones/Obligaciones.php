<?php
    class Obligaciones extends Controllers{

        public function __construct(){
            session_start();

            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        

        public function crear(){
            if(checkPermiso("w","tesoreria/pagos/terceros/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/obligaciones/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/obligaciones/buscar"],
                ];
                $data['titulo_pagina'] = "Obligaciones";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Pagos/obligaciones.js";
                $this->view->getView($this,"obligaciones-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        /**
         * Catálogos y valores por defecto del formulario (tipos de movimiento, retenciones, cuenta por pagar, etc.).
         */
        public function getDatosIniciales(){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                echo json_encode([
                    "status"=>true,
                    "tiposMovimiento"=>$this->model->selectTiposMovimiento($_SESSION['cedulausu']),
                    "retenciones"=>$this->model->selectRetenciones(),
                    "cuentapagar"=>$this->model->selectCuentaPagar(),
                    "idcomp"=>$this->model->selectConsecutivoOrden(),
                    "vigencia"=>date("Y"),
                    "fecha"=>date("Y-m-d")
                ],JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = intval($_POST['codigo']);
                    $strCodigoCdp = intval($_POST['codigo_cdp']);
                    $strTercero = strtoupper(replaceChar(strClean($_POST['tercero'])));
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));

                    if($strTipo == "buscar"){
                        $request = $this->model->selectDatos(
                            [
                                "paginas"=>$intPaginas,
                                "pagina"=>$intPaginaNow,
                                "fecha_inicial"=>$strFechaInicial,
                                "fecha_final"=>$strFechaFinal,
                                "codigo"=>$strCodigo,
                                "tercero"=>$strTercero,
                                "buscar"=>$strBuscar
                            ]
                        );
                    }else if($strTipo == "rps"){
                        $filtros["consvigencia"] = $strCodigo;
                        $filtros["cdp"] = $strCodigoCdp;
                        $request = $this->model->selectRps($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                    }else if($strTipo == "terceros"){
                        $request = HelperPaginacion::terceros($intPaginas,$intPaginaNow, $strBuscar);
                    }else if($strTipo == "cuentas_contables"){
                        $request = HelperPaginacion::cuentasContables($intPaginas,$intPaginaNow, $strBuscar);
                    }

                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getRp(){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $rp = intval($_POST["rp"]);
                $iva = floatval($data["iva"] ?? 0);

                $request = $this->model->selectRp($rp);

                $totalValor = array_sum(array_column($request["detalle"],"saldo"));
                $base = $totalValor - $iva;


                $descuentos = $this->model->selectRetencionesDestino($request["destino_compra"],$base,$iva);
                $totalDescuentos = array_sum(array_column($descuentos,"valor"));

                $alertas = $this->getAlertas($request["tercero"]["cedulanit"]);

                $request["valor"] = $totalValor;
                $request["base"] = $base;
                $request["descuentos"] = $descuentos;

                echo json_encode(["status"=>true,"data"=>$request,"alertas"=>$alertas],JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getAlertas($tercero =""){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $cedula = $tercero == "" ? strClean($_POST["tercero"]) : $tercero;
                $embargo = $this->model->selectNotificacionEmbargo($cedula);
                $alertas = [];

                if(!empty($embargo)){
                    $alertas[] = "Observaciones asociadas al tercero: ".$embargo["concepto"];
                }
                if(!empty($this->model->selectComisionesTercero($cedula))){
                    $alertas[] = "El tercero tiene cuentas por legalizar.";
                }


                if($tercero == ""){
                    echo json_encode($alertas,JSON_UNESCAPED_UNICODE);
                }else{
                    return $alertas;
                }
            }

            die();
        }

        public function guardar(){
            if(checkPermiso("w","tesoreria/pagos/terceros/buscar")){
                $data = json_decode(file_get_contents("php://input"),true);
                $data["vigencia"] = explode("-",$data["fecha"])[0];

                $arrValidaciones = [
                    "fecha"=>"required",
                    "tercero"=>"required",
                    "detalle"=>"required|array;orden de pago",
                    "objeto_orden"=>"required;detalle orden",
                    "medio_pago"=>"required;medio de pago",
                    "rp"=>"required;RP"
                ];

                $arrCampos = [
                    "fecha"=>$data["fecha"],
                    "tercero"=>$data["tercero"]["cedulanit"],
                    "detalle"=>$data["detalle"],
                    "objeto_orden"=>$data["objeto_orden"],
                    "rp"=>$data["rp"],
                    "medio_pago"=>$data["medio_pago"]
                ];

                if($data["iva"] > 0){
                    $arrValidaciones["iva_cuenta_descontable"] = "required;Cuenta IVA descontable";
                    $arrValidaciones["iva_descontable"] = "required;IVA descontable";
                    $arrCampos["iva_descontable"] = $data["iva_descontable"];
                    $arrCampos["iva_cuenta_descontable"] = $data["iva_cuenta_descontable"];
                }

                $errores = validator()->validate($arrValidaciones,$arrCampos)->getErrors();
                $errores = is_array($errores) ? $errores : [];

                $this->model->setRp($data["rp"]);
                $this->model->selectPagosAnteriores();
                $pagosAnteriores = $this->model->getPagosAnteriores();

                foreach ($data["detalle"] as &$r) {
                    $cuentaDestino = $r["cuenta_destino"];
                    $debito = $cuentaDestino["cuenta_debito"];
                    $credito = $cuentaDestino["cuenta_credito"];

                    $llaveDestino = $r["cuenta"]["codigo"].
                    $r["fuente"]["codigo"].
                    $r["producto_servicio"]["codigo"].
                    $r["indicador"]["codigo"].
                    $r["vigencia_gasto"]["codigo"].
                    $r["medio_pago"].
                    $r["dependencia"]["codigo"].
                    $r["bpim"]["codigo"].
                    $r["detalle_sectorial"]["codigo"];

                    $pagoAnterior = $pagosAnteriores[$llaveDestino];

                    $saldo = HelperPresupuesto::getSaldoRp([
                        "rp"=>$data["rp"],
                        "vigencia"=>$data["vigencia"],
                        "cuenta"=>$r["cuenta"]["codigo"],
                        "fuente"=>$r["fuente"]["codigo"],
                        "indicador"=>$r["indicador"]["codigo"],
                        "bpim"=>$r["bpim"]["codigo"],
                        "vigencia_gasto"=>$r["vigencia_gasto"]["codigo"],
                        "dependencia"=>$r["dependencia"]["codigo"],
                        "meta"=>$r["meta"]["codigo"],
                        "medio_pago"=>$r["medio_pago"],
                        "detalle_sectorial"=>$r["detalle_sectorial"]["codigo"],
                        "producto_servicio"=>$r["producto_servicio"]["codigo"]
                    ]);

                    $saldo = $saldo-$pagoAnterior;  

                    if($r["saldo"] > $saldo){
                        $errores["detalle"][1] = "Algunos valores de los rubros son mayores a su saldo.";
                        $r["errores"]["saldo"][] = "El valor debe ser menor o igual a ".formatNum($saldo);
                    }

                    if($cuentaDestino["contabiliza"]){
                        if($debito == "" || $credito == ""){
                            $errores["detalle"][0] = "Algunos rubros están sin cuentas contables.";
                        }

                        if($debito == ""){
                            $r["errores"]["debito"][] = "La cuenta débito está vacía";
                        }

                        if($credito == ""){
                            $r["errores"]["credito"][] = "La cuenta crédito está vacía";
                        }
                    }
                }

                
                if(!empty($errores)){
                    $errores["orden_pago"] = $data["detalle"];
                    $this->response(["status"=>false,"msg"=>"Por favor, revise los campos obligatorios","errores"=>$errores]);
                }

                if(!checkBlock($_SESSION['cedulausu'],$data['fecha'])){
                    $this->response(["status"=>false,"msg"=>"No es posible guardar, la fecha está bloqueada."]);
                }

                $totalDescuentos= array_sum(array_column($data["descuentos"],"valor"));
                $totalOrden = array_sum(array_column($data["detalle"],"saldo"));
                $totalPago = $totalOrden-$totalDescuentos;

                $data["total_descuentos"] = $totalDescuentos;
                $data["total_orden"] = $totalOrden;
                $data["total_pago"] = $totalPago;

                dep($data);exit;

                try{

                    $this->model->beginTransaction();
                    $id = $this->model->insertDatos($data);
                    $this->model->commit();

                    $arrResponse = ["status"=>true,"msg"=>"Datos guardados.","id"=>$id];
                }catch(\Throwable $th){
                    $this->model->rollback();
                    error_log("Error al guardar obligación: ".$th->getMessage()."\nTrace: ".$th->getTraceAsString());
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo."];
                }

                $this->response($arrResponse);
            }
            die();
        }
    }
?>
