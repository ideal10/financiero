<?php

namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Http\Controllers\Controller;

class SeccionesPresupuestalesController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/presupuesto/secciones-presupuestales/buscar');
        if (!isset($_SESSION['login'])) {
            header('Location: '.URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/parametrizacion/presupuesto/secciones-presupuestales/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/para-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/parametrizacion/presupuesto/secciones-presupuestales/crear"],
            ];
            $data['titulo_pagina'] = "Secciones presupuestales";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "para";
            $data['vue'] = true;
            $data['js'] = "/Parametrizacion/Presupuesto/secciones_presupuestales.js";
            $this->view->getView($this, "Parametrizacion/Presupuesto/SeccionesPresupuestales/secciones-presupuestales-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/parametrizacion/presupuesto/secciones-presupuestales/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/para-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/parametrizacion/presupuesto/secciones-presupuestales/buscar"],
            ];
            $data['titulo_pagina'] = "Secciones presupuestales";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "para";
            $data['vue'] = true;
            $data['js'] = "/Parametrizacion/Presupuesto/secciones_presupuestales.js";
            $this->view->getView($this, "Parametrizacion/Presupuesto/SeccionesPresupuestales/secciones-presupuestales-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/parametrizacion/presupuesto/secciones-presupuestales/crear"],
                "guardar" => ["mostrar" => checkPermiso("u"),"funcion" => "update()"],
                "buscar" => ["mostrar" => true,"url" => URL."/parametrizacion/presupuesto/secciones-presupuestales/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/para-principal"],
            ];
            $data['titulo_pagina'] = "Secciones presupuestales";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "para";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/Parametrizacion/Presupuesto/secciones_presupuestales.js";
            $this->view->getView($this, "Parametrizacion/Presupuesto/SeccionesPresupuestales/secciones-presupuestales-ver", $data, true);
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
        if (checkPermiso("w")) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "codigo" => "required|string;codigo cuipo",
                "nombre" => "required|string;nombre",
                "tipo_entidad" => "required|string;tipo de entidad",
                "estado" => "required|string;estado",
            ], $data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            if ($this->model->existeCodigoCuipo($data['codigo']) <> 0) {
                error("El código CUIPO ya esta en uso en una sección presupuestal");
            }

            $data['nombre'] = replaceChar(strClean($data['nombre']));
            $requestId = $this->model->insertSeccionPresupuestal($data);

            if ($requestId < 0) {
                error("Ocurrió un error al guardar la información.");
            }

            $arrResponse = ["status" => true,"msg" => "La sección presupuestal se ha guardado correctamente.", "id" => $requestId];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataSearch()
    {
        if (checkPermiso("r")) {
            $filtro = strClean($_POST['filtro_busqueda']);
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = $this->model->getAllSeccionesPresupuestales($filtro, $limitePagina, $paginaActual);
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

    public function getDataVer()
    {
        if (checkPermiso("r")) {
            $id = $_POST['id'];

            $requestSeccion = $this->model->getSeccionPresupuestalById($id);

            $arrResponse = ["seccion" => $requestSeccion, "consecutivos" => getConsecutivos('pptouniejecu', 'id')];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update()
    {
        if (checkPermiso("u  ")) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "id" => "required;id",
                "codigo" => "required|string;codigo cuipo",
                "nombre" => "required|string;nombre",
                "tipo_entidad" => "required|string;tipo de entidad",
                "estado" => "required|string;estado",
            ], $data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            if ($this->model->existeCodigoCuipo($data['codigo'], $data['id']) <> 0) {
                error("El código CUIPO ya esta en uso en una sección presupuestal");
            }

            $data['nombre'] = replaceChar(strClean($data['nombre']));
            $requestId = $this->model->updateSeccionPresupuestal($data['id'], $data);

            if ($requestId < 0) {
                error("Ocurrió un error al guardar la información.");
            }

            $arrResponse = ["status" => true,"msg" => "La sección presupuestal se ha actualizado correctamente."];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
