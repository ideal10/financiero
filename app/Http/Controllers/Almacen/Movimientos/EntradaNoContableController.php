<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Http\Controllers\Controller;
use HelperVarios;

class EntradaNoContableController extends Controller
{
    private $request;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:inve-menu-registro-no-contable');
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
        $raw = file_get_contents('php://input');
        $this->request = json_decode($raw, true);
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w", "inve-menu-registro-no-contable")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/entrada-no-contable/buscar'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/entrada-no-contable/crear']
            ];
            $data['titulo_pagina'] = 'Entrada no contable';
            $data['nombre_tipo_pagina'] = 'Crear';
            $data['tipo_pagina'] = 1;
            $data['modulo'] = 'inve';
            $data['vue'] = true;
            $data['js'] = '/Almacen/Movimientos/entrada_no_contable.js';
            $this->view->getView($this, "Almacen/Movimientos/EntradaNoContable/entrada-no-contable-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/entrada-no-contable/crear'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/entrada-no-contable/buscar'],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"]
            ];
            $data['titulo_pagina'] = 'Entrada no contable';
            $data['nombre_tipo_pagina'] = 'Buscar';
            $data['tipo_pagina'] = 3;
            $data['modulo'] = 'inve';
            $data['vue'] = true;
            $data['js'] = '/Almacen/Movimientos/entrada_no_contable.js';
            $this->view->getView($this, "Almacen/Movimientos/EntradaNoContable/entrada-no-contable-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("u", "inve-menu-registro-no-contable")) {
            $arrParams = explode(",", $consecutivo);
            $intId = $arrParams[0];

            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/entrada-no-contable/crear'],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/entrada-no-contable/buscar'],
                "ventana" => ["mostrar" => true],
                "pdf" => ["mostrar" => true, "funcion" => "pdf($intId)"],
                "anular" => ["mostrar" => true,"funcion" => "anularItem($intId)"],
            ];
            $data['titulo_pagina'] = 'Entrada no contable';
            $data['nombre_tipo_pagina'] = 'Ver';
            $data['tipo_pagina'] = 2;
            $data['modulo'] = 'inve';
            $data['vue'] = true;
            $data['js'] = '/Almacen/Movimientos/entrada_no_contable.js';
            $data['consecutivo'] = $consecutivo;
            $this->view->getView($this, "Almacen/Movimientos/EntradaNoContable/entrada-no-contable-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function pdf(string $identificador = '')
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $id = intval($identificador);
            $request = $this->model->getDataView($id);

            $data['titulo_pagina'] = "ENTRADA NO CONTABLE";
            $data['modulo'] = "ALMACEN";
            $data['nombre_archivo'] = "entrada_almacen_no_contable_".$id;
            $data['data'] = $request;
            $data['consecutivo'] = $id;
            $this->view->getView($this, "Almacen/Movimientos/EntradaNoContable/entrada-no-contable-pdf", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* Métodos API: añade aquí setData(), getData(), etc. */

    public function getDataCreate()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $vigencia = strtoupper($this->request["vigencia"]);
            $arrResponse = [
                "rps" => $this->model->getAllRps($vigencia),
                "bodegas" => $this->model->getAllBodegas()
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataArticulos()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $txt_search = $this->request["txt_search"];
            $limite_pagina = $this->request["limite_pagina"];
            $pagina_actual = $this->request["pagina_actual"];
            $request = $this->model->getAllArticulos($txt_search, $pagina_actual, $limite_pagina);
            $total_paginas = $request['total'];
            $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas + 1);

            $arrResponse = [
                "articulos" => $request["data"],
                "start_page" => $startPage,"limit_page" => $limitPages,"total_pages" => $total_paginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getArticulosContrato()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $codigoCdp = $this->request['codigo_cdp'];
            $codigoRp = $this->request['codigo_rp'];
            $vigencia = $this->request['vigencia'];

            $articulos = $this->model->getArticulosRegistroContrato($vigencia, $codigoCdp, $codigoRp);

            if ($articulos == false) {
                $arrResponse = ['status' => false];
            } else {
                $arrResponse = ['status' => true, 'data' => $articulos];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        if (checkPermiso("w", "inve-menu-registro-no-contable")) {
            $data = $this->request["items"];

            $form = [
                "consecutivo" => $this->model->getConsecKardex(1),
                "fecha" => $this->request["fecha"],
                "rp" => (int) $this->request["rp"],
                "vig_rp" => $this->request["vigencia_rp"],
                "valor_total" => round($this->request["valor_total"], 2),
                "observaciones" => ucfirst(mb_strtolower(strClean(replaceChar($this->request["observaciones"]))))
            ];

            foreach ($data as $key => $item) {
                $items[$key]["cod_articulo"] = $item["codigo"];
                $items[$key]["bodega"] = $item["codigoBodega"];
                $items[$key]["marca"] = strClean(replaceChar($item["marca"]));
                $items[$key]["modelo"] = strClean(replaceChar($item["modelo"]));
                $items[$key]["serie"] = strClean(replaceChar($item["serie"]));
                $items[$key]["cantidad_entrada"] = (int) $item["cantidad"];
                $items[$key]["valor_unitario"] = round($item["valorUnitario"], 2);
                $items[$key]["valor_total"] = round($item["valorSubTotal"], 2);
            }
            $id = (int) $this->model->saveRegistroNoContable($form);
            if (!($id > 0)) {
                $arrResponse = ['status' => false, 'msg' => 'Error al guardar el registro.'];
            } else {
                $request = $this->model->saveRegistroNoContableDet($id, $items);
                if (!$request) {
                    $arrResponse = ['status' => false, 'msg' => 'Error al guardar el registro.'];
                } else {
                    $arrResponse = ['status' => true, 'msg' => 'Registro guardado correctamente.', 'id' => $id];
                    /* Auditoria */
                    $infoDetalle = [];
                    foreach ($items as $item) {
                        $infoDetalle[] = $item["cod_articulo"].
                        "|".$item["bodega"].
                        "|".$item["marca"].
                        "|".$item["modelo"].
                        "|".$item["serie"].
                        "|".$item["cantidad_entrada"].
                        "|".formatNum($item["valor_unitario"], 2).
                        "|".formatNum($item["valor_total"], 2);
                    }
                    $consecutivo = $this->model->getConsecutivoMovimiento($id);
                    $info = [
                        "cabecera" => [
                            "Consecutivo|".$consecutivo,
                            "Fecha de documento|".HelperVarios::setFecha(["formato" => "d/m/Y","fecha" => $form["fecha"]]),
                            "Observaciones|".$form["observaciones"],
                            "RP|".$form["vig_rp"]."-".$form["rp"],
                            "Valor total|".formatNum($form["valor_total"], 2)
                        ],
                        "detalle" => [
                            "columnas" => ["Código articulo","Bodega","Marca","Modelo","Serie","Cantidad entrada","Valor unitario","Valor total"],
                            "contenido" => $infoDetalle,
                        ]
                    ];
                    HelperVarios::auditoria($consecutivo, 'crear', "", $info);
                }
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataSearch()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $txt_search = $this->request["txt_search"];
            $fecha_ini = $this->request["fecha_ini"];
            $fecha_fin = $this->request["fecha_fin"];
            $searchEstado = $this->request["search_estado"];
            $limite_pagina = (int) $this->request["limite_pagina"];
            $pagina_actual = (int) $this->request["pagina_actual"];
            $searchRp = (int) $this->request["search_rp"];
            $request = $this->model->getDataSearch($pagina_actual, $limite_pagina, $fecha_ini, $fecha_fin, $txt_search, $searchEstado, $searchRp);

            $total_paginas = $request['total'];
            $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas + 1);

            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $startPage,"limit_page" => $limitPages,"total_pages" => $total_paginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function anular()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        if (checkPermiso("u", "inve-menu-registro-no-contable")) {
            $id = (int) ($this->request["id"] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => false, 'msg' => 'Identificador de registro no válido.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $validacion = $this->model->validaAnular($id);

            if (!$validacion) {
                $arrResponse = ['status' => false, 'msg' => 'Debes anular primero la salida!'];
            } else {
                $dataRegistro = $this->model->getDataView($id);
                $request = $this->model->anularRegistroNoContable($id);
                if (!$request) {
                    $arrResponse = ['status' => false, 'msg' => 'Error al anular el registro.'];
                } else {
                    /* Auditoria */
                    $items = $dataRegistro["data_det"] ?? [];
                    $infoDetalle = [];
                    foreach ($items as $item) {
                        $infoDetalle[] = $item["cod_articulo"].
                        "|".$item["bodega"].
                        "|".$item["marca"].
                        "|".$item["modelo"].
                        "|".$item["serie"].
                        "|".$item["cantidad_entrada"].
                        "|".formatNum($item["valor_unitario"], 2).
                        "|".formatNum($item["valor_total"], 2);
                    }
                    $cab = $dataRegistro["data_cab"] ?? [];
                    $consecutivo = $cab["consecutivo"] ?? $this->model->getConsecutivoMovimiento($id);
                    $info = [
                        "cabecera" => [
                            "Consecutivo|" . $consecutivo,
                            "Fecha de documento|" . HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $cab["fecha"]]),
                            "Observaciones|" . $cab["observaciones"],
                            "RP|" . $cab["vig_rp"] . "-" . $cab["rp"],
                            "Valor total|" . formatNum($cab["valor_total"], 2)
                        ],
                        "detalle" => [
                            "columnas" => ["Código articulo", "Bodega", "Marca", "Modelo", "Serie", "Cantidad entrada", "Valor unitario", "Valor total"],
                            "contenido" => $infoDetalle,
                        ]
                    ];
                    HelperVarios::auditoria($consecutivo, 'anular', "", $info);
                    $arrResponse = ['status' => true, 'msg' => 'Registro anulado correctamente.'];
                }
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        if (checkPermiso("u", "inve-menu-registro-no-contable")) {
            $id = (int) ($this->request["id"] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => false, 'msg' => 'Identificador de registro no válido.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $registroActual = $this->model->getRegistroNoContableById($id);
            if (empty($registroActual)) {
                echo json_encode(['status' => false, 'msg' => 'El registro a actualizar no existe.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            if ($registroActual["estado"] == "N") {
                echo json_encode(['status' => false, 'msg' => 'No se puede modificar un registro anulado.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $data = $this->request["items"] ?? [];
            if (empty($data)) {
                echo json_encode(['status' => false, 'msg' => 'Debe ingresar al menos un detalle.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $fecha = $this->request["fecha"] ?? '';
            $observaciones = ucfirst(mb_strtolower(strClean(replaceChar($this->request["observaciones"] ?? ''))));
            $rp = (int) ($this->request["rp"] ?? 0);
            $vig_rp = !empty($this->request["vigencia_rp"]) ? $this->request["vigencia_rp"] : $registroActual["vig_rp"];
            $valor_total = round((float) ($this->request["valor_total"] ?? 0), 2);

            if (empty($fecha) || empty($observaciones) || empty($rp)) {
                echo json_encode(['status' => false, 'msg' => 'Los campos con (*) en Cabecera y Registro presupuestal son obligatorios.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $form = [
                "id" => $id,
                "fecha" => $fecha,
                "rp" => $rp,
                "vig_rp" => $vig_rp,
                "valor_total" => $valor_total,
                "observaciones" => $observaciones
            ];

            $items = [];
            foreach ($data as $key => $item) {
                $items[$key]["cod_articulo"] = $item["codigo"];
                $items[$key]["bodega"] = $item["codigoBodega"];
                $items[$key]["marca"] = strClean(replaceChar($item["marca"] ?? ''));
                $items[$key]["modelo"] = strClean(replaceChar($item["modelo"] ?? ''));
                $items[$key]["serie"] = strClean(replaceChar($item["serie"] ?? ''));
                $items[$key]["cantidad_entrada"] = (int) ($item["cantidad"] ?? 0);
                $items[$key]["valor_unitario"] = round((float) ($item["valorUnitario"] ?? 0), 2);
                $items[$key]["valor_total"] = round((float) ($item["valorSubTotal"] ?? 0), 2);
            }

            // Validar que el valor total no supere el saldo disponible del RP
            $saldoDisponible = $this->model->getSaldoDisponibleRp($vig_rp, $rp, $id);
            if ($valor_total > $saldoDisponible) {
                echo json_encode([
                    'status' => false,
                    'msg' => 'El total del detalle (' . formatNum($valor_total, 2) . ') no puede ser mayor al saldo del RP (' . formatNum($saldoDisponible, 2) . ').'
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            // Validar que ningún artículo quede con saldo negativo
            $validaArticulos = $this->model->validarSaldoArticulosActualizacion($id, $items);
            if (!$validaArticulos["status"]) {
                echo json_encode([
                    'status' => false,
                    'msg' => $validaArticulos["msg"]
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            $result = $this->model->updateRegistroNoContableCompleto($form, $items);

            if (!$result["status"]) {
                $arrResponse = ['status' => false, 'msg' => $result["msg"] ?? 'Error al actualizar el registro.'];
            } else {
                /* Auditoria */
                $infoDetalle = [];
                foreach ($items as $item) {
                    $infoDetalle[] = $item["cod_articulo"].
                    "|".$item["bodega"].
                    "|".$item["marca"].
                    "|".$item["modelo"].
                    "|".$item["serie"].
                    "|".$item["cantidad_entrada"].
                    "|".formatNum($item["valor_unitario"], 2).
                    "|".formatNum($item["valor_total"], 2);
                }
                $consecutivo = $this->model->getConsecutivoMovimiento($id);
                $info = [
                    "cabecera" => [
                        "Consecutivo|" . $consecutivo,
                        "Fecha de documento|" . HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $form["fecha"]]),
                        "Observaciones|" . $form["observaciones"],
                        "RP|" . $form["vig_rp"] . "-" . $form["rp"],
                        "Valor total|" . formatNum($form["valor_total"], 2)
                    ],
                    "detalle" => [
                        "columnas" => ["Código articulo", "Bodega", "Marca", "Modelo", "Serie", "Cantidad entrada", "Valor unitario", "Valor total"],
                        "contenido" => $infoDetalle,
                    ]
                ];
                HelperVarios::auditoria($consecutivo, 'editar', "", $info);
                $arrResponse = ['status' => true, 'msg' => 'Registro actualizado correctamente.'];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['status' => false, 'msg' => 'No tiene permisos para actualizar.'], JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataView()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $id = $this->request["id"];
            $request = $this->model->getDataView($id);
            $vigencia = $request["data_cab"]["vig_rp"] ?? date('Y');

            $arrResponse = [
                "data_cab" => $request["data_cab"],
                "data_det" => $request["data_det"],
                "consecutivos" => $request["consecs"],
                "bodegas" => $this->model->getAllBodegas(),
                "rps" => $this->model->getAllRps($vigencia)
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
