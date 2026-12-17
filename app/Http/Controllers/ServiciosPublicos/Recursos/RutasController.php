<?php

namespace App\Http\Controllers\ServiciosPublicos\Recursos;

use App\Http\Controllers\Controller;

class RutasController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/recursos/rutas/buscar');
        if (empty($_SESSION)) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/rutas/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/rutas/crear"],
            ];
            $data['titulo_pagina'] = "Rutas";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/rutas.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Rutas/rutas-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/rutas/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/rutas/buscar"],
            ];
            $data['titulo_pagina'] = "Rutas";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/rutas.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Rutas/rutas-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/rutas/crear"],
                "guardar" => ["mostrar" => true,"funcion" => "update()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/rutas/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Rutas";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Recursos/rutas.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Rutas/rutas-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function save()
    {
        if (!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "nombre_ruta" => "required|string;nombre ruta"
            ], $data)->getErrors();

            if (!empty($errores)) {
                $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
            } else {
                $data['nombre_ruta'] = replaceChar(strClean($data['nombre_ruta']));
                $requestId = $this->model->insertRuta($data['nombre_ruta'], $data['estado']);
                if (!($requestId > 0)) {
                    $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar la información."];
                } else {
                    $arrResponse = ["status" => true,"msg" => "Los datos se han guardado correctamente.", "id" => $requestId];
                }
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataSearch()
    {
        if (!empty($_SESSION)) {
            $search = strClean($_POST['search']);
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = $this->model->getAllRutas($search, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $paginaInicial,"limit_page" => $limitePaginas,"total_pages" => $totalPaginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function actualizaEstado()
    {
        if (!empty($_SESSION)) {
            $id = $_POST['id'];
            $estado = $_POST['estado'] == 'S' ? 'N' : 'S';

            $requestEstado = $this->model->actualizaEstadoRuta($id, $estado);
            if (!($requestEstado > 0)) {
                $arrResponse = ["status" => false,"msg" => "Error al actualizar el estado"];
            } else {
                $arrResponse = ["status" => true];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataVer()
    {
        if (!empty($_SESSION)) {
            $id = $_POST['id'];

            $requestRuta = $this->model->getRutaById($id);

            $arrResponse = ["ruta" => $requestRuta, "consecutivos" => getConsecutivos('srvrutas', 'id')];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update()
    {
        if (!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "id" => "required|int; codigo",
                "nombre_ruta" => "required|string;nombre ruta"
            ], $data)->getErrors();

            if (!empty($errores)) {
                $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
            } else {
                $data['nombre_ruta'] = replaceChar(strClean($data['nombre_ruta']));
                $requestUpdate = $this->model->updateRutaById($data['id'], $data['nombre_ruta']);
                if (!($requestUpdate > 0)) {
                    $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar la información."];
                } else {
                    $arrResponse = ["status" => true,"msg" => "Los datos se han guardado correctamente."];
                }
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
