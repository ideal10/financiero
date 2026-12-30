<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Http\Controllers\Controller;

class SalidaNoContableController extends Controller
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
                "buscar" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/salida-no-contable/buscar'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/salida-no-contable/crear']
            ];
            $data['titulo_pagina'] = 'Salida no contable';
            $data['nombre_tipo_pagina'] = 'Crear';
            $data['tipo_pagina'] = 1;
            $data['modulo'] = 'inve';
            $data['vue'] = true;
            $data['js'] = '/Almacen/Movimientos/salida_no_contable.js';
            $this->view->getView($this, "Almacen/Movimientos/SalidaNoContable/salida-no-contable-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/salida-no-contable/crear'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/salida-no-contable/buscar'],
                "excel" => ["mostrar" => false, "funcion" => "exportData('excel')"]
            ];
            $data['titulo_pagina'] = 'Salida no contable';
            $data['nombre_tipo_pagina'] = 'Buscar';
            $data['tipo_pagina'] = 3;
            $data['modulo'] = 'inve';
            $data['vue'] = true;
            $data['js'] = '/Almacen/Movimientos/salida_no_contable.js';
            $this->view->getView($this, "Almacen/Movimientos/SalidaNoContable/salida-no-contable-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $arrParams = explode(",", $consecutivo);
            $intId = $arrParams[0];

            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/salida-no-contable/crear'],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/almacen/movimientos/salida-no-contable/buscar'],
                "ventana" => ["mostrar" => true],
                "pdf" => ["mostrar" => true, "funcion" => "pdf($intId)"],
                "anular" => ["mostrar" => true, "funcion" => "anularItem($intId)"],
            ];
            $data['titulo_pagina'] = 'Salida no contable';
            $data['nombre_tipo_pagina'] = 'Ver';
            $data['tipo_pagina'] = 2;
            $data['modulo'] = 'inve';
            $data['vue'] = true;
            $data['js'] = '/Almacen/Movimientos/salida_no_contable.js';
            $data['consecutivo'] = $consecutivo;
            $this->view->getView($this, "Almacen/Movimientos/SalidaNoContable/salida-no-contable-ver", $data, true);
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

            $data['titulo_pagina'] = "SALIDA NO CONTABLE";
            $data['modulo'] = "ALMACEN";
            $data['nombre_archivo'] = "salida_almacen_no_contable_" . $id;
            $data['data'] = $request;
            $data['consecutivo'] = $id;
            $this->view->getView($this, "Almacen/Movimientos/SalidaNoContable/salida-no-contable-pdf", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /* --------------------------
            MÉTODOS API
    --------------------------- */

    public function getDataCreate()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $arrResponse = [
                "bodegas" => $this->model->getAllBodegas(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getInitialDataCreate()
    {
        $this->getDataCreate();
    }

    public function getDataArticulos()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $bodega_id = $this->request["bodega_id"] ?? "";
            $arrResponse = [
                "articulos" => $this->model->getAllArticulos($bodega_id),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getTerceros()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $txtSearch = $this->request["search_text"] ?? "";
            $limitePagina = (int) ($this->request["limite_pagina"] ?? 25);
            $paginaActual = (int) ($this->request["pagina_actual"] ?? 1);
            $request = $this->model->getAllTerceros($txtSearch, $limitePagina, $paginaActual);
            $total_paginas = $request['total'];
            $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $total_paginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        if (checkPermiso("w", "inve-menu-registro-no-contable")) {
            $items = [];
            $form = [
                "consecutivo" => $this->model->getConsecKardex(2),
                "fecha" => $this->request["fecha"] ?? "",
                "valor_total" => (float) round($this->request["valor_total"] ?? 0, 2),
                "observaciones" => ucfirst(mb_strtolower(strClean(replaceChar($this->request["observaciones"] ?? "")))),
                "tercero_destinatario" => $this->request['tercero_destinatario'] ?? ""
            ];

            $data = is_array($this->request["items"] ?? null) ? $this->request["items"] : json_decode($this->request["items"] ?? "[]", true);

            foreach ($data as $key => $d) {
                $items[$key]["cod_articulo"] = (string) ($d["codigo"] ?? "");
                $items[$key]["modelo"] = (string) ($d["modelo"] ?? "");
                $items[$key]["bodega"] = (string) ($d["codigoBodega"] ?? "");
                $items[$key]["cantidad_salida"] = (int) ($d["cantidad"] ?? $d["cantidadSalida"] ?? 0);
                $items[$key]["valor_unitario"] = (float) round($d["valorUnitario"] ?? 0, 2);
                $items[$key]["valor_total"] = (float) round($d["valorSubTotal"] ?? 0, 2);
            }

            $id = (int) $this->model->insertSalidaNoContable($form);
            if (!($id > 0)) {
                $arrResponse = ['status' => false, 'msg' => 'Error al guardar el registro.'];
            } else {
                $request = $this->model->insertSalidaNoContableDet($id, $items);
                if (!$request) {
                    $arrResponse = ['status' => false, 'msg' => 'Error al guardar el detalle del registro.'];
                } else {
                    $arrResponse = ['status' => true, 'msg' => 'Registro guardado correctamente.', 'id' => $id];
                }
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataSearch()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $txt_search = strClean(replaceChar($this->request["txt_search"] ?? ""));
            $fecha_ini = $this->request["fecha_ini"] ?? "";
            $fecha_fin = $this->request["fecha_fin"] ?? "";
            $limite_pagina = (int) ($this->request["limite_pagina"] ?? 25);
            $pagina_actual = (int) ($this->request["pagina_actual"] ?? 1);

            $request = $this->model->getDataSearch($pagina_actual, $limite_pagina, $fecha_ini, $fecha_fin, $txt_search);
            $total_paginas = $request['total'];
            $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas + 1);

            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $total_paginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getInitialDataSearch()
    {
        $this->getDataSearch();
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

            $request = $this->model->anulaSalidaNoContable($id);
            if (!$request) {
                $arrResponse = ['status' => false, 'msg' => 'Error al anular el registro.'];
            } else {
                $arrResponse = ['status' => true, 'msg' => 'Registro anulado correctamente.'];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataView()
    {
        if (checkPermiso("r", "inve-menu-registro-no-contable")) {
            $id = (int) ($this->request["id"] ?? 0);
            $request = $this->model->getDataView($id);

            $arrResponse = [
                "data_cab" => $request["data_cab"] ?? [],
                "data_det" => $request["data_det"] ?? [],
                "consecutivos" => $request["consecs"] ?? [],
                "bodegas" => $this->model->getAllBodegas()
            ];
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

            $registroActual = $this->model->getSalidaNoContableById($id);
            if (empty($registroActual)) {
                echo json_encode(['status' => false, 'msg' => 'El registro a actualizar no existe.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            if ($registroActual["estado"] == "N") {
                echo json_encode(['status' => false, 'msg' => 'No se puede modificar un registro anulado.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $data = is_array($this->request["items"] ?? null) ? $this->request["items"] : json_decode($this->request["items"] ?? "[]", true);
            if (empty($data)) {
                echo json_encode(['status' => false, 'msg' => 'Debe ingresar al menos un detalle.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $fecha = $this->request["fecha"] ?? '';
            $observaciones = ucfirst(mb_strtolower(strClean(replaceChar($this->request["observaciones"] ?? ''))));
            $tercero_destinatario = strClean(replaceChar($this->request["tercero_destinatario"] ?? ''));
            $valor_total = (float) round($this->request["valor_total"] ?? 0, 2);

            if (empty($fecha) || empty($observaciones)) {
                echo json_encode(['status' => false, 'msg' => 'Los campos con (*) en Cabecera son obligatorios.'], JSON_UNESCAPED_UNICODE);
                die();
            }

            $form = [
                "id" => $id,
                "fecha" => $fecha,
                "valor_total" => $valor_total,
                "observaciones" => $observaciones,
                "tercero_destinatario" => $tercero_destinatario
            ];

            $items = [];
            foreach ($data as $key => $d) {
                $items[$key]["cod_articulo"] = (string) ($d["codigo"] ?? $d["cod_articulo"] ?? "");
                $items[$key]["nombre"] = (string) ($d["nombre"] ?? $d["nombre_articulo"] ?? "");
                $items[$key]["modelo"] = (string) ($d["modelo"] ?? "");
                $items[$key]["bodega"] = (string) ($d["codigoBodega"] ?? $d["bodega"] ?? "");
                $items[$key]["cantidad_salida"] = (int) ($d["cantidad"] ?? $d["cantidadSalida"] ?? 0);
                $items[$key]["valor_unitario"] = (float) round($d["valorUnitario"] ?? $d["valor_unitario"] ?? 0, 2);
                $items[$key]["valor_total"] = (float) round($d["valorSubTotal"] ?? $d["valor_total"] ?? 0, 2);
            }

            $validaStock = $this->model->validarStockActualizacionSalida($id, $items);
            if (!$validaStock["status"]) {
                echo json_encode([
                    'status' => false,
                    'msg' => $validaStock["msg"]
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            $result = $this->model->updateSalidaNoContableCompleto($form, $items);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
