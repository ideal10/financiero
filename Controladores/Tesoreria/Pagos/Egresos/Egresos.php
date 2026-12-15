<?php
    class Egresos extends Controllers
    {
        private const RUTA_PERMISO = "tesoreria/pagos/egresos/buscar";
        private const URL_BASE = "/tesoreria/pagos/egresos";

        public function __construct()
        {
            session_start();
            parent::__construct();

            if (!isset($_SESSION['login'])) {
                header("location: " . URL);
                die();
            }
        }

        public function crear()
        {
            if (checkPermiso("w", self::RUTA_PERMISO)) {
                $data['botones'] = [
                    "guardar" => ["mostrar" => true, "funcion" => "save()"],
                    "buscar" => ["mostrar" => true, "url" => URL . self::URL_BASE . "/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . self::URL_BASE . "/crear"],
                ];
                $data['titulo_pagina'] = "Comprobante de Egreso";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Pagos/egresos.js";
                $this->view->getView($this, "egresos-crear", $data);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function buscar()
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                $data['botones'] = [
                    "nuevo" => ["mostrar" => checkPermiso("w", self::RUTA_PERMISO), "url" => URL . self::URL_BASE . "/crear"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . self::URL_BASE . "/buscar"],
                    "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
                ];
                $data['titulo_pagina'] = "Comprobantes de Egreso";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Pagos/egresos.js";
                $this->view->getView($this, "egresos-buscar", $data);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function ver($params = "")
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                $arrParams = explode(",", (string) $params);
                $intId = intval($arrParams[0] ?? 0);
                $egreso = $intId > 0 ? $this->model->selectEgreso($intId) : [];

                if (empty($egreso)) {
                    $ultimoId = $this->model->selectUltimoConsecutivo();
                    if ($ultimoId > 0 && $ultimoId !== $intId) {
                        header("location: " . URL . self::URL_BASE . "/ver/" . $ultimoId);
                        die();
                    }
                }

                $esActivo = !empty($egreso) && ($egreso["estado"] ?? "") === "S";
                $puedeEditar = $esActivo
                    && checkPermiso("u", self::RUTA_PERMISO)
                    && checkBlock($_SESSION['cedulausu'], (string) ($egreso["fecha"] ?? ""));

                $data['botones'] = [
                    "nuevo" => ["mostrar" => checkPermiso("w", self::RUTA_PERMISO), "url" => URL . self::URL_BASE . "/crear"],
                    "guardar" => ["mostrar" => $puedeEditar, "funcion" => "save()"],
                    "buscar" => ["mostrar" => true, "url" => URL . self::URL_BASE . "/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . self::URL_BASE . "/ver/$intId"],
                    "pdf" => ["mostrar" => !empty($egreso), "funcion" => "pdf($intId)"],
                    "anular" => ["mostrar" => $esActivo && checkPermiso("d", self::RUTA_PERMISO), "funcion" => "del($intId)"],
                ];
                $data['titulo_pagina'] = "Comprobante de Egreso";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $intId;
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Pagos/egresos.js";
                $this->view->getView($this, "egresos-ver", $data);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function getDatosIniciales()
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                $cuentaCaja = HelperTesoreria::getCuentaCaja() ?: ["cuenta" => "", "nombre" => ""];
                $this->response([
                    "status" => true,
                    "vigencia" => date("Y"),
                    "fecha" => date("Y-m-d"),
                    "cuenta_caja" => $cuentaCaja,
                    "permite_parcial" => $this->model->permitePagoParcial(),
                    "puede_anular" => checkPermiso("d", self::RUTA_PERMISO),
                ]);
            }
            die();
        }

        public function getDatos()
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                if ($_POST) {
                    $intId = intval($_POST["codigo"] ?? 0);
                    $request = $this->model->selectEgresoCompleto($intId);

                    if (!empty($request)) {
                        $cedula = (string) ($request["obligacion"]["tercero"]["cedulanit"] ?? "");
                        $puedeEditar = ($request["estado"] ?? "") === "S"
                            && checkPermiso("u", self::RUTA_PERMISO)
                            && checkBlock($_SESSION['cedulausu'], (string) ($request["fecha"] ?? ""));

                        $this->response([
                            "status" => true,
                            "data" => $request,
                            "cuenta_caja" => HelperTesoreria::getCuentaCaja() ?: ["cuenta" => "", "nombre" => ""],
                            "alertas" => $cedula !== "" ? $this->getAlertas($cedula) : [],
                            "consecutivos" => $this->model->selectConsecutivos(),
                            "puede_editar" => $puedeEditar,
                            "puede_anular" => ($request["estado"] ?? "") === "S" && checkPermiso("d", self::RUTA_PERMISO),
                        ]);
                    } else {
                        $this->response([
                            "status" => false,
                            "consecutivo" => $this->model->selectUltimoConsecutivo(),
                        ]);
                    }
                }
            }
            die();
        }

        public function getBuscar()
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                if ($_POST) {
                    $intPaginas = isset($_POST['paginas']) && $_POST['paginas'] !== "" ? intval($_POST['paginas']) : 0;
                    $intPaginaNow = max(1, intval($_POST['pagina'] ?? 1));
                    $strFechaInicial = trim(strClean($_POST['fecha_inicial'] ?? ""));
                    $strFechaFinal = trim(strClean($_POST['fecha_final'] ?? ""));
                    $strOrden = trim(strClean($_POST['orden'] ?? ""));
                    $strTercero = trim(strClean($_POST['tercero'] ?? ""));
                    $strEstado = strtoupper(trim(strClean($_POST['estado'] ?? "")));
                    $strBuscar = trim(strClean($_POST['buscar'] ?? ""));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'] ?? "")));

                    if ($strTipo === "buscar") {
                        $request = $this->model->selectDatos([
                            "paginas" => $intPaginas,
                            "pagina" => $intPaginaNow,
                            "fecha_inicial" => $strFechaInicial,
                            "fecha_final" => $strFechaFinal,
                            "orden" => $strOrden,
                            "tercero" => $strTercero,
                            "buscar" => $strBuscar,
                            "estado" => $strEstado,
                        ]);
                        $request["puede_anular"] = checkPermiso("d", self::RUTA_PERMISO);
                    } elseif ($strTipo === "ordenes") {
                        $request = $this->model->selectOrdenesDisponibles(
                            $intPaginas,
                            $intPaginaNow,
                            replaceChar($strBuscar),
                            ["orden" => $strOrden]
                        );
                    } elseif ($strTipo === "bancos") {
                        $formaPago = strtolower(trim(strClean($_POST['forma_pago'] ?? "")));
                        $fuentesRaw = json_decode($_POST['fuentes'] ?? '[]', true);
                        $fuentes = is_array($fuentesRaw) ? $fuentesRaw : [];
                        $request = $this->model->selectCuentasBancariasEgreso(
                            $intPaginas,
                            $intPaginaNow,
                            replaceChar($strBuscar),
                            $formaPago,
                            $fuentes
                        );
                    } elseif ($strTipo === "cajas") {
                        $request = $this->model->selectCuentasCaja(
                            $intPaginas,
                            $intPaginaNow,
                            replaceChar($strBuscar)
                        );
                    } elseif ($strTipo === "medios_pago") {
                        $request = HelperPaginacion::mediosDePago($intPaginas, $intPaginaNow, replaceChar($strBuscar));
                    } else {
                        $request = ["data" => [], "start_page" => 1, "limit_page" => 1, "total_pages" => 1, "total_records" => 0];
                    }

                    $this->response($request);
                }
            }
            die();
        }

        public function getOrden()
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                $idOrden = intval($_POST["id_orden"] ?? 0);
                if ($idOrden <= 0) {
                    $this->response(["status" => false, "msg" => "Debe ingresar un número de obligación válido."]);
                }

                $request = $this->model->selectOrdenParaEgreso($idOrden);
                if (isset($request["error"])) {
                    $this->response(["status" => false, "msg" => $request["error"]]);
                }

                $cedula = (string) ($request["obligacion"]["tercero"]["cedulanit"] ?? "");
                $alertas = $cedula !== "" ? $this->getAlertas($cedula) : [];

                $this->response([
                    "status" => true,
                    "data" => $request,
                    "alertas" => $alertas,
                ]);
            }
            die();
        }

        public function getSiguienteCheque()
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                $cuentaBanco = trim(strClean($_POST["cuenta_banco"] ?? ""));
                $cheque = $this->model->selectSiguienteCheque($cuentaBanco);
                $this->response(["status" => true, "cheque" => $cheque]);
            }
            die();
        }

        public function getAlertas($tercero = "")
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                $cedula = $tercero === "" ? strClean($_POST["tercero"] ?? "") : $tercero;
                $alertas = [];

                if ($cedula !== "") {
                    $embargo = $this->model->selectNotificacionEmbargo($cedula);
                    if (!empty($embargo)) {
                        $alertas[] = "Observaciones asociadas al tercero: " . $embargo["concepto"];
                    }
                    if (!empty($this->model->selectComisionesTercero($cedula))) {
                        $alertas[] = "El tercero tiene cuentas por legalizar.";
                    }
                }

                if ($tercero === "") {
                    $this->response($alertas);
                }
                return $alertas;
            }
            die();
        }

        public function guardar()
        {
            $data = json_decode(file_get_contents("php://input"), true);
            if (!is_array($data)) {
                $this->response(["status" => false, "msg" => "Solicitud inválida."]);
            }

            $idEgreso = intval($data["consecutivo"] ?? 0);
            $esEdicion = $idEgreso > 0;
            $permisoRequerido = $esEdicion ? "u" : "w";

            if (!checkPermiso($permisoRequerido, self::RUTA_PERMISO)) {
                $this->response(["status" => false, "msg" => "No tienes los permisos suficientes para esta operación."]);
            }

            $fecha = trim((string) ($data["fecha"] ?? ""));
            if ($fecha === "" || !checkBlock($_SESSION['cedulausu'], $fecha)) {
                $msgBloqueo = $esEdicion
                    ? "No es posible actualizar, la fecha del egreso está bloqueada."
                    : "No es posible guardar, la fecha del egreso está bloqueada.";
                $this->response(["status" => false, "msg" => $msgBloqueo]);
            }

            $egresoActual = [];
            if ($esEdicion) {
                $egresoActual = $this->model->selectEgreso($idEgreso);
                if (empty($egresoActual)) {
                    $this->response(["status" => false, "msg" => "No existe el egreso."]);
                }
                if (($egresoActual["estado"] ?? "") !== "S") {
                    $this->response(["status" => false, "msg" => "No es posible actualizar, el egreso no está en estado activo."]);
                }
                if (!checkBlock($_SESSION['cedulausu'], (string) ($egresoActual["fecha"] ?? ""))) {
                    $this->response(["status" => false, "msg" => "No es posible actualizar, la fecha actual del egreso está bloqueada."]);
                }
                if (intval($data["id_orden"] ?? 0) !== intval($egresoActual["id_orden"])) {
                    $this->response(["status" => false, "msg" => "No es posible cambiar la obligación al editar un egreso."]);
                }
                $data["id_orden"] = intval($egresoActual["id_orden"]);
            }

            $idOrden = intval($data["id_orden"] ?? 0);
            $ordenData = $idOrden > 0 ? $this->model->selectOrdenParaEgreso($idOrden, $esEdicion ? $idEgreso : 0) : [];

            $errores = [];
            if ($idOrden <= 0) {
                $errores["id_orden"][] = "Debe seleccionar una obligación.";
            } elseif (isset($ordenData["error"])) {
                $errores["id_orden"][] = $ordenData["error"];
            }

            $obligacion = $ordenData["obligacion"] ?? [];
            $esSsf = (string) ($obligacion["medio_pago"] ?? "") === "2";

            $arrValidaciones = [
                "fecha" => "required",
                "concepto" => "required",
            ];
            $arrCampos = [
                "fecha" => $fecha,
                "concepto" => trim((string) ($data["concepto"] ?? "")),
            ];

            if (!empty($obligacion)) {
                if ($esSsf) {
                    $arrValidaciones["medio_pago_ssf"] = "required;medio de pago SSF";
                    $arrCampos["medio_pago_ssf"] = trim((string) ($data["medio_pago_ssf"]["id"] ?? ""));
                } else {
                    $formaPago = strtolower(trim((string) ($data["forma_pago"] ?? "")));
                    $arrValidaciones["forma_pago"] = "required;forma de pago";
                    $arrCampos["forma_pago"] = $formaPago;

                    if (!in_array($formaPago, ["cheque", "transferencia", "caja"], true) && $formaPago !== "") {
                        $errores["forma_pago"][] = "Forma de pago no válida.";
                    }

                    if ($formaPago === "cheque") {
                        $arrValidaciones["cuenta_banco"] = "required;cuenta bancaria";
                        $arrCampos["cuenta_banco"] = trim((string) ($data["banco"]["cuenta_banco"] ?? ""));

                    } elseif ($formaPago === "transferencia") {
                        $arrValidaciones["cuenta_banco"] = "required;cuenta bancaria";
                        $arrCampos["cuenta_banco"] = trim((string) ($data["banco"]["cuenta_banco"] ?? ""));
                    } elseif ($formaPago === "caja") {
                        $cuentaCaja = trim((string) ($data["banco"]["cuenta"] ?? ""));
                        if ($cuentaCaja === "") {
                            $errores["cuenta_banco"][] = "Debe seleccionar una cuenta de caja.";
                        } elseif (!$this->model->esCuentaCajaValida($cuentaCaja)) {
                            $errores["cuenta_banco"][] = "La cuenta de caja seleccionada no es válida o no está activa.";
                        }
                    }

                    if (in_array($formaPago, ["cheque", "transferencia"], true) && trim((string) ($data["banco"]["cuenta"] ?? "")) === "") {
                        $errores["cuenta_banco"][] = "Debe seleccionar una cuenta bancaria válida.";
                    }
                }

                // Validar montos parciales/totales por rubro y cuentas contables CxP
                $distribucion = $this->model->validarYCalcularDistribucion(
                    $obligacion,
                    is_array($data["detalle"] ?? null) ? $data["detalle"] : [],
                    $esEdicion ? $idEgreso : 0
                );
                if (!$distribucion["valido"]) {
                    foreach ($distribucion["errores"] as $campoErr => $mensajesErr) {
                        foreach ((array) $mensajesErr as $msgItem) {
                            $errores[$campoErr][] = $msgItem;
                        }
                    }
                    $errores["detalle_rubros"] = $distribucion["detalle_ui"];
                }
            }

            $erroresVal = validator()->validate($arrValidaciones, $arrCampos)->getErrors();
            if (is_array($erroresVal)) {
                $errores = array_merge_recursive($erroresVal, $errores);
            }

            // Validación de fechas adyacentes (mismo estándar que Obligaciones)
            if ($fecha !== "" && (!$esEdicion || HelperVarios::compararFechas($fecha, (string) $egresoActual["fecha"], "!="))) {
                $idReferencia = $esEdicion ? $idEgreso : intval(searchConsec("tesoegresos", "id_egreso"));
                $adyacentes = $this->model->selectFechasAdyacentes($idReferencia);

                if (!empty($adyacentes["anterior"]) && HelperVarios::compararFechas($fecha, (string) $adyacentes["anterior"]["fecha"], "<")) {
                    $fechaAntFmt = HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $adyacentes["anterior"]["fecha"]]);
                    $errores["fecha"][] = "La fecha no puede ser menor a la del egreso anterior (#{$adyacentes['anterior']['id_egreso']} - {$fechaAntFmt}).";
                }

                if (!empty($adyacentes["siguiente"]) && HelperVarios::compararFechas($fecha, (string) $adyacentes["siguiente"]["fecha"], ">")) {
                    $fechaSigFmt = HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $adyacentes["siguiente"]["fecha"]]);
                    $errores["fecha"][] = "La fecha no puede ser mayor a la del egreso siguiente (#{$adyacentes['siguiente']['id_egreso']} - {$fechaSigFmt}).";
                }
            }

            if (!empty($errores)) {
                $msgError = !empty($errores["fecha"])
                    ? $errores["fecha"][0]
                    : (!empty($errores["id_orden"])
                        ? $errores["id_orden"][0]
                        : (!empty($errores["detalle"]) ? $errores["detalle"][0] : "Por favor, revise los campos obligatorios."));
                $this->response(["status" => false, "msg" => $msgError, "errores" => $errores]);
            }

            $data["concepto"] = trim((string) $data["concepto"]);

            try {
                $this->model->beginTransaction();
                if ($esEdicion) {
                    $id = $this->model->updateDatos($idEgreso, $data, $obligacion);
                    $datosAuditoria = $this->model->selectEgresoCompleto($id);
                    HelperVarios::auditoria($id, "editar", "", $this->buildAuditoriaInfo($id, $datosAuditoria));
                    $this->model->commit();
                    $arrResponse = ["status" => true, "msg" => "Datos actualizados.", "id" => $id];
                } else {
                    $id = $this->model->insertDatos($data, $obligacion);
                    $datosAuditoria = $this->model->selectEgresoCompleto($id);
                    HelperVarios::auditoria($id, "crear", "", $this->buildAuditoriaInfo($id, $datosAuditoria));
                    $this->model->commit();
                    $arrResponse = ["status" => true, "msg" => "Datos guardados.", "id" => $id];
                }
            } catch (\Throwable $th) {
                $this->model->rollBack();
                error_log("Error al guardar egreso: " . $th->getMessage() . "\nTrace: " . $th->getTraceAsString());
                $arrResponse = ["status" => false, "msg" => "Ha ocurrido un error, intente de nuevo."];
            }

            $this->response($arrResponse);
        }

        public function delDatos()
        {
            if (checkPermiso("d", self::RUTA_PERMISO)) {
                $id = intval($_POST["id"] ?? 0);
                if ($id <= 0) {
                    $this->response(["status" => false, "msg" => "Identificador no válido."]);
                }

                $egreso = $this->model->selectEgreso($id);
                if (empty($egreso)) {
                    $this->response(["status" => false, "msg" => "No existe el egreso."]);
                }

                if (($egreso["estado"] ?? "") !== "S") {
                    $this->response(["status" => false, "msg" => "Solo se pueden anular egresos en estado activo."]);
                }

                if (!checkBlock($_SESSION['cedulausu'], (string) ($egreso['fecha'] ?? ""))) {
                    $this->response(["status" => false, "msg" => "No es posible anular, la fecha está bloqueada."]);
                }

                try {
                    $datosAuditoria = $this->model->selectEgresoCompleto($id);
                    $this->model->beginTransaction();
                    $request = $this->model->anularEgreso($id);
                    if (!$request) {
                        $this->model->rollBack();
                        $this->response(["status" => false, "msg" => "No se ha podido anular, intente de nuevo."]);
                    }
                    HelperVarios::auditoria($id, "anular", "", $this->buildAuditoriaInfo($id, $datosAuditoria));
                    $this->model->commit();
                    $this->response(["status" => true, "msg" => "Se anuló correctamente y se liberó la obligación."]);
                } catch (\Throwable $th) {
                    $this->model->rollBack();
                    error_log("Error al anular egreso: " . $th->getMessage() . "\nTrace: " . $th->getTraceAsString());
                    $this->response(["status" => false, "msg" => "Ha ocurrido un error, intente de nuevo."]);
                }
            }
            die();
        }

        private function buildAuditoriaInfo(int $id, array $datos): array
        {
            $limpiar = fn($texto) => str_replace("|", "-", trim((string) ($texto ?? "")));
            $obligacion = $datos["obligacion"] ?? [];
            $medioPagoMap = ["1" => "CSF", "2" => "SSF"];
            $medioPago = $medioPagoMap[(string) ($obligacion["medio_pago"] ?? "")] ?? "";
            $fechaFmt = !empty($datos["fecha"])
                ? HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $datos["fecha"]])
                : "";

            $terceroDoc = $limpiar($obligacion["tercero"]["cedulanit"] ?? "");
            $terceroNom = $limpiar($obligacion["tercero"]["nombre"] ?? "");

            $formaTexto = ($obligacion["medio_pago"] ?? "") === "2"
                ? "SSF - " . $limpiar($datos["medio_pago_ssf"]["nombre"] ?? "")
                : ucfirst((string) ($datos["forma_pago"] ?? ""));

            $cuentaPagoTexto = ($obligacion["medio_pago"] ?? "") === "2"
                ? $limpiar(($datos["medio_pago_ssf"]["cuenta"] ?? "") . " - " . ($datos["medio_pago_ssf"]["nombre"] ?? ""))
                : trim($limpiar(($datos["banco"]["cuenta_banco"] ?? "") . " - " . ($datos["banco"]["nombre"] ?? "") . " (" . ($datos["banco"]["cuenta"] ?? "") . ")"), " -()");

            $numDocPago = $datos["forma_pago"] === "cheque"
                ? ($datos["numero_cheque"] ?? "")
                : ($datos["forma_pago"] === "transferencia" ? ($datos["numero_transferencia"] ?? "") : "");

            $cabecera = [
                "Consecutivo Egreso|" . $id,
                "Fecha|" . $fechaFmt,
                "Vigencia|" . $limpiar($datos["vigencia"] ?? ""),
                "Obligación|" . $limpiar($datos["id_orden"] ?? ""),
                "Registro Presupuestal (RP)|" . $limpiar($obligacion["rp"] ?? ""),
                "Medio de pago|" . $medioPago,
                "Forma de pago|" . $formaTexto,
                "Cuenta / Banco|" . $cuentaPagoTexto,
                "Cheque / Transferencia|" . $limpiar($numDocPago),
                "Tercero|" . trim("$terceroDoc - $terceroNom", " -"),
                "Cuenta Tercero|" . $limpiar($datos["cuenta_tercero"] ?? ""),
                "Concepto|" . $limpiar($datos["concepto"] ?? ""),
                "Valor obligación (Bruto)|" . formatNum(floatval($datos["valor_obligacion_bruto"] ?? 0), 2),
                "Valor egreso (Bruto)|" . formatNum(floatval($datos["valor_orden"] ?? 0), 2),
                "Retenciones egreso|" . formatNum(floatval($datos["valor_retenciones"] ?? 0), 2),
                "Valor neto a pagar|" . formatNum(floatval($datos["valor_pagar"] ?? 0), 2),
                "Saldo restante obligación|" . formatNum(max(0, floatval($datos["saldo_bruto_disponible"] ?? 0) - floatval($datos["valor_orden"] ?? 0)), 2),
            ];

            $contenido = [];
            foreach ($obligacion["detalle"] ?? [] as $r) {
                $valBruto = floatval($r["valor_aplicar"] ?? 0);
                if ($valBruto <= 0) {
                    continue;
                }
                $valNeto = floatval($r["valor_neto_egreso"] ?? $valBruto);
                $codRubro = $limpiar($r["codigo"] ?? ($r["cuenta"]["codigo"] ?? ""));
                $desc = $limpiar(($r["cuenta"]["codigo"] ?? "") . " - " . ($r["cuenta"]["nombre"] ?? ""));
                $fuente = $limpiar($r["fuente"]["codigo"] ?? "");
                $ctaDeb = $limpiar($r["cuenta_destino"]["credito_seleccionada"] ?? "");
                $contenido[] = "Rubro|$codRubro|$desc|Fuente: $fuente / CxP Déb: $ctaDeb / Neto: " . formatNum($valNeto, 2) . "|" . formatNum($valBruto, 2);
            }

            foreach ($obligacion["descuentos_egreso"] ?? ($obligacion["descuentos"] ?? []) as $d) {
                $codRet = $limpiar($d["codigo"] ?? ($d["id"] ?? ""));
                $nomRet = $limpiar($d["nombre"] ?? "");
                $extra = floatval($d["porcentaje"] ?? 0) . "% sobre base " . formatNum(floatval($d["base"] ?? 0), 2);
                $contenido[] = "Retención|$codRet|$nomRet|$extra|" . formatNum(floatval($d["valor"] ?? 0), 2);
            }

            return [
                "cabecera" => $cabecera,
                "detalle" => [
                    "columnas" => ["Sección", "Código / Referencia", "Descripción", "Detalle adicional", "Valor"],
                    "contenido" => $contenido,
                ],
            ];
        }

        private function parseFiltrosExportacion(): array
        {
            $filtrosRaw = json_decode($_POST['data'] ?? '{}', true);
            if (!is_array($filtrosRaw)) {
                $filtrosRaw = [];
            }

            return [
                "paginas" => 0,
                "pagina" => 1,
                "buscar" => trim(strClean($filtrosRaw["buscar"] ?? "")),
                "orden" => trim(strClean($filtrosRaw["orden"] ?? "")),
                "tercero" => trim(strClean($filtrosRaw["tercero"] ?? "")),
                "fecha_inicial" => trim(strClean($filtrosRaw["fecha_inicial"] ?? "")),
                "fecha_final" => trim(strClean($filtrosRaw["fecha_final"] ?? "")),
                "estado" => strtoupper(trim(strClean($filtrosRaw["estado"] ?? ""))),
            ];
        }

        public function excelBuscar()
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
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
                    'archivo' => 'listado_egresos',
                    'modulo' => 'TESORERIA',
                    'titulo' => 'Comprobantes de Egreso',
                    'hoja' => 'Egresos',
                    'columnas' => [
                        ['label' => 'Egreso', 'key' => 'id_egreso', 'align' => 'center'],
                        ['label' => 'Vigencia', 'key' => 'vigencia', 'align' => 'center'],
                        ['label' => 'Orden de Pago', 'key' => 'id_orden', 'align' => 'center'],
                        ['label' => 'Tercero', 'key' => function ($item) {
                            return trim(($item['tercero'] ?? '') . ' - ' . ($item['nombre'] ?? ''));
                        }],
                        ['label' => 'Concepto', 'key' => 'concepto', 'width' => 70],
                        ['label' => 'Valor Orden', 'key' => 'valortotal', 'format' => 'currency', 'align' => 'right'],
                        ['label' => 'Retenciones', 'key' => 'retenciones', 'format' => 'currency', 'align' => 'right'],
                        ['label' => 'Valor a Pagar', 'key' => 'valorpago', 'format' => 'currency', 'align' => 'right'],
                        ['label' => 'Fecha', 'key' => 'fecha', 'align' => 'center'],
                        ['label' => 'Forma de Pago', 'key' => function ($item) {
                            $pago = trim((string) ($item['pago'] ?? ''));
                            if ($pago !== '') {
                                return ucfirst($pago);
                            }
                            return !empty($item['medio_pago_ssf']) ? 'SSF - ' . $item['medio_pago_ssf'] : 'SSF';
                        }, 'align' => 'center'],
                        ['label' => 'Estado', 'key' => function ($item) use ($estadosMap) {
                            return $estadosMap[$item['estado'] ?? ''] ?? 'Desconocido';
                        }, 'align' => 'center'],
                    ],
                    'datos' => $datos,
                ]);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function pdf($params = "")
        {
            if (checkPermiso("r", self::RUTA_PERMISO)) {
                $arrParams = explode(",", (string) $params);
                $intId = intval($arrParams[0] ?? 0);
                $request = $intId > 0 ? $this->model->selectDatosPdf($intId) : [];

                if (!empty($request)) {
                    $data['titulo_pagina'] = "COMPROBANTE DE EGRESO";
                    $data['modulo'] = "TESORERIA";
                    $data['nombre_archivo'] = "egreso_$intId";
                    $data['data'] = $request;
                    $this->view->getView($this, "egresos-pdf", $data);
                } else {
                    echo "Error de datos";
                }
            } else {
                header("location: " . URL);
                die();
            }
        }
    }
?>
