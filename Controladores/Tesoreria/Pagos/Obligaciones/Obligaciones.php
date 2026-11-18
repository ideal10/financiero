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
                    "redondeoMiles"=>$this->model->selectRedondeoMiles(),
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
                    }

                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        /**
         * Carga el RP (o la entrada de servicio) con su detalle, retenciones automáticas, pagos anteriores y autorizados.
         */
        public function getRp(){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $rp = intval($_POST["rp"]);
                $selectipo = $data["selectipo"] ?? "rp";
                $servicio = $data["servicio"] ?? "";
                $iva = floatval($data["iva"] ?? 0);

                $request = $this->model->selectRp($rp);

                $totalValor = array_sum(array_column($detalle,"saldo"));
                $base = $totalValor - $iva;


                $descuentos = $this->model->selectRetencionesDestino($request["destino_compra"],$base,$iva);
                $totalDescuentos = array_sum(array_column($descuentos,"valor"));

                $embargo = $this->model->selectNotificacionEmbargo($request["tercero"]["cedulanit"]);
                $alertas = [];

                if(!empty($embargo)){
                    $alertas[] = "Observaciones asociadas al tercero: ".$embargo["concepto"];
                }
                if(!empty($this->model->selectComisionesTercero($request["tercero"]["cedulanit"]))){
                    $alertas[] = "El tercero tiene cuentas por legalizar.";
                }

                $request["valor"] = $totalValor;
                $request["letras"] = getValorLetras($totalValor,"PESOS M/CTE");
                $request["base"] = $base;
                $request["descuentos"] = $descuentos;
                $request["total_descuentos"] = $totalDescuentos;
                $request["total_cheque"] = $totalValor - $totalDescuentos;
                $request["sumar_base"] = 0;
                $request["saldo_auto"] = 0;

                echo json_encode(["status"=>true,"data"=>$request,"alertas"=>$alertas],JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /**
         * Calcula porcentaje y valor de la retención seleccionada en la pestaña Retenciones.
         * "manual" = true corresponde al switch "Automático" (el valor se calcula sobre la base o el IVA).
         */
        public function calcularRetencion(){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $data = json_decode(file_get_contents("php://input"),true);
                $ret = $this->model->selectRetencion($data["retencion"]);
                if(empty($ret)){
                    echo json_encode(["status"=>false,"msg"=>"Retención no encontrada."],JSON_UNESCAPED_UNICODE);
                    die();
                }

                $porcentaje = floatval($ret["porcentaje"]);
                $automatico = boolval($data["manual"]);
                $base = floatval($data["base"]);
                $iva = floatval($data["iva"]);
                $vporcentaje = floatval($data["vporcentaje"] ?? 0);
                $variableBase = 0;
                $bloqueado = false;

                if($porcentaje > 0){
                    if($automatico){
                        $variableBase = $ret["iva"] != 1 ? $base : $iva;
                        $vporcentaje = round(($variableBase * $porcentaje) / 100);
                        $bloqueado = true;
                    }else{
                        $bloqueado = $vporcentaje != 0;
                    }
                }
                $vporcentaje = $this->model->selectRedondeoMiles() ? round($vporcentaje,-3) : round($vporcentaje,0);

                echo json_encode([
                    "status"=>true,
                    "nretencion"=>$ret["codigo"]." - ".$ret["nombre"],
                    "porcentaje"=>$porcentaje,
                    "vporcentaje"=>$vporcentaje,
                    "variableBase"=>$variableBase,
                    "bloqueado"=>$bloqueado
                ],JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /**
         * Guarda la obligación (tipo de movimiento 201). La reversión del legado no está migrada.
         */
        public function guardar(){
            if(checkPermiso("w","tesoreria/pagos/terceros/buscar")){
                $data = json_decode(file_get_contents("php://input"),true);

                if($data["tipomovimiento"] != "201"){
                    echo json_encode(["status"=>false,"msg"=>"Solo está disponible el tipo de movimiento 201."],JSON_UNESCAPED_UNICODE);
                    die();
                }

                $arrValidaciones = [
                    "fecha"=>"required",
                    "tercero"=>"required",
                    "detallegreso"=>"required;detalle de la orden",
                    "rp"=>"required;registro"
                ];
                $arrCampos = [
                    "fecha"=>$data["fecha"],
                    "tercero"=>$data["tercero"]["cedulanit"],
                    "detallegreso"=>$data["detallegreso"],
                    "rp"=>$data["rp"]
                ];
                $errores = validator()->validate($arrValidaciones,$arrCampos)->getErrors();
                $errores = is_array($errores) ? $errores : [];

                if($data["medioDePago"] == "-1" || $data["medioDePago"] == ""){
                    $errores["medioDePago"][] = "Seleccione el medio de pago.";
                }
                if(!is_numeric($data["iva"])){
                    $errores["iva"][] = "Digite el valor del IVA (0 si no aplica).";
                }
                if(empty($data["detalle"])){
                    $errores["detalle"][] = "El registro presupuestal no tiene detalle para pagar.";
                }else{
                    foreach ($data["detalle"] as $d) {
                        $debito = $d["cuentaDebito"];
                        if($d["contabiliza"] && ($debito == "" || $debito == "Sin Cuenta")){
                            $errores["detalle"][] = "Falta la cuenta contable del rubro ".$d["dcuentas"].".";
                        }
                    }
                }

                if(!empty($errores)){
                    echo json_encode(["status"=>false,"msg"=>"Por favor, revise los campos obligatorios","errores"=>$errores],JSON_UNESCAPED_UNICODE);
                    die();
                }

                if(!checkBlock($_SESSION['cedulausu'],$data['fecha'])){
                    echo json_encode(["status"=>false,"msg"=>"No es posible guardar, la fecha está bloqueada."],JSON_UNESCAPED_UNICODE);
                    die();
                }

                //Los totales se recalculan en el servidor, no se confía en los enviados por el cliente
                $data["totalc"] = array_sum(array_column($data["detalle"],"dvalores"));
                $data["valor"] = $data["totalc"];
                $data["valoregreso"] = $data["totalc"];
                $data["totaldes"] = array_sum(array_column($data["descuentos"],"ddesvalores"));

                $saldo = $this->model->selectSaldoRp($data["rp"],$data["vigencia"]);
                if($saldo <= 0){
                    echo json_encode(["status"=>false,"msg"=>"No hay saldo en dicho registro."],JSON_UNESCAPED_UNICODE);
                    die();
                }
                if($saldo < $data["valor"]){
                    echo json_encode(["status"=>false,"msg"=>"La orden de pago excede el saldo del RP."],JSON_UNESCAPED_UNICODE);
                    die();
                }
                $data["saldorp"] = $saldo;

                try{
                    $this->model->beginTransaction();
                    $id = $this->model->insertDatos($data);
                    $this->model->commit();

                    insertAuditoria("teso_auditoria","teso_funciones_id",$this->model->selectFuncionAuditoria(),"Crear",$id);
                    $arrResponse = ["status"=>true,"msg"=>"Datos guardados.","id"=>$id];
                }catch(\Throwable $th){
                    $this->model->rollback();
                    error_log("Error al guardar obligación: ".$th->getMessage()."\nTrace: ".$th->getTraceAsString());
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo."];
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
