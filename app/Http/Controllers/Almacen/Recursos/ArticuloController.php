<?php

namespace App\Http\Controllers\Almacen\Recursos;

use App\Http\Controllers\Controller;

class ArticuloController extends Controller
{
    protected ?array $request; // Propiedad para guardar los datos que viene de Axios

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:almacen/recursos/articulo/buscar');
        if (empty($_SESSION['cedulausu'])) {
            header("location: " . URL);
            exit;
        }
        $raw = file_get_contents('php://input');
        $this->request = json_decode($raw, true);
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w", "almacen/recursos/articulo/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/almacen/recursos/articulo/buscar"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/almacen/recursos/articulo/crear"],
            ];
            $data['titulo_pagina'] = "Articulos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "inve";
            $data['vue'] = true;
            $data['js'] = "/Almacen/Recursos/articulo.js";
            $this->view->getView($this, "Almacen/Recursos/Articulo/articulo-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "almacen/recursos/articulo/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/almacen/recursos/articulo/crear"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/almacen/recursos/articulo/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Articulos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "inve";
            $data['vue'] = true;
            $data['js'] = "/Almacen/Recursos/articulo.js";
            $this->view->getView($this, "Almacen/Recursos/Articulo/articulo-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("u", "almacen/recursos/articulo/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/almacen/recursos/articulo/crear"],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/almacen/recursos/articulo/buscar"],
            ];
            $data['titulo_pagina'] = "Articulos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "inve";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/Almacen/Recursos/articulo.js";
            $this->view->getView($this, "Almacen/Recursos/Articulo/articulo-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function getDatosInicialesCrear()
    {
        $arrResponse = [
            "unidades_medida" => $this->model->getAllUnidadesMedida(),
            "grupos_inventario" => $this->model->getGruposInventario()
        ];

        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }

    public function getCatalogoUnspsc()
    {
        $search = strClean($this->request['search']);
        $limitePagina = $this->request['limite_pagina'];
        $paginaActual = $this->request['pagina_actual'];
        $result = $this->model->getCatalogoUnspscNivel5($paginaActual, $limitePagina, $search);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getDescripcionUnspsc()
    {
        $codigo = (int) replaceChar(strClean($this->request['codigo']));
        $result = $this->model->getDescripcionUnspsc($codigo);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getConsecutivo()
    {
        $grupoInventario = (int) $this->request['grupo_inventario'];
        $consecutivo = $this->model->getConsecutivo($grupoInventario);
        echo json_encode($consecutivo, JSON_UNESCAPED_UNICODE);
    }

    public function save()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        $dataArticulo = $this->request['articulo'];
        $errores = validator()->validate([
            "unspsc" => "required|numeric; codigo UNSPSC",
            "descripcion" => "required|string; descripcion de UNSPSC",
            "unidad_medida" => "required|string; unidad de medida",
            "grupo_inventario" => "required|numeric; grupo de inventario",
            "consecutivo" => "required|numeric; consecutivo"
        ], $dataArticulo)->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $dataArticulo['descripcion'] = setNormalizarTexto($dataArticulo['descripcion']);

        $request = $this->model->saveArticulo($dataArticulo);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }

    public function getDataArticulo()
    {
        $codigoArticulo = (int) $this->request['codigo_articulo'];
        $result = $this->model->getArticuloByCodigo($codigoArticulo);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getAllArticulos()
    {
        $dataArticulos = $this->model->getAllArticulos($this->request['filtro_busqueda'], (int) $this->request['limite_pagina'], (int) $this->request['pagina_actual']);
        echo json_encode($dataArticulos, JSON_UNESCAPED_UNICODE);
    }

    public function update()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        $dataArticulo = $this->request['articulo'];
        $errores = validator()->validate([
            "unspsc" => "required|numeric; codigo UNSPSC",
            "descripcion" => "required|string; descripcion de UNSPSC",
            "unidad_medida" => "required|string; unidad de medida",
            "grupo_inventario" => "required|numeric; grupo de inventario",
            "consecutivo" => "required|numeric; consecutivo"
        ], $dataArticulo)->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $dataArticulo['descripcion'] = setNormalizarTexto($dataArticulo['descripcion']);

        $request = $this->model->updateArticulo($dataArticulo);

        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }
}
