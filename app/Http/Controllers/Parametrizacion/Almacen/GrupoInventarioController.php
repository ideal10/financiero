<?php

namespace App\Http\Controllers\Parametrizacion\Almacen;

use App\Http\Controllers\Controller;

class GrupoInventarioController extends Controller
{
    private $request;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/almacen/grupo-inventario/buscar');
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
        if (checkPermiso("w", "parametrizacion/almacen/grupo-inventario/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/parametrizacion/almacen/grupo-inventario/buscar'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/parametrizacion/almacen/grupo-inventario/crear'],
            ];
            $data['titulo_pagina'] = 'Grupo de inventario';
            $data['nombre_tipo_pagina'] = 'Crear';
            $data['tipo_pagina'] = 1;
            $data['modulo'] = 'para';
            $data['vue'] = true;
            $data['js'] = '/Parametrizacion/Almacen/grupo_inventario.js';
            $this->view->getView($this, "Parametrizacion/Almacen/GrupoInventario/grupo-inventario-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "parametrizacion/almacen/grupo-inventario/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/parametrizacion/almacen/grupo-inventario/crear'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/parametrizacion/almacen/grupo-inventario/buscar'],
                "excel" => ["mostrar" => false, "funcion" => "exportData('excel')"]
            ];
            $data['titulo_pagina'] = 'Grupo de inventario';
            $data['nombre_tipo_pagina'] = 'Buscar';
            $data['tipo_pagina'] = 3;
            $data['modulo'] = 'para';
            $data['vue'] = true;
            $data['js'] = '/Parametrizacion/Almacen/grupo_inventario.js';
            $this->view->getView($this, "Parametrizacion/Almacen/GrupoInventario/grupo-inventario-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r", "parametrizacion/almacen/grupo-inventario/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/parametrizacion/almacen/grupo-inventario/crear'],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/parametrizacion/almacen/grupo-inventario/buscar'],
                "ventana" => ["mostrar" => true],
                "pdf" => ["mostrar" => false, "funcion" => "exportData('pdf')"],
                "estado" => ["mostrar" => true, "funcion" => "cambioEstado()"],
            ];
            $data['titulo_pagina'] = 'Grupo de inventario';
            $data['nombre_tipo_pagina'] = 'Ver';
            $data['tipo_pagina'] = 2;
            $data['modulo'] = 'para';
            $data['vue'] = true;
            $data['js'] = '/Parametrizacion/Almacen/grupo_inventario.js';
            $data['consecutivo'] = $consecutivo;
            $this->view->getView($this, "Parametrizacion/Almacen/GrupoInventario/grupo-inventario-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /* Métodos API: añade aquí setData(), getData(), etc. */
    public function getDatosInicialesCrear()
    {
        $arrResponse = [
            "conceptos_contables" => getConceptoContable(5, 'AE'),
            "consecutivo" => searchConsec("almgrupoinv", "codigo")
        ];
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }

    public function save()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        $formGrupo = $this->request['form_grupo'];
        $errores = validator()->validate([
            "codigo" => "required; codigo",
            "nombre" => "required|string; nombre de grupo de inventario",
            "concepto_contable" => "required; concepto contable"
        ], $formGrupo)->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $requestSave = $this->model->insertGrupoInventario($formGrupo);
        echo json_encode($requestSave, JSON_UNESCAPED_UNICODE);
    }

    public function getAllGruposInventario()
    {
        $request = $this->model->getAllGruposInventario($this->request['filtro_busqueda'], (int) $this->request['limite_pagina'], (int) $this->request['pagina_actual']);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }

    public function getDatosInicialesVer()
    {
        $codigo = (int) $this->request['codigo'];
        $request = $this->model->getGrupoInventarioByCodigo($codigo);

        $arrResponse =  [
            "data_grupo" => $request,
            "consecutivos" => getConsecutivos("almgrupoinv", "codigo")
        ];

        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }

    public function update()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        $formGrupo = $this->request['form_grupo'];
        $errores = validator()->validate([
            "codigo" => "required; codigo",
            "nombre" => "required|string; nombre de grupo de inventario",
            "concepto_contable" => "required; concepto contable"
        ], $formGrupo)->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $request = $this->model->updateGrupoInventario($formGrupo);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }

    public function cambioEstado()
    {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        $codigo = (int) $this->request['codigo'];
        $estado = (string) $this->request['estado'];
        $request = $this->model->updateCambioEstado($codigo, $estado);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }
}
