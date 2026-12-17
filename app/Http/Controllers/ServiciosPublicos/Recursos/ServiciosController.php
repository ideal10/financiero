<?php

namespace App\Http\Controllers\ServiciosPublicos\Recursos;

use App\Http\Controllers\Controller;

class ServiciosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/recursos/servicios/buscar');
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
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/servicios/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/servicios/crear"],
            ];
            $data['titulo_pagina'] = "Servicios";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/servicios.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Servicios/servicios-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/servicios/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/servicios/buscar"],
            ];
            $data['titulo_pagina'] = "Servicios";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/servicios.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Servicios/servicios-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/servicios/crear"],
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/servicios/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Servicios";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Recursos/servicios.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Servicios/servicios-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getDataCreate()
    {
        if (!empty($_SESSION)) {
            $arrResponse = [
                "centro_costos" => getAllCentroCostos(),
                "dependencias" => getSeccionesPresupuestales(),
                "conceptos_cargo_fijo" => getConceptoContable(10, 'SS'),
                "conceptos_consumo" => getConceptoContable(10, 'CL'),
                "conceptos_sub_cargo_fijo" => getConceptoContable(10, 'SB'),
                "conceptos_sub_consumo" => getConceptoContable(10, 'SB'),
                "conceptos_contribucion" => getConceptoContable(10, 'SC'),
                "conceptos_intereses" => getConceptoContable(10, 'SM'),
                "conceptos_acuerdo_pago" => getConceptoContable(10, 'AP'),
                "conceptos_anticipos" => getConceptoContable(10, 'SA'),
                "cuentas_presupuestales" => $this->model->cuentasPresupuestales(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataFuentes()
    {
        if (!empty($_SESSION)) {
            $data = [
                'search_fuente' => strClean($_POST['search']),
                'limite_pagina' => $_POST['limite_pagina'],
                'pagina_actual' => $_POST['pagina_actual']
            ];

            $request = $this->model->fuentesPresupuestales($data);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $data['pagina_actual'] - floor(CANT_BTNS / 2));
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

    public function getDataCpc()
    {
        if (!empty($_SESSION)) {
            $data = [
                'search_cpc' => strClean($_POST['search']),
                'ultimo_digito' => $_POST['ultimo_digito'],
                'limite_pagina' => $_POST['limite_pagina'],
                'pagina_actual' => $_POST['pagina_actual']
            ];
            $request = $this->model->cpcServicios($data);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $data['pagina_actual'] - floor(CANT_BTNS / 2));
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

    public function save()
    {
        if (!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "codigo" => "required|numeric|min:0;código de servicio",
                "nombre_servicio" => "required|string;nombre de servicio",
                "centro_costo" => "required|;centro de costo",
                "unidad_medida" => "required|; unidad de medida",
                "cargo_fijo" => "required|; cargo fijo",
                "consumo" => "required|; consumo",
                "sub_cargo_fijo" => "required|; subsidio cargo fijo",
                "sub_consumo" => "required|; subsidio consumo",
                "contribucion" => "required|; contribucion",
                "interes_moratorio" => "required|; interes moratorio",
                "acuerdo_pago" => "required|; acuerdo de pago",
                "dependencia" => "required|; dependencia",
                "cuenta_presupuestal" => "required|string; cuenta presupuestal",
                "codigo_fuente" => "required|string; codigo de fuente"
            ], $data)->getErrors();

            if (!empty($errores)) {
                $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
            } else {
                $validaCodigoServicio = 0;
                if ($_POST['intPageVal'] == 1) {
                    $validaCodigoServicio = $this->model->existeCodigoServicio($data['codigo']);
                }
                if ($validaCodigoServicio != 0) {
                    $arrResponse = ["status" => false,"msg" => "El código de servicio ya esta en uso"];
                } else {
                    $requestSave = $this->model->saveServicio($data);
                    if (!($requestSave > 0)) {
                        $arrResponse = ["status" => false,"msg" => "Error al guardar, intente de nuevo"];
                    } else {
                        $arrResponse = ["status" => true,"msg" => "Guardado de servicio con exito", "id" => $requestSave];
                    }
                }
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDataSearch()
    {
        if (!empty($_SESSION)) {
            $arrResponse = [
                "data" => $this->model->servicios(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function anular()
    {
        if (!empty($_SESSION)) {
            $codigo = $_POST['codigo'];
            $requestAnular = $this->model->anulaServicio($codigo);

            if (!($requestAnular > 0)) {
                $arrResponse = ["status" => false,"msg" => "Error al anular el servicio, intente de nuevo"];


            } else {
                $arrResponse = ["status" => true,"msg" => "Servicio ha sido anulado con exito"];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataView()
    {
        if (!empty($_SESSION)) {
            $codigo = $_POST['codigo'];
            $arrResponse = [
                "data" => $this->model->getDataServicio($codigo), "consecutivos" => getConsecutivos('srvservicios', 'id')
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
