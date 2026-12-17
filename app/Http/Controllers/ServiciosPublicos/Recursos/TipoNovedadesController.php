<?php

namespace App\Http\Controllers\ServiciosPublicos\Recursos;

use App\Http\Controllers\Controller;

class TipoNovedadesController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/recursos/tipo-novedades/buscar');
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
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/tipo-novedades/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/tipo-novedades/crear"],
            ];
            $data['titulo_pagina'] = "Tipo novedades";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/tipo_novedades.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/TipoNovedades/tipo-novedades-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/tipo-novedades/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/tipo-novedades/buscar"],
            ];
            $data['titulo_pagina'] = "Tipo novedades";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/tipo_novedades.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/TipoNovedades/tipo-novedades-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/tipo-novedades/crear"],
                "guardar" => ["mostrar" => true,"funcion" => "update()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/tipo-novedades/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Tipo novedades";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Recursos/tipo_novedades.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/TipoNovedades/tipo-novedades-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getDataCrear()
    {
        if (!empty($_SESSION)) {
            $dataServicios = getServicios();
            foreach ($dataServicios as &$servicio) {
                $servicio['check_aplica_cargo_fijo'] = true;
                $servicio['check_aplica_consumo'] = true;
                $servicio['check_edita_consumo'] = false;
                $servicio['lectura_consumo'] = 0;
            }
            $arrResponse = ["data_servicios" => $dataServicios];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            $dataCab = json_decode($_POST['data_cab'], true);
            $dataDet = json_decode($_POST['data_det'], true);

            $errores = validator()->validate([
                "codigo" => "numeric|min:0;código",
                "descripcion" => "required|string;descripcion",
                "estado_medidor" => "required|;estado medidor",
            ], $dataCab)->getErrors();

            if (empty($errores)) {
                if ($this->model->existeCodigoObservacion($dataCab['codigo']) == false) {
                    $dataCab['descripcion'] = replaceChar(strClean($dataCab['descripcion']));
                    $requestIdCab = $this->model->insertTipoNovedad($dataCab);
                    if ($requestIdCab > 0) {
                        if ($dataCab['afecta_facturacion'] == 'S') {
                            if ($this->model->insertDetalleNovedad($dataCab['codigo'], $dataDet)) {
                                $arrResponse = ["status" => true,"msg" => "Los datos se han guardado correctamente.", "id" => $requestIdCab];
                            } else {
                                $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar la información."];
                            }
                        } else {
                            $arrResponse = ["status" => true,"msg" => "Los datos se han guardado correctamente.", "id" => $requestIdCab];
                        }
                    } else {
                        $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar la información."];
                    }
                } else {
                    $arrResponse = ["status" => false,"msg" => "El código ingresado ya ha sido almacenado"];
                }
            } else {
                $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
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

            $request = $this->model->getTipoNovedades($search, $limitePagina, $paginaActual);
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
            $codigo = $_POST['codigo'];
            $estado = $_POST['estado'] == 'S' ? 'N' : 'S';

            $requestEstado = $this->model->actualizaEstadoTipoNovedad($codigo, $estado);
            if ($requestEstado > 0) {
                $arrResponse = ["status" => true];
            } else {
                $arrResponse = ["status" => false,"msg" => "Error al actualizar el estado"];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataVer()
    {
        if (!empty($_SESSION)) {
            $id = $_POST['id'];

            $requestTipoNovedad = $this->model->getTipoNovedadById($id);
            if ($requestTipoNovedad['afecta_facturacion'] == 'S') {
                $requestDetNovedad = $this->model->getDetalleNovedadByCodigo($requestTipoNovedad['codigo']);
            } else {
                $requestDetNovedad = getServicios();
                foreach ($requestDetNovedad as &$servicio) {
                    $servicio['check_aplica_cargo_fijo'] = true;
                    $servicio['check_aplica_consumo'] = true;
                    $servicio['check_edita_consumo'] = false;
                    $servicio['lectura_consumo'] = 0;
                }
            }

            $arrResponse = ["tipo_novedad" => $requestTipoNovedad, "detalle_novedad" => $requestDetNovedad, "consecutivos" => getConsecutivos('srv_tipo_observacion', 'id')];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update()
    {
        if (!empty($_SESSION)) {
            $dataCab = json_decode($_POST['data_cab'], true);
            $dataDet = json_decode($_POST['data_det'], true);

            $errores = validator()->validate([
                "codigo" => "required|numeric|min:0;código",
                "descripcion" => "required|string;descripcion",
                "estado_medidor" => "required|;estado medidor",
            ], $dataCab)->getErrors();

            if (empty($errores)) {
                $dataCab['descripcion'] = replaceChar(strClean($dataCab['descripcion']));
                $requestUpdate = $this->model->updateTipoNovedadByCodigo($dataCab);

                if ($requestUpdate > 0) {
                    $this->model->desactivaDetalleNovedad($dataCab['codigo']);
                    if ($dataCab['afecta_facturacion'] == 'S') {
                        if ($this->model->insertDetalleNovedad($dataCab['codigo'], $dataDet)) {
                            $arrResponse = ["status" => true,"msg" => "Los datos se han guardado correctamente."];
                        } else {
                            $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar la información."];
                        }
                    } else {
                        $arrResponse = ["status" => true,"msg" => "Los datos se han guardado correctamente."];
                    }
                } else {
                    $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar la información."];
                }
            } else {
                $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
