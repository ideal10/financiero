<?php
namespace App\Http\Controllers\Tesoreria\Pagos\Obligaciones;

use App\Http\Controllers\Controller;
use ExcelExportService;
use HelperPaginacion;
use HelperPresupuesto;
use HelperVarios;

    class ObligacionesController extends Controller{

        public function __construct(){
            session_start();

            parent::__construct();
            $this->middleware('menu:tesoreria/pagos/obligaciones/buscar');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        

        public function crear(){
            if(checkPermiso("w","tesoreria/pagos/obligaciones/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/obligaciones/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/obligaciones/crear"],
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

        public function buscar(){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/obligaciones/buscar"),"url"=>URL."/tesoreria/pagos/obligaciones/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/obligaciones/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                ];
                $data['titulo_pagina'] = "Obligaciones";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Pagos/obligaciones.js";
                $this->view->getView($this,"obligaciones-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver(string $id = ''){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                $arrParams = explode(",", (string) $id);
                $intId = intval($arrParams[0] ?? 0);
                $orden = $intId > 0 ? $this->model->selectOrden($intId) : [];

                if(empty($orden)){
                    $ultimoId = $this->model->selectUltimoConsecutivo();
                    if($ultimoId > 0 && $ultimoId !== $intId){
                        header("location: ".URL."/tesoreria/pagos/obligaciones/ver/".$ultimoId);
                        die();
                    }
                }

                $esActivo = !empty($orden) && $orden["estado"] == "S";

                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/obligaciones/buscar"),"url"=>URL."/tesoreria/pagos/obligaciones/crear"],
                    "guardar" => ["mostrar"=>$esActivo && checkPermiso("u","tesoreria/pagos/obligaciones/buscar"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/obligaciones/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/obligaciones/ver/$intId"],
                    "pdf" => ["mostrar"=>!empty($orden),"funcion"=>"pdf($intId)"],
                    "anular" => ["mostrar"=>$esActivo && checkPermiso("d","tesoreria/pagos/obligaciones/buscar"),"funcion"=>"del($intId)"],
                ];
                $data['titulo_pagina'] = "Obligaciones";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $intId;
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Pagos/obligaciones.js";
                $this->view->getView($this,"obligaciones-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatos(){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                if($_POST){
                    $intId = intval($_POST["codigo"] ?? 0);
                    $request = $this->model->selectObligacionCompleta($intId);

                    if(!empty($request)){
                        $arrResponse = [
                            "status" => true,
                            "data" => $request,
                            "retenciones" => $this->model->selectRetenciones(),
                            "redondeoMiles" => strtoupper((string) (configBasica()["redondeo_miles"] ?? "")) === "S",
                            "alertas" => $this->getAlertas($request["tercero"]["cedulanit"]),
                            "consecutivos" => $this->model->selectConsecutivos(),
                        ];
                    }else{
                        $arrResponse = [
                            "status" => false,
                            "consecutivo" => $this->model->selectUltimoConsecutivo(),
                        ];
                    }

                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        /**
         * Catálogos y valores por defecto del formulario (tipos de movimiento, retenciones, cuenta por pagar, etc.).
         */
        public function getDatosIniciales(){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                echo json_encode([
                    "status"=>true,
                    "retenciones"=>$this->model->selectRetenciones(),
                    "redondeoMiles"=>strtoupper((string) (configBasica()["redondeo_miles"] ?? "")) === "S",
                    "vigencia"=>date("Y"),
                    "fecha"=>date("Y-m-d")
                ],JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                if($_POST){
                    $intPaginas = isset($_POST['paginas']) && $_POST['paginas'] !== "" ? intval($_POST['paginas']) : 0;
                    $intPaginaNow = max(1, intval($_POST['pagina'] ?? 1));
                    $strFechaInicial = trim(strClean($_POST['fecha_inicial'] ?? ""));
                    $strFechaFinal = trim(strClean($_POST['fecha_final'] ?? ""));
                    $strCodigo = intval($_POST['codigo'] ?? 0);
                    $strCodigoCdp = intval($_POST['codigo_cdp'] ?? 0);
                    $strRp = trim(strClean($_POST['rp'] ?? ""));
                    $strEstado = strtoupper(trim(strClean($_POST['estado'] ?? "")));
                    $strTercero = trim(strClean($_POST['tercero'] ?? ""));
                    $strBuscar = trim(strClean($_POST['buscar'] ?? ""));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'] ?? "")));

                    if($strTipo == "buscar"){
                        $request = $this->model->selectDatos(
                            [
                                "paginas"=>$intPaginas,
                                "pagina"=>$intPaginaNow,
                                "fecha_inicial"=>$strFechaInicial,
                                "fecha_final"=>$strFechaFinal,
                                "rp"=>$strRp,
                                "tercero"=>$strTercero,
                                "buscar"=>$strBuscar,
                                "estado"=>$strEstado
                            ]
                        );
                    }else if($strTipo == "rps"){
                        $filtros["consvigencia"] = $strCodigo;
                        $filtros["cdp"] = $strCodigoCdp;
                        $request = $this->model->selectRps($intPaginas,$intPaginaNow,replaceChar($strBuscar),$filtros);
                    }else if($strTipo == "terceros"){
                        $request = HelperPaginacion::terceros($intPaginas,$intPaginaNow, replaceChar($strBuscar));
                    }else if($strTipo == "cuentas_contables"){
                        $request = HelperPaginacion::cuentasContables($intPaginas,$intPaginaNow, replaceChar($strBuscar));
                    }

                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getRp(){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                $rp = intval($_POST["rp"] ?? 0);
                $excluirOrdenId = intval($_POST["id_orden"] ?? 0);
                $iva = floatval($_POST["iva"] ?? 0);

                if($rp <= 0){
                    echo json_encode(["status"=>false,"msg"=>"Debe ingresar un número de RP válido."],JSON_UNESCAPED_UNICODE);
                    die();
                }

                $request = $this->model->selectRp($rp, $excluirOrdenId);

                if(isset($request["error"])){
                    echo json_encode(["status"=>false,"msg"=>$request["error"]],JSON_UNESCAPED_UNICODE);
                    die();
                }

                $totalValor = round(array_sum(array_column($request["detalle"],"saldo")), 2);
                if($totalValor <= 0){
                    echo json_encode(["status"=>false,"msg"=>"El RP #{$rp} no tiene saldo disponible."],JSON_UNESCAPED_UNICODE);
                    die();
                }

                $base = $totalValor - $iva;
                $descuentos = $this->model->selectRetencionesDestino($request["destino_compra"],$base,$iva);
                $alertas = $this->getAlertas($request["tercero"]["cedulanit"]);

                $request["saldo_rp"] = $totalValor;
                $request["base"] = $base;
                $request["descuentos"] = $descuentos;

                echo json_encode(["status"=>true,"data"=>$request,"alertas"=>$alertas],JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getAlertas($tercero =""){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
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
            $data = json_decode(file_get_contents("php://input"),true);
            $idOrden = intval($data["consecutivo"] ?? 0);
            $esEdicion = $idOrden > 0;
            $permisoRequerido = $esEdicion ? "u" : "w";

            if(!checkBlock($_SESSION['cedulausu'], $data["fecha"])){
                $this->response(["status"=>false,"msg"=>"No es posible actualizar, la fecha de la obligación está bloqueada."]);
            }

            if(checkPermiso($permisoRequerido,"tesoreria/pagos/obligaciones/buscar")){
                $ordenActual = [];
                if($esEdicion){
                    $ordenActual = $this->model->selectOrden($idOrden);
                    if(empty($ordenActual)){
                        $this->response(["status"=>false,"msg"=>"No existe la obligación."]);
                    }
                    if($ordenActual["estado"] !== "S"){
                        $this->response(["status"=>false,"msg"=>"No es posible actualizar, la obligación no está en estado activo."]);
                    }
                    if($this->model->tieneEgresos($idOrden)){
                        $this->response(["status"=>false,"msg"=>"No es posible actualizar la obligación porque ya tiene egresos asociados."]);
                    }
                    if(strval($data["rp"] ?? "") !== strval($ordenActual["id_rp"])){
                        $this->response(["status"=>false,"msg"=>"No es posible cambiar el RP al editar una obligación."]);
                    }
                    $data["rp"] = $ordenActual["id_rp"];
                }

                

                $data["vigencia"] = !empty($data["fecha"]) ? explode("-",$data["fecha"])[0] : date("Y");

                $arrValidaciones = [
                    "fecha"=>"required",
                    "tercero"=>"required",
                    "detalle"=>"required|array;orden de pago",
                    "objeto_orden"=>"required;detalle orden",
                    "medio_pago"=>"required;medio de pago",
                    "rp"=>"required;RP"
                ];

                $arrCampos = [
                    "fecha"=>$data["fecha"] ?? "",
                    "tercero"=>$data["tercero"]["cedulanit"] ?? "",
                    "detalle"=>$data["detalle"] ?? [],
                    "objeto_orden"=>$data["objeto_orden"] ?? "",
                    "rp"=>$data["rp"] ?? "",
                    "medio_pago"=>$data["medio_pago"] ?? ""
                ];

                if(floatval($data["iva"] ?? 0) > 0 && ($data["iva_descontable"] ?? "1") == "2"){
                    $arrValidaciones["iva_cuenta_descontable"] = "required;Cuenta IVA descontable";
                    $arrValidaciones["iva_descontable"] = "required;IVA descontable";
                    $arrCampos["iva_descontable"] = $data["iva_descontable"];
                    $arrCampos["iva_cuenta_descontable"] = $data["iva_cuenta_descontable"];
                }

                $errores = validator()->validate($arrValidaciones,$arrCampos)->getErrors();
                $errores = is_array($errores) ? $errores : [];

                if(!empty($data["fecha"]) && (!$esEdicion || HelperVarios::compararFechas($data["fecha"], $ordenActual["fecha"], "!="))){
                    $idReferencia = $esEdicion ? $idOrden : searchConsec("tesoordenpago", "id_orden");
                    $adyacentes = $this->model->selectFechasAdyacentes($idReferencia);

                    if(!empty($adyacentes["anterior"]) && HelperVarios::compararFechas($data["fecha"], $adyacentes["anterior"]["fecha"], "<")){
                        $fechaAntFmt = HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$adyacentes["anterior"]["fecha"]]);
                        $errores["fecha"][] = "La fecha no puede ser menor a la de la obligación anterior (#{$adyacentes['anterior']['id_orden']} - {$fechaAntFmt}).";
                    }

                    if(!empty($adyacentes["siguiente"]) && HelperVarios::compararFechas($data["fecha"], $adyacentes["siguiente"]["fecha"], ">")){
                        $fechaSigFmt = HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$adyacentes["siguiente"]["fecha"]]);
                        $errores["fecha"][] = "La fecha no puede ser mayor a la de la obligación siguiente (#{$adyacentes['siguiente']['id_orden']} - {$fechaSigFmt}).";
                    }
                }

                if(($data["iva"] === "" || $data["iva"] < 0) && empty($data["anticipo"])){
                    $errores["iva"][] = "El valor debe ser igual o mayor a cero";
                }

                $data["iva"] = doubleval($data["iva"] ?? 0);

                $this->model->setRp($data["rp"]);
                $pagosAnterioresDb = $this->model->selectPagosAnteriores($idOrden, $data["vigencia"]);
                $pagosAnteriores = $this->model->getPagosAnteriores();

                $totalRubrosOrden = 0.0;
                foreach ($data["detalle"] as &$r) {
                    $r["errores"] = [
                        "debito" => [],
                        "credito" => [],
                        "saldo" => [],
                    ];

                    $cuentaDestino = $r["cuenta_destino"];
                    $debito = $cuentaDestino["debito_seleccionada"];
                    $credito = $cuentaDestino["credito_seleccionada"];

                    $llaveDestino = $r["cuenta"]["codigo"].
                    $r["fuente"]["codigo"].
                    $r["producto_servicio"]["codigo"].
                    $r["indicador"]["codigo"].
                    $r["vigencia_gasto"]["codigo"].
                    $r["medio_pago"].
                    $r["dependencia"]["codigo"].
                    $r["bpim"]["codigo"].
                    $r["detalle_sectorial"]["codigo"];

                    $pagoAnterior = $pagosAnteriores[$llaveDestino] ?? 0;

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

                    $saldoDisponible = round(floatval($saldo) - floatval($pagoAnterior), 2);
                    $valorDigitado = round(floatval($r["saldo"] ?? 0), 2);

                    $r["saldo_actual"] = $saldoDisponible;
                    $r["saldo_actual_formato"] = formatNum($saldoDisponible, 2);
                    $totalRubrosOrden += $valorDigitado;

                    $esUnicoRubro = count($data["detalle"]) === 1;
                    if($valorDigitado < 0){
                        $errores["detalle"][1] = "Algunos valores de los rubros no son válidos.";
                        $r["errores"]["saldo"][] = "El valor no puede ser menor a cero.";
                    }else if($esUnicoRubro && $valorDigitado <= 0){
                        $errores["detalle"][1] = "Algunos valores de los rubros no son válidos.";
                        $r["errores"]["saldo"][] = "El valor debe ser mayor a cero.";
                    }else if($valorDigitado > $saldoDisponible){
                        $errores["detalle"][1] = "Algunos valores de los rubros son mayores a su saldo.";
                        $r["errores"]["saldo"][] = "El valor debe ser menor o igual al saldo actual (".formatNum($saldoDisponible, 2).").";
                    }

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
                unset($r);

                if(!empty($data["detalle"]) && round($totalRubrosOrden, 2) <= 0){
                    $errores["detalle"][2] = "El valor total de la orden de pago debe ser mayor a cero.";
                }

                $validacionPagosAnteriores = $this->model->validarPagosAnteriores(
                    $data["pagos_anteriores"] ?? [],
                    $pagosAnterioresDb,
                    !empty($data["anticipo"]),
                    $idOrden
                );
                $data["pagos_anteriores"] = $validacionPagosAnteriores["pagos_anteriores"];

                if(!$validacionPagosAnteriores["valido"]){
                    $errores["pagos_anteriores"] = $validacionPagosAnteriores["errores_generales"];
                }

                if(!empty($errores)){
                    $errores["orden_pago"] = $data["detalle"];
                    $errores["pagos_anteriores_detalle"] = $data["pagos_anteriores"];
                    $msgError = !empty($errores["fecha"]) ? $errores["fecha"][0] : "Por favor, revise los campos obligatorios";
                    $this->response(["status"=>false,"msg"=>$msgError,"errores"=>$errores]);
                }

                if(!checkBlock($_SESSION['cedulausu'],$data['fecha'])){
                    $msgBloqueo = $esEdicion
                        ? "No es posible actualizar, la fecha está bloqueada."
                        : "No es posible guardar, la fecha está bloqueada.";
                    $this->response(["status"=>false,"msg"=>$msgBloqueo]);
                }

                $totalDescuentos= array_sum(array_column($data["descuentos"],"valor"));
                $totalOrden = array_sum(array_column($data["detalle"],"saldo"));
                $totalPago = $totalOrden-$totalDescuentos;

                $data["total_descuentos"] = $totalDescuentos;
                $data["total_orden"] = $totalOrden;
                $data["total_pago"] = $totalPago;

                try{
                    $this->model->beginTransaction();
                    if($esEdicion){
                        $id = $this->model->updateDatos($idOrden, $data, (string) $_SESSION['cedulausu']);
                        $infoAuditoria = $this->buildAuditoriaInfo(intval($id), $data);
                        HelperVarios::auditoria($id, "editar", "", $infoAuditoria);
                        $this->model->commit();
                        $arrResponse = ["status"=>true,"msg"=>"Datos actualizados.","id"=>$id];
                    }else{
                        $id = $this->model->insertDatos($data, (string) $_SESSION['cedulausu']);
                        $infoAuditoria = $this->buildAuditoriaInfo(intval($id), $data);
                        HelperVarios::auditoria($id, "crear", "", $infoAuditoria);
                        $this->model->commit();
                        $arrResponse = ["status"=>true,"msg"=>"Datos guardados.","id"=>$id];
                    }
                }catch(\App\Accounting\Voucher\InvalidVoucherWrite $e){
                    $this->model->rollback();
                    $arrResponse = ["status"=>false,"msg"=>"No se guardó la obligación: ".$e->getMessage()];
                }catch(\Throwable $th){
                    $this->model->rollback();
                    error_log("Error al guardar obligación: ".$th->getMessage()."\nTrace: ".$th->getTraceAsString());
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo."];
                }

                $this->response($arrResponse);
            }
            die();
        }

        public function delDatos(){
            if(checkPermiso("d","tesoreria/pagos/obligaciones/buscar")){
                $id = intval($_POST["id"] ?? 0);
                if($id <= 0){
                    $this->response(["status"=>false,"msg"=>"Identificador no válido."]);
                }

                $orden = $this->model->selectOrden($id);
                if(empty($orden)){
                    $this->response(["status"=>false,"msg"=>"No existe la obligación."]);
                }

                if($orden["estado"] !== "S"){
                    $this->response(["status"=>false,"msg"=>"Solo se pueden anular obligaciones en estado activo."]);
                }

                if(!checkBlock($_SESSION['cedulausu'], $orden['fecha'])){
                    $this->response(["status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada."]);
                }

                try{
                    $datosAuditoria = $this->model->selectObligacionCompleta($id);
                    $this->model->beginTransaction();
                    $request = $this->model->anularOrden($id, (string) $_SESSION['cedulausu']);
                    if(!$request){
                        $this->model->rollback();
                        $this->response(["status"=>false,"msg"=>"No se ha podido anular, intente de nuevo."]);
                    }
                    $infoAuditoria = $this->buildAuditoriaInfo($id, $datosAuditoria);
                    HelperVarios::auditoria($id, "anular", "", $infoAuditoria);
                    $this->model->commit();
                    $this->response(["status"=>true,"msg"=>"Se anuló correctamente."]);
                }catch(\App\Accounting\Voucher\InvalidVoucherWrite $e){
                    $this->model->rollback();
                    $this->response(["status"=>false,"msg"=>"No se anuló la obligación: ".$e->getMessage()]);
                }catch(\Throwable $th){
                    $this->model->rollback();
                    error_log("Error al anular obligación: ".$th->getMessage()."\nTrace: ".$th->getTraceAsString());
                    $this->response(["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo."]);
                }
            }
            die();
        }

        private function buildAuditoriaInfo(int $id, array $datos): array{
            $limpiar = fn($texto) => str_replace("|", "-", trim((string) ($texto ?? "")));

            $medioPagoMap = ["1" => "CSF", "2" => "SSF"];
            $medioPago = $medioPagoMap[(string) ($datos["medio_pago"] ?? "")] ?? (string) ($datos["medio_pago"] ?? "");
            $fechaFormato = !empty($datos["fecha"])
                ? HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $datos["fecha"]])
                : "";

            $detalle = $datos["detalle"] ?? [];
            $descuentos = $datos["descuentos"] ?? [];
            $pagosAnteriores = $datos["pagos_anteriores"] ?? [];

            $totalOrden = isset($datos["total_orden"])
                ? floatval($datos["total_orden"])
                : array_sum(array_map(fn($r) => floatval($r["saldo"] ?? 0), $detalle));
            $totalDescuentos = isset($datos["total_descuentos"])
                ? floatval($datos["total_descuentos"])
                : array_sum(array_map(fn($d) => floatval($d["valor"] ?? 0), $descuentos));
            $totalPago = isset($datos["total_pago"])
                ? floatval($datos["total_pago"])
                : ($totalOrden - $totalDescuentos);
            $iva = floatval($datos["iva"] ?? 0);

            $terceroDoc = $limpiar($datos["tercero"]["cedulanit"] ?? "");
            $terceroNom = $limpiar($datos["tercero"]["nombre"] ?? "");

            $cabecera = [
                "Consecutivo|" . $id,
                "Fecha|" . $fechaFormato,
                "Vigencia|" . $limpiar($datos["vigencia"] ?? ""),
                "Registro Presupuestal (RP)|" . $limpiar($datos["rp"] ?? ""),
                "CDP|" . $limpiar($datos["cdp"] ?? ""),
                "Medio de pago|" . $limpiar($medioPago),
                "Anticipo|" . (!empty($datos["anticipo"]) ? "Sí" : "No"),
                "Comisión|" . (!empty($datos["comision"]) ? "Sí" : "No"),
                "Tercero|" . trim("$terceroDoc - $terceroNom", " -"),
                "Objeto RP|" . $limpiar($datos["objeto"] ?? ""),
                "Detalle orden|" . $limpiar($datos["objeto_orden"] ?? ""),
                "Valor RP|" . formatNum(floatval($datos["valor_rp"] ?? 0), 2),
                "Saldo RP|" . formatNum(floatval($datos["saldo_rp"] ?? 0), 2),
                "Pago vig. anterior|" . formatNum(floatval($datos["pagos_vigencia"] ?? 0), 2),
                "Base|" . formatNum(floatval($datos["total_base"] ?? ($datos["base"] ?? 0)), 2),
                "IVA|" . formatNum($iva, 2),
            ];

            if($iva > 0){
                $ivaDescTexto = (string) ($datos["iva_descontable"] ?? "1") === "2" ? "Sí aplica" : "No aplica";
                $cabecera[] = "IVA descontable|" . $ivaDescTexto;
                $cabecera[] = "Cuenta IVA descontable|" . $limpiar($datos["iva_cuenta_descontable"] ?? "");
            }

            $cabecera[] = "Total orden|" . formatNum($totalOrden, 2);
            $cabecera[] = "Total retenciones|" . formatNum($totalDescuentos, 2);
            $cabecera[] = "Valor a pagar|" . formatNum($totalPago, 2);

            $contenido = [];

            // Orden de pago + Contabilidad por rubro
            foreach($detalle as $r){
                $valorRubro = floatval($r["saldo"] ?? 0);
                if($valorRubro <= 0){
                    continue;
                }
                $codigoRubro = $limpiar($r["codigo"] ?? ($r["cuenta"]["codigo"] ?? ""));
                $descCuenta = $limpiar(($r["cuenta"]["codigo"] ?? "") . " - " . ($r["cuenta"]["nombre"] ?? ""));
                $fuente = $limpiar($r["fuente"]["codigo"] ?? "");
                $debito = $limpiar($r["cuenta_destino"]["debito_seleccionada"] ?? "");
                $credito = $limpiar($r["cuenta_destino"]["credito_seleccionada"] ?? "");

                $contenido[] = "Orden de pago / Contabilidad|$codigoRubro|$descCuenta|Fuente: $fuente / Déb: $debito / Créd: $credito|" . formatNum($valorRubro, 2);
            }

            // Pagos anteriores amortizados
            foreach($pagosAnteriores as $p){
                if(empty($p["pagos"])){
                    continue;
                }
                $refPago = $limpiar("Orden #" . ($p["id"] ?? "") . " (RP " . ($p["rp"] ?? "") . ")");
                $terPago = $limpiar(($p["tercero"] ?? "") . " - " . ($p["tercero_nombre"] ?? ""));
                $extraPago = $limpiar("Fecha: " . ($p["fecha"] ?? "") . " / Anticipo: " . (!empty($p["anticipo"]) ? "Sí" : "No"));

                $contenido[] = "Pagos anteriores|$refPago|$terPago|$extraPago|" . formatNum(floatval($p["valor"] ?? 0), 2);
            }

            // Retenciones aplicadas
            foreach($descuentos as $d){
                $codRet = $limpiar($d["codigo"] ?? ($d["id"] ?? ""));
                $nomRet = $limpiar($d["nombre"] ?? "");
                $modoRet = !empty($d["auto"]) ? "Automático" : "Manual";
                $extraRet = floatval($d["porcentaje"] ?? 0) . "% sobre base " . formatNum(floatval($d["base"] ?? 0), 2) . " ($modoRet)";

                $contenido[] = "Retenciones|$codRet|$nomRet|$extraRet|" . formatNum(floatval($d["valor"] ?? 0), 2);
            }

            return [
                "cabecera" => $cabecera,
                "detalle" => [
                    "columnas" => ["Sección", "Código / Referencia", "Descripción", "Detalle adicional", "Valor"],
                    "contenido" => $contenido,
                ],
            ];
        }

        private function parseFiltrosExportacion(): array{
            $filtrosRaw = json_decode($_POST['data'] ?? '{}', true);
            if(!is_array($filtrosRaw)){
                $filtrosRaw = [];
            }

            return [
                "paginas"       => 0,
                "pagina"        => 1,
                "buscar"        => trim(strClean($filtrosRaw["buscar"] ?? "")),
                "rp"            => trim(strClean($filtrosRaw["rp"] ?? "")),
                "tercero"       => trim(strClean($filtrosRaw["tercero"] ?? "")),
                "fecha_inicial" => trim(strClean($filtrosRaw["fecha_inicial"] ?? "")),
                "fecha_final"   => trim(strClean($filtrosRaw["fecha_final"] ?? "")),
                "estado"        => strtoupper(trim(strClean($filtrosRaw["estado"] ?? ""))),
            ];
        }

        public function excelBuscar(){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                $filtros = $this->parseFiltrosExportacion();
                $resultado = $this->model->selectDatos($filtros);
                $datos = $resultado["data"] ?? [];

                $estadosMap = [
                    "S" => "Activo",
                    "N" => "Anulado",
                    "P" => "Pagado",
                    "R" => "Reversado",
                ];

                ExcelExportService::download([
                    'archivo'  => 'listado_obligaciones',
                    'modulo'   => 'TESORERIA',
                    'titulo'   => 'Obligaciones',
                    'hoja'     => 'Obligaciones',
                    'columnas' => [
                        ['label' => 'Obligación', 'key' => 'id_orden', 'align' => 'center'],
                        ['label' => 'Vigencia',   'key' => 'vigencia', 'align' => 'center'],
                        ['label' => 'Numero RP',  'key' => 'id_rp',    'align' => 'center'],
                        ['label' => 'Tercero',    'key' => fn($item) => trim(($item['tercero'] ?? '') . ' - ' . ($item['nombre'] ?? ''))],
                        ['label' => 'Detalle',    'key' => 'conceptorden', 'width' => 70],
                        ['label' => 'Valor',      'key' => 'valorpagar', 'format' => 'currency', 'align' => 'right'],
                        ['label' => 'Fecha',      'key' => 'fecha', 'align' => 'center'],
                        ['label' => 'Estado',     'key' => fn($item) => $estadosMap[$item['estado'] ?? ''] ?? 'Desconocido', 'align' => 'center'],
                    ],
                    'datos' => $datos,
                ]);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf(string $id = ''){
            if(checkPermiso("r","tesoreria/pagos/obligaciones/buscar")){
                $arrParams = explode(",", (string) $id);
                $intId = intval($arrParams[0] ?? 0);
                $request = $intId > 0 ? $this->model->selectDatosPdf($intId) : [];

                if(!empty($request)){
                    $data['titulo_pagina'] = "OBLIGACIÓN";
                    $data['modulo'] = "TESORERIA";
                    $data['nombre_archivo'] = "obligacion_$intId";
                    $data['data'] = $request;
                    $this->view->getView($this,"obligaciones-pdf",$data);
                }else{
                    echo "Error de datos";
                }
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
