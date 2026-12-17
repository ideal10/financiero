<?php

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Http\Controllers\Controller;
use HelperPaginacion;

class SeleccionCuentasIngresosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-visualizarclasificadorpresupuestal');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function buscar()
    {
        if (checkPermiso("w", "ccp-visualizarclasificadorpresupuestal")) {
            $data['botones'] = [
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/presupuesto/herramientas/seleccion-cuentas-ingresos/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "cuentasSeleccionadas()"],
                "atras" => ["mostrar" => true, "url" => URL."/ccp-visualizarclasificadorpresupuestal"]
            ];
            $data['titulo_pagina'] = "Catalogo de cuentas de ingresos para uso de la entidad";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['js'] = "/Presupuesto/Herramientas/seleccion_cuentas_ingresos.js";
            $this->view->getView($this, "Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-ingresos-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r", "ccp-visualizarclasificadorpresupuestal")) {
            $data['titulo_pagina'] = "CATALOGO CUENTAS DE INGRESOS";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] = "catalogo_cuentas_ingresos_entidad";
            $data['data'] = [
                "data_cuentas" => $_POST['data_cuentas']
            ];

            $this->view->getView($this, "Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-ingresos-excel-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getBuscar()
    {
        if (checkPermiso("r", "ccp-visualizarclasificadorpresupuestal")) {
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $strBuscar = strClean($_POST['buscar']);
            $request = HelperPaginacion::serviciosCpc($intPaginas, $intPaginaNow, $strBuscar);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataInitial()
    {
        if (checkPermiso("r", "ccp-visualizarclasificadorpresupuestal")) {
            $arrResponse = ["dependencias" => getAllDependencias()];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataCuentas()
    {
        if (checkPermiso("r", "ccp-visualizarclasificadorpresupuestal")) {
            $filtro = strClean($_POST['filtro_busqueda']);
            $codigoDependencia = $_POST['codigo_dependencia'];

            $request = $this->model->getCuentasIngresos($codigoDependencia, $filtro);

            $arrResponse = ["cuentas" => $request];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getCuentasAuxiliares()
    {
        if (checkPermiso("r", "ccp-visualizarclasificadorpresupuestal")) {
            $rubro = $_POST['rubro'];
            $codigoDependencia = $_POST['codigo_dependencia'];

            $requestCuentas = $this->model->getCuentasIngresosAuxiliaresByRubro($rubro, $codigoDependencia);
            $arrResponse = ["cuentas_auxiliares" => $requestCuentas];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function saveCuentasAuxiliares()
    {
        if (checkPermiso("w", "ccp-visualizarclasificadorpresupuestal")) {
            $rubro = strClean($_POST['rubro']);
            $codigoDependencia = strClean($_POST['codigo_dependencia']);
            $isCpc = intval($_POST['is_cpc']);
            $arrCuentasAuxiliares = json_decode($_POST['cuentas_auxiliares'], true);

            foreach ($arrCuentasAuxiliares as $cuenta) {
                $erroresCuentas = validator()->validate([
                    "nombre" => "required|string; nombre",
                ], $cuenta)->getErrors();
            }

            if (!empty($erroresCuentas)) {
                error("Por favor, revise los campos", $erroresCuentas);
            }

            $this->model->eliminaAuxiliaresDeRubro($rubro, $codigoDependencia);

            if (count((array) $arrCuentasAuxiliares) > 0) {
                $this->model->insertCuentasAuxiliares($rubro, $isCpc, $codigoDependencia, $arrCuentasAuxiliares);
            }

            $arrResponse = ["status" => true, "msg" => "Cuentas auxiliares guardadas con éxito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function updateCuentaSeleccionada()
    {
        if (checkPermiso("w", "ccp-visualizarclasificadorpresupuestal")) {
            $codigoDependencia = $_POST['codigo_dependencia'];
            $checkCuenta = $_POST['check_cuenta'];
            $rubro = $_POST['rubro'];
            $nombre = $_POST['nombre'];
            $nivel = $_POST['nivel'];

            if ($checkCuenta == "S") {
                $requestId = $this->model->insertCuentaSeleccionada($rubro, $nombre, $nivel, $codigoDependencia);
                if ($requestId < 0) {
                    error("Error al seleccionar cuenta");
                }
            } else {
                $this->model->deleteCuentaSeleccionada($rubro, $codigoDependencia);
            }

            $arrResponse = ["status" => true];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getCuentasSeleccionadas()
    {
        if (checkPermiso("r", "ccp-visualizarclasificadorpresupuestal")) {
            $codigoDependencia = $_POST['codigo_dependencia'];

            $cuentasCaptura = $this->model->getAllCuentasSeleccionadas($codigoDependencia);
            $cuentasMayores = $this->model->getAllCuentasMayores();

            $arrResponse = ["cuentas_captura" => $cuentasCaptura, "cuentas_mayores" => $cuentasMayores];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
