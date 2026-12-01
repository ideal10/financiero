<?php

class RadicarDestino extends Controllers
{
    private $request;

    public function __construct()
    {
        parent::__construct();
        $this->request = !empty($_POST) ? $_POST : json_decode(file_get_contents('php://input'), true);
    }

    public function crear()
    {
        if (checkPermiso("w", "contabilidad/procesos/radicar-destino/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/buscar'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/crear'],
                "anular" => ["mostrar" => false]
            ];
            $data['titulo_pagina'] = 'Radicar destino de compra';
            $data['nombre_tipo_pagina'] = 'Crear';
            $data['tipo_pagina'] = 1;
            $data['modulo'] = 'cont';
            $data['vue'] = true;
            $data['js'] = '/Contabilidad/Procesos/radicar_destino.js';
            $this->view->getView($this, "Contabilidad/Procesos/RadicarDestino/radicar-destino-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/crear'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/buscar'],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = 'Radicar destino de compra';
            $data['nombre_tipo_pagina'] = 'Buscar';
            $data['tipo_pagina'] = 3;
            $data['modulo'] = 'cont';
            $data['vue'] = true;
            $data['js'] = '/Contabilidad/Procesos/radicar_destino.js';
            $this->view->getView($this, "Contabilidad/Procesos/RadicarDestino/radicar-destino-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $params)
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $arrParams = explode(",",$params);
            $intId = intval($arrParams[0]);

            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/crear'],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/buscar'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/ver/' . $params],
                "anular" => ["mostrar"=>true,"funcion"=>"anularRadicado($intId)"],
            ];
            $data['titulo_pagina'] = 'Radicar destino de compra';
            $data['nombre_tipo_pagina'] = 'Ver';
            $data['tipo_pagina'] = 2;
            $data['modulo'] = 'cont';
            $data['vue'] = true;
            $data['js'] = '/Contabilidad/Procesos/radicar_destino.js';
            $data['consecutivo'] = $params;
            $this->view->getView($this, "Contabilidad/Procesos/RadicarDestino/radicar-destino-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            // 1. Leer los filtros enviados por exportarPost() en $_POST['data'] (formato JSON)
            $filtrosRaw = json_decode($_POST['data'] ?? '{}', true);
            if (!is_array($filtrosRaw)) {
                $filtrosRaw = [];
            }

            // 2. Sanitizar los filtros con strClean(), igual que en getDataSearch()
            $filtros = [
                "codigo"        => strClean($filtrosRaw["codigo"] ?? ""),
                "rp"            => strClean($filtrosRaw["rp"] ?? ""),
                "objeto"        => strClean($filtrosRaw["objeto"] ?? ""),
                "tercero"       => strClean($filtrosRaw["tercero"] ?? ""),
                "fecha_inicial" => strClean($filtrosRaw["fecha_inicial"] ?? ""),
                "fecha_final"   => strClean($filtrosRaw["fecha_final"] ?? ""),
                "estado"        => strClean($filtrosRaw["estado"] ?? ""),
            ];

            // 3. Reutilizar getDataSearch() sin límite ("") para traer todos los registros filtrados
            //    y extraer únicamente ['data'] (el modelo retorna ['data', 'total', 'total_registros'])
            $resultado = $this->model->getDataSearch(1, "", $filtros);
            $datos = $resultado['data'] ?? [];

            // 4. Generar y descargar el Excel con el servicio genérico
            ExcelExportService::download([
                'archivo'  => 'listado_radicar_destino_compra',
                'modulo'   => 'CONTABILIDAD',
                'titulo'   => 'Radicar destino de compra',
                'columnas' => [
                    ['label' => 'Código radicado',  'key' => 'id'],
                    ['label' => 'Fecha',            'key' => 'fecha'],
                    ['label' => 'RP',               'key' => 'rp'],
                    ['label' => 'Vigencia',         'key' => 'vigencia'],
                    ['label' => 'Número contrato',  'key' => 'contrato', 'format' => 'text'],
                    ['label' => 'Cédula / Nit',     'key' => 'tercero', 'format' => 'text'],
                    ['label' => 'Tercero',          'key' => 'nombre_tercero'],
                    ['label' => 'Objeto',           'key' => 'objeto', 'width' => 70],
                    ['label' => 'Valor',            'key' => 'valor', 'format' => 'currency', 'align' => 'right'],
                    ['label' => 'Estado',           'key' => function ($item) {
                        if ($item['estado'] == 'S') {
                            return 'Activo';
                        }
                        if ($item['estado'] == 'N') {
                            return 'Anulado';
                        }
                        return 'Reversado';
                    }],
                ],
                'datos' => $datos,
            ]);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /* Métodos API */

    public function getDataCreate()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $arrResponse = array(
                "destinos_compra" => $this->model->getAllDestinosCompra(),
                "retenciones" => $this->model->getAllRetenciones()
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataView()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $id = intval($this->request["id"] ?? 0);
            if ($id <= 0) {
                echo json_encode(["status" => false, "msg" => "Identificador no válido."], JSON_UNESCAPED_UNICODE);
                die();
            }

            $radicadoCompleto = $this->model->getRadicadoCompleto($id);
            if (empty($radicadoCompleto) || empty($radicadoCompleto["cabecera"])) {
                echo json_encode(["status" => false, "msg" => "El radicado no fue encontrado."], JSON_UNESCAPED_UNICODE);
                die();
            }

            $destinosCompra = $this->model->getAllDestinosCompra();
            $retenciones = $this->model->getAllRetenciones();

            $arrResponse = [
                "status" => true,
                "cabecera" => $radicadoCompleto["cabecera"],
                "detalle" => $radicadoCompleto["detalle"],
                "retenciones_radicadas" => $radicadoCompleto["retenciones"],
                "destinos_compra" => $destinosCompra,
                "retenciones" => $retenciones,
                "consecutivos" => getConsecutivos("ccpetdc","id"),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataRps()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $vigencia = strClean($this->request["vigencia"] ?? "");
            $txt_search = strClean($this->request["txt_search"] ?? "");
            $limite_pagina = $this->request["limite_pagina"] ?? 25;
            $pagina_actual = intval($this->request["pagina_actual"] ?? 1);

            $request = $this->model->getAllRps($vigencia, $txt_search, $pagina_actual, $limite_pagina);
            $total_paginas = $request['total'];

            $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas + 1);

            $arrResponse = array(
                "rps" => $request["data"],
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $total_paginas
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataRp()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $rp = intval($this->request["rp"] ?? 0);
            $vigencia = strClean($this->request["vigencia"] ?? "");

            if ($rp <= 0) {
                echo json_encode([
                    "status" => false,
                    "msg" => "Debe ingresar un número de registro presupuestal válido."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            if (empty($vigencia)) {
                echo json_encode([
                    "status" => false,
                    "msg" => "Debe seleccionar una vigencia antes de consultar el registro presupuestal."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Validar si el RP ya fue radicado (y no está anulado)
            if ($this->model->existeRadicadoRp($rp, $vigencia)) {
                echo json_encode([
                    "status" => false,
                    "ya_radicado" => true,
                    "msg" => "El registro presupuestal {$rp} ya se encuentra radicado."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Validar si existe el RP en la vigencia
            $arrRp = $this->model->getRpByConsecutivo($rp, $vigencia);
            if (empty($arrRp)) {
                echo json_encode([
                    "status" => false,
                    "msg" => "El registro presupuestal {$rp} no fue encontrado para la vigencia {$vigencia}."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Validar si el RP está activo en presupuesto
            if (isset($arrRp["estado"]) && $arrRp["estado"] !== 'S') {
                echo json_encode([
                    "status" => false,
                    "msg" => "El registro presupuestal {$rp} se encuentra anulado en presupuesto."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Validar saldo del RP
            $saldoRp = round(floatval($arrRp["saldo"] ?? $arrRp["valor"] ?? 0), 2);
            if ($saldoRp <= 0) {
                echo json_encode([
                    "status" => false,
                    "msg" => "El registro presupuestal N° {$rp} no cuenta con saldo disponible."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Validar si pertenece a nómina
            if ($this->model->isNominaRp($rp, $vigencia)) {
                echo json_encode([
                    "status" => false,
                    "msg" => "El registro presupuestal N° {$rp} corresponde a nómina y no puede ser radicado en este módulo."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Obtener detalle del RP
            $arrDetalle = $this->model->getDetalleRp($rp, $vigencia);
            if (empty($arrDetalle)) {
                echo json_encode([
                    "status" => false,
                    "msg" => "El registro presupuestal N° {$rp} no contiene detalle o rubros presupuestales disponibles."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            $arrResponse = array(
                "status" => true,
                "rp" => $arrRp,
                "detalle" => $arrDetalle
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataCuentasDebito()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $cuenta = strClean($this->request["cuenta"] ?? "");
            $sector = strClean($this->request["sector"] ?? "");
            $destino = strClean($this->request["destino"] ?? "");
            $seccion = strClean($this->request["seccion"] ?? "");

            $arrCuentasDebito = $this->model->getCuentasDebito($cuenta, $sector, $destino, $seccion);

            $arrResponse = array(
                "cuentas_debito" => $arrCuentasDebito
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (checkPermiso("w", "contabilidad/procesos/radicar-destino/buscar")) {
            try {
                if (empty($_SESSION['info']['id']) && !empty($_SESSION['id'])) {
                    $_SESSION['info']['id'] = $_SESSION['id'];
                }
                if (empty($_SESSION['permisos']['modulo'])) {
                    $_SESSION['permisos']['modulo'] = 1;
                    $_SESSION['permisos']['id_opcion'] = 927;
                    $_SESSION['permisos']['nombre'] = 'Radicar destino de compra';
                }

                $infoRp = $this->request["informacion_rp"] ?? [];
                $detalleRp = $this->request["detalle_rp"] ?? [];
                $retencionesReq = $this->request["retenciones"] ?? [];
                $noAplicaRetenciones = !empty($this->request["no_aplica_retenciones"]);

                $cabecera = [
                    "vigencia" => strClean($infoRp["vigencia"] ?? ""),
                    "rp" => intval($infoRp["rp"] ?? 0),
                    "fecha" => strClean($infoRp["fecha"] ?? ""),
                    "tercero" => strClean($infoRp["documentoTercero"] ?? ""),
                    "valor" => round(floatval($infoRp["valorSinFormato"] ?? 0), 2),
                    "contrato" => strClean($infoRp["numeroContrato"] ?? ""),
                    "idcdp" => intval($infoRp["numeroCdp"] ?? 0),
                    "detalle" => strClean(replaceChar($infoRp["objeto"] ?? ""))
                ];

                if (empty($cabecera["vigencia"]) || $cabecera["rp"] <= 0 || empty($detalleRp)) {
                    echo json_encode([
                        "status" => false,
                        "msg" => "La información de cabecera o detalle del RP está incompleta."
                    ], JSON_UNESCAPED_UNICODE);
                    die();
                }

                if ($this->model->existeRadicadoRp($cabecera["rp"], $cabecera["vigencia"])) {
                    echo json_encode([
                        "status" => false,
                        "msg" => "Este registro presupuestal ya tiene un destino de compra radicado."
                    ], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $itemsDetalle = [];
                foreach ($detalleRp as $item) {
                    $cuentasLimpias = [];
                    if (!empty($item["cuentas_contables"]) && is_array($item["cuentas_contables"])) {
                        foreach ($item["cuentas_contables"] as $cta) {
                            $cuentasLimpias[] = [
                                "cuenta_debito" => strClean($cta["cuenta_debito"] ?? ""),
                                "cuenta_credito" => strClean($cta["cuenta_credito"] ?? "")
                            ];
                        }
                    }

                    $itemsDetalle[] = [
                        "cuenta" => strClean($item["cuenta"] ?? ""),
                        "productoservicio" => strClean($item["productoservicio"] ?? ""),
                        "fuente" => strClean($item["fuente"] ?? ""),
                        "indicador_producto" => strClean($item["indicador_producto"] ?? ""),
                        "codigo_politicap" => strClean($item["codigo_politicap"] ?? ""),
                        "codigo_vigenciag" => strClean($item["codigo_vigenciag"] ?? ""),
                        "valor" => round(floatval($item["valor"] ?? 0), 2),
                        "medio_pago" => strClean($item["medio_pago"] ?? ""),
                        "destino_compra" => strClean($item["destino_compra"] ?? ""),
                        "codigo_sector" => strClean($item["codigo_sector"] ?? ""),
                        "contabiliza" => (isset($item["contabiliza"]) && strClean($item["contabiliza"]) === "N") ? "N" : "S",
                        "seccion_presupuestal" => str_pad(strClean($item["seccion_presupuestal"] ?? ""), 2, "0", STR_PAD_LEFT),
                        "bpim" => strClean($item["bpim"] ?? ""),
                        "cuentas_contables" => $cuentasLimpias
                    ];
                }

                $itemsRetenciones = [];
                if (!$noAplicaRetenciones && !empty($retencionesReq) && is_array($retencionesReq)) {
                    foreach ($retencionesReq as $ret) {
                        $idRet = intval($ret["idretencion"] ?? $ret["id"] ?? 0);
                        if ($idRet <= 0 && !empty($ret["codigo"])) {
                            $recRet = $this->model->select("SELECT id FROM tesoretenciones WHERE codigo = ? LIMIT 1", [$ret["codigo"]]);
                            if (!empty($recRet["id"])) {
                                $idRet = intval($recRet["id"]);
                            }
                        }
                        if ($idRet <= 0) {
                            echo json_encode([
                                "status" => false,
                                "msg" => "No se pudo identificar el ID de una de las retenciones seleccionadas."
                            ], JSON_UNESCAPED_UNICODE);
                            die();
                        }
                        $itemsRetenciones[] = [
                            "idretencion" => $idRet,
                            "codigo" => strClean($ret["codigo"] ?? ""),
                            "nombre" => strClean($ret["nombre"] ?? ""),
                            "porcentaje" => round(floatval($ret["porcentaje"] ?? 0), 2),
                            "valor" => round(floatval($ret["valor"] ?? 0), 2)
                        ];
                    }
                }

                $idCabecera = $this->model->saveRadicarDestino($cabecera, $itemsDetalle, $itemsRetenciones);

                if ($idCabecera > 0) {
                    try {
                        $infoDetalle = [];
                        foreach ($itemsDetalle as $item) {
                            $cuentasDeb = [];
                            $cuentasCred = [];
                            if (!empty($item["cuentas_contables"])) {
                                foreach ($item["cuentas_contables"] as $cta) {
                                    if (!empty($cta["cuenta_debito"])) {
                                        $cuentasDeb[] = $cta["cuenta_debito"];
                                    }
                                    if (!empty($cta["cuenta_credito"])) {
                                        $cuentasCred[] = $cta["cuenta_credito"];
                                    }
                                }
                            }

                            $infoDetalle[] = 
                                str_replace("|", "-", $item["cuenta"]) . "|" .
                                str_replace("|", "-", $item["seccion_presupuestal"]) . "|" .
                                str_replace("|", "-", $item["bpim"]) . "|" .
                                str_replace("|", "-", $item["fuente"]) . "|" .
                                str_replace("|", "-", $item["productoservicio"]) . "|" .
                                str_replace("|", "-", $item["indicador_producto"]) . "|" .
                                str_replace("|", "-", $item["codigo_sector"]) . "|" .
                                str_replace("|", "-", $item["codigo_vigenciag"]) . "|" .
                                str_replace("|", "-", $item["medio_pago"]) . "|" .
                                formatNum($item["valor"], 2) . "|" .
                                str_replace("|", "-", $item["destino_compra"]) . "|" .
                                implode(", ", $cuentasDeb) . "|" .
                                implode(", ", $cuentasCred) . "|" .
                                $item["contabiliza"];
                        }

                        $totalRetenciones = array_sum(array_column($itemsRetenciones, "valor"));
                        $nombreTercero = !empty($infoRp["nombreTercero"]) ? " - " . str_replace("|", "-", $infoRp["nombreTercero"]) : "";
                        $fechaRp = !empty($cabecera["fecha"]) ? HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $cabecera["fecha"]]) : "";

                        $cabeceraAuditoria = [
                            "Consecutivo|" . $idCabecera,
                            "Vigencia RP|" . $cabecera["vigencia"],
                            "Registro Presupuestal (RP)|" . $cabecera["rp"],
                            "Fecha RP|" . $fechaRp,
                            "Número CDP|" . $cabecera["idcdp"],
                            "Número contrato|" . str_replace("|", "-", $cabecera["contrato"]),
                            "Tercero|" . $cabecera["tercero"] . $nombreTercero,
                            "Valor RP|" . formatNum($cabecera["valor"], 2),
                            "Objeto|" . str_replace("|", "-", $cabecera["detalle"]),
                            "Aplica retenciones|" . ($noAplicaRetenciones ? "No" : "Sí"),
                            "Total retenciones|" . formatNum($totalRetenciones, 2)
                        ];

                        if (!$noAplicaRetenciones && !empty($itemsRetenciones)) {
                            foreach ($itemsRetenciones as $idx => $ret) {
                                $nombreRet = !empty($ret["nombre"]) ? " (" . str_replace("|", "-", $ret["nombre"]) . ")" : "";
                                $codRet = !empty($ret["codigo"]) ? "Cód: " . $ret["codigo"] . " " : "";
                                $cabeceraAuditoria[] = "Retención " . ($idx + 1) . "|" . $codRet . $nombreRet . " [ID: " . $ret["idretencion"] . "] - " . $ret["porcentaje"] . "%: " . formatNum($ret["valor"], 2);
                            }
                        }

                        $info = [
                            "cabecera" => $cabeceraAuditoria,
                            "detalle" => [
                                "columnas" => [
                                    "Cuenta",
                                    "Sección presupuestal",
                                    "BPIM",
                                    "Fuente",
                                    "Producto/Servicio",
                                    "Indicador",
                                    "Sector",
                                    "Vigencia gasto",
                                    "Medio pago",
                                    "Valor",
                                    "Destino compra",
                                    "Cuenta débito",
                                    "Cuenta crédito",
                                    "Contabiliza"
                                ],
                                "contenido" => $infoDetalle
                            ]
                        ];

                        HelperVarios::auditoria($idCabecera, 'crear', "Radicar destino de compra", $info);
                    } catch (\Throwable $th) {
                        // Si falla la auditoría, no impedir la respuesta de guardado exitoso
                    }

                    $arrResponse = [
                        "status" => true,
                        "msg" => "Se ha almacenado con éxito.",
                        "id" => $idCabecera
                    ];
                } else {
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No fue posible guardar el registro."
                    ];
                }
            } catch (Exception $e) {
                $arrResponse = [
                    "status" => false,
                    "msg" => "Error al guardar el registro: " . $e->getMessage()
                ];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update()
    {
        if (checkPermiso("u", "contabilidad/procesos/radicar-destino/buscar")) {
            try {
                if (empty($_SESSION['info']['id']) && !empty($_SESSION['id'])) {
                    $_SESSION['info']['id'] = $_SESSION['id'];
                }
                if (empty($_SESSION['permisos']['modulo'])) {
                    $_SESSION['permisos']['modulo'] = 1;
                    $_SESSION['permisos']['id_opcion'] = 927;
                    $_SESSION['permisos']['nombre'] = 'Radicar destino de compra';
                }

                $id = intval($this->request["id"] ?? 0);
                if ($id <= 0) {
                    echo json_encode(["status" => false, "msg" => "Identificador de radicado no válido."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $radicado = $this->model->getRadicadoById($id);
                if (empty($radicado)) {
                    echo json_encode(["status" => false, "msg" => "El radicado no fue encontrado."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                if ($radicado["estado"] !== "S") {
                    echo json_encode(["status" => false, "msg" => "El radicado se encuentra anulado y no se puede modificar."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $infoRp = $this->request["informacion_rp"] ?? [];
                $detalleRp = $this->request["detalle_rp"] ?? [];
                $retencionesReq = $this->request["retenciones"] ?? [];
                $noAplicaRetenciones = !empty($this->request["no_aplica_retenciones"]);

                if (empty($detalleRp) || !is_array($detalleRp)) {
                    echo json_encode(["status" => false, "msg" => "El detalle del radicado está vacío."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $itemsDetalle = [];
                foreach ($detalleRp as $item) {
                    $idDetalle = intval($item["id"] ?? 0);
                    $destinoCompra = strClean($item["destino_compra"] ?? "");

                    if (empty($destinoCompra)) {
                        echo json_encode([
                            "status" => false,
                            "msg" => "Debe seleccionar el destino de compra en todas las filas del detalle."
                        ], JSON_UNESCAPED_UNICODE);
                        die();
                    }

                    $cuentasLimpias = [];
                    if (!empty($item["cuentas_contables"]) && is_array($item["cuentas_contables"])) {
                        foreach ($item["cuentas_contables"] as $cta) {
                            $deb = strClean($cta["cuenta_debito"] ?? "");
                            $cred = strClean($cta["cuenta_credito"] ?? "");
                            if (empty($deb) || empty($cred)) {
                                echo json_encode([
                                    "status" => false,
                                    "msg" => "Debe ingresar las cuentas débito y crédito en todas las filas de la programación contable."
                                ], JSON_UNESCAPED_UNICODE);
                                die();
                            }
                            $cuentasLimpias[] = [
                                "cuenta_debito" => $deb,
                                "cuenta_credito" => $cred
                            ];
                        }
                    }

                    if (empty($cuentasLimpias)) {
                        echo json_encode([
                            "status" => false,
                            "msg" => "Cada fila del detalle debe tener al menos una cuenta débito y crédito configurada."
                        ], JSON_UNESCAPED_UNICODE);
                        die();
                    }

                    $itemsDetalle[] = [
                        "id" => $idDetalle,
                        "cuenta" => strClean($item["cuenta"] ?? ""),
                        "productoservicio" => strClean($item["productoservicio"] ?? ""),
                        "fuente" => strClean($item["fuente"] ?? ""),
                        "indicador_producto" => strClean($item["indicador_producto"] ?? ""),
                        "codigo_politicap" => strClean($item["codigo_politicap"] ?? ""),
                        "codigo_vigenciag" => strClean($item["codigo_vigenciag"] ?? ""),
                        "valor" => round(floatval($item["valor"] ?? 0), 2),
                        "medio_pago" => strClean($item["medio_pago"] ?? ""),
                        "destino_compra" => $destinoCompra,
                        "codigo_sector" => strClean($item["codigo_sector"] ?? ""),
                        "contabiliza" => (isset($item["contabiliza"]) && strClean($item["contabiliza"]) === "N") ? "N" : "S",
                        "seccion_presupuestal" => str_pad(strClean($item["seccion_presupuestal"] ?? ""), 2, "0", STR_PAD_LEFT),
                        "bpim" => strClean($item["bpim"] ?? ""),
                        "cuentas_contables" => $cuentasLimpias
                    ];
                }

                $itemsRetenciones = [];
                if (!$noAplicaRetenciones) {
                    if (empty($retencionesReq) || !is_array($retencionesReq)) {
                        echo json_encode([
                            "status" => false,
                            "msg" => "Debe agregar al menos una retención o marcar la opción de que no aplican retenciones."
                        ], JSON_UNESCAPED_UNICODE);
                        die();
                    }

                    foreach ($retencionesReq as $ret) {
                        $idRet = intval($ret["idretencion"] ?? $ret["id"] ?? 0);
                        if ($idRet <= 0 && !empty($ret["codigo"])) {
                            $recRet = $this->model->select("SELECT id FROM tesoretenciones WHERE codigo = ? LIMIT 1", [$ret["codigo"]]);
                            if (!empty($recRet["id"])) {
                                $idRet = intval($recRet["id"]);
                            }
                        }
                        if ($idRet <= 0) {
                            echo json_encode([
                                "status" => false,
                                "msg" => "No se pudo identificar el ID de una de las retenciones seleccionadas."
                            ], JSON_UNESCAPED_UNICODE);
                            die();
                        }
                        $itemsRetenciones[] = [
                            "idretencion" => $idRet,
                            "codigo" => strClean($ret["codigo"] ?? ""),
                            "nombre" => strClean($ret["nombre"] ?? ""),
                            "porcentaje" => round(floatval($ret["porcentaje"] ?? 0), 2),
                            "valor" => round(floatval($ret["valor"] ?? 0), 2)
                        ];
                    }

                    $totalRet = array_sum(array_column($itemsRetenciones, "valor"));
                    if ($totalRet > floatval($radicado["valor"])) {
                        echo json_encode([
                            "status" => false,
                            "msg" => "El total de las retenciones no puede superar el valor del registro presupuestal."
                        ], JSON_UNESCAPED_UNICODE);
                        die();
                    }
                }

                $actualizado = $this->model->updateRadicarDestino($id, $radicado["vigencia"], $itemsDetalle, $itemsRetenciones, $noAplicaRetenciones);

                if ($actualizado) {
                    try {
                        $infoDetalle = [];
                        foreach ($itemsDetalle as $item) {
                            $cuentasDeb = [];
                            $cuentasCred = [];
                            if (!empty($item["cuentas_contables"])) {
                                foreach ($item["cuentas_contables"] as $cta) {
                                    if (!empty($cta["cuenta_debito"])) {
                                        $cuentasDeb[] = $cta["cuenta_debito"];
                                    }
                                    if (!empty($cta["cuenta_credito"])) {
                                        $cuentasCred[] = $cta["cuenta_credito"];
                                    }
                                }
                            }

                            $infoDetalle[] = 
                                str_replace("|", "-", $item["cuenta"]) . "|" .
                                str_replace("|", "-", $item["seccion_presupuestal"]) . "|" .
                                str_replace("|", "-", $item["bpim"]) . "|" .
                                str_replace("|", "-", $item["fuente"]) . "|" .
                                str_replace("|", "-", $item["productoservicio"]) . "|" .
                                str_replace("|", "-", $item["indicador_producto"]) . "|" .
                                str_replace("|", "-", $item["codigo_sector"]) . "|" .
                                str_replace("|", "-", $item["codigo_vigenciag"]) . "|" .
                                str_replace("|", "-", $item["medio_pago"]) . "|" .
                                formatNum($item["valor"], 2) . "|" .
                                str_replace("|", "-", $item["destino_compra"]) . "|" .
                                implode(", ", $cuentasDeb) . "|" .
                                implode(", ", $cuentasCred) . "|" .
                                $item["contabiliza"];
                        }

                        $totalRetenciones = array_sum(array_column($itemsRetenciones, "valor"));
                        $nombreTercero = !empty($infoRp["nombreTercero"]) ? " - " . str_replace("|", "-", $infoRp["nombreTercero"]) : "";
                        $fechaRp = !empty($radicado["fecha"]) ? HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $radicado["fecha"]]) : "";

                        $cabeceraAuditoria = [
                            "Consecutivo|" . $id,
                            "Vigencia RP|" . $radicado["vigencia"],
                            "Registro Presupuestal (RP)|" . $radicado["rp"],
                            "Fecha RP|" . $fechaRp,
                            "Número CDP|" . $radicado["idcdp"],
                            "Número contrato|" . str_replace("|", "-", $radicado["contrato"]),
                            "Tercero|" . $radicado["tercero"] . $nombreTercero,
                            "Valor RP|" . formatNum($radicado["valor"], 2),
                            "Objeto|" . str_replace("|", "-", $radicado["detalle"]),
                            "Aplica retenciones|" . ($noAplicaRetenciones ? "No" : "Sí"),
                            "Total retenciones|" . formatNum($totalRetenciones, 2)
                        ];

                        if (!$noAplicaRetenciones && !empty($itemsRetenciones)) {
                            foreach ($itemsRetenciones as $idx => $ret) {
                                $nombreRet = !empty($ret["nombre"]) ? " (" . str_replace("|", "-", $ret["nombre"]) . ")" : "";
                                $codRet = !empty($ret["codigo"]) ? "Cód: " . $ret["codigo"] . " " : "";
                                $cabeceraAuditoria[] = "Retención " . ($idx + 1) . "|" . $codRet . $nombreRet . " [ID: " . $ret["idretencion"] . "] - " . $ret["porcentaje"] . "%: " . formatNum($ret["valor"], 2);
                            }
                        }

                        $info = [
                            "cabecera" => $cabeceraAuditoria,
                            "detalle" => [
                                "columnas" => [
                                    "Cuenta",
                                    "Sección presupuestal",
                                    "BPIM",
                                    "Fuente",
                                    "Producto/Servicio",
                                    "Indicador",
                                    "Sector",
                                    "Vigencia gasto",
                                    "Medio pago",
                                    "Valor",
                                    "Destino compra",
                                    "Cuenta débito",
                                    "Cuenta crédito",
                                    "Contabiliza"
                                ],
                                "contenido" => $infoDetalle
                            ]
                        ];

                        HelperVarios::auditoria($id, 'editar', "Radicar destino de compra", $info);
                    } catch (\Throwable $th) {
                        // Si falla la auditoría, no impedir la respuesta de éxito
                    }

                    $arrResponse = [
                        "status" => true,
                        "msg" => "Se ha actualizado con éxito.",
                        "id" => $id
                    ];
                } else {
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No fue posible actualizar el registro."
                    ];
                }
            } catch (Exception $e) {
                $arrResponse = [
                    "status" => false,
                    "msg" => "Error al actualizar el registro: " . $e->getMessage()
                ];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataSearch()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $filtros = [
                "codigo" => strClean($this->request["codigo"] ?? ""),
                "rp" => strClean($this->request["rp"] ?? ""),
                "objeto" => strClean($this->request["objeto"] ?? ""),
                "tercero" => strClean($this->request["tercero"] ?? ""),
                "fecha_inicial" => strClean($this->request["fecha_inicial"] ?? ""),
                "fecha_final" => strClean($this->request["fecha_final"] ?? ""),
                "estado" => strClean($this->request["estado"] ?? "")
            ];

            $limite_pagina = $this->request["limite_pagina"] ?? 25;
            $pagina_actual = intval($this->request["pagina_actual"] ?? 1);

            $request = $this->model->getDataSearch($pagina_actual, $limite_pagina, $filtros);
            $total_paginas = $request['total'];

            $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas + 1);

            $arrResponse = array(
                "data" => $request["data"],
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $total_paginas,
                "total_registros" => $request["total_registros"]
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function anular()
    {
        if (checkPermiso("u", "contabilidad/procesos/radicar-destino/buscar")) {
            $id = intval($this->request["id"] ?? 0);
            if ($id <= 0) {
                echo json_encode(["status" => false, "msg" => "Identificador no válido."], JSON_UNESCAPED_UNICODE);
                die();
            }

            $radicado = $this->model->getRadicadoById($id);
            if (empty($radicado)) {
                echo json_encode(["status" => false, "msg" => "El radicado no fue encontrado."], JSON_UNESCAPED_UNICODE);
                die();
            }

            if ($radicado["estado"] !== "S") {
                echo json_encode(["status" => false, "msg" => "El radicado ya se encuentra anulado."], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Validar en tesoordenpago con el RP y la vigencia que no exista orden de pago con estado 'S' o 'P'
            $tieneOrdenes = $this->model->tieneOrdenesPagoActivasOPagadas($radicado["rp"], $radicado["vigencia"]);
            if ($tieneOrdenes) {
                echo json_encode([
                    "status" => false,
                    "msg" => "No es posible anular el radicado porque tiene órdenes de pago asociadas en estado activo o pagado."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            $anulado = $this->model->anularRadicado($id);
            if ($anulado) {
                try {
                    if (empty($_SESSION['info']['id']) && !empty($_SESSION['id'])) {
                        $_SESSION['info']['id'] = $_SESSION['id'];
                    }
                    if (empty($_SESSION['permisos']['modulo'])) {
                        $_SESSION['permisos']['modulo'] = 1;
                        $_SESSION['permisos']['id_opcion'] = 927;
                        $_SESSION['permisos']['nombre'] = 'Radicar destino de compra';
                    }

                    $info = [
                        "cabecera" => [
                            "Consecutivo|" . $radicado["id"],
                            "Vigencia RP|" . $radicado["vigencia"],
                            "Registro Presupuestal (RP)|" . $radicado["rp"],
                            "Fecha RP|" . (!empty($radicado["fecha"]) ? HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $radicado["fecha"]]) : ""),
                            "Tercero|" . $radicado["tercero"],
                            "Valor RP|" . formatNum($radicado["valor"], 2),
                            "Objeto|" . str_replace("|", "-", $radicado["detalle"]),
                            "Estado anterior|Activo",
                            "Nuevo estado|Anulado"
                        ]
                    ];
                    HelperVarios::auditoria($id, 'anular', "Radicar destino de compra", $info);
                } catch (\Throwable $th) {
                    // Auditoría no bloqueante
                }

                $arrResponse = [
                    "status" => true,
                    "msg" => "El radicado ha sido anulado con éxito."
                ];
            } else {
                $arrResponse = [
                    "status" => false,
                    "msg" => "No fue posible anular el radicado."
                ];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
