<?php

namespace App\Http\Controllers\Presupuesto\Procesos;

use App\Http\Controllers\Controller;
use HelperVarios;

class IngresosInicialController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-capturapresupuestoinicial');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    /* Vistas */
    public function buscar()
    {
        if (checkPermiso("w", "ccp-capturapresupuestoinicial")) {
            $data['botones'] = [
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/presupuesto/procesos/captura-presupuesto-inicial-ingresos/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData()"],
                "pdf" => ["mostrar" => true,"funcion" => "exportPdf()"],
                "atras" => ["mostrar" => true, "url" => URL."/ccp-capturapresupuestoinicial"]
            ];
            $data['titulo_pagina'] = "Captura inicial del presupuesto de ingresos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['js'] = "/Presupuesto/Procesos/ingresos_inicial.js";
            $this->view->getView($this, "Presupuesto/Procesos/IngresosInicial/ingresos-inicial", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoVigenciaGasto = strClean($_POST['codigo_vigencia_gasto']);
            $vigencia = strClean($_POST['vigencia']);
            $data['arrData'] = $this->model->getDatosPdf($codigoVigenciaGasto, $vigencia);
            $data['titulo_pagina'] = "CAPTURA INICIAL DEL PRESUPUESTO DE INGRESOS";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] = "presupuesto_inicial_ingresos_".rand() * 1000;
            $data['vigencia'] = $vigencia;
            $data['codigo_vigencia_gasto'] = $codigoVigenciaGasto;

            $this->view->getView($this, "Presupuesto/Procesos/IngresosInicial/ingresos-inicial-pdf", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excel()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoVigenciaGasto = strClean($_POST['codigo_vigencia_gasto']);
            $vigencia = strClean($_POST['vigencia']);
            $data['arrData'] = $this->model->getDatosPdf($codigoVigenciaGasto, $vigencia);
            $data['titulo_pagina'] = "CAPTURA INICIAL DEL PRESUPUESTO DE INGRESOS";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] = "presupuesto_inicial_ingresos_".rand() * 1000;
            $data['vigencia'] = $vigencia;
            $data['codigo_vigencia_gasto'] = $codigoVigenciaGasto;
            $this->view->getView($this, "Presupuesto/Procesos/IngresosInicial/ingresos-inicial-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getDatosIniciales()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $arrResponse = [
                "dependencias" => getAllDependencias(),
                "vigencias_gasto" => getVigenciasDeGasto(),
                "vigencias" => getVigencias("N"),
                "tipo_normas" => getParametrosCuipoByTipo(2),
                "detalles_sectorial" => getParametrosCuipoByTipo(1),
                "politicas_publicas" => getAllPoliticasPublicas(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getCatalogoCuentas()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoDependencia = $_POST['codigo_dependencia'];
            $cuentasAuxiliares = getCuentasAuxiliaresSeleccionadas('Ingresos', $codigoDependencia);
            $cuentasMayores = getCuentasMayores('Ingresos');
            $arrResponse = [
                "cuentas_auxiliares" => $cuentasAuxiliares,
                "cuentas_mayores" => $cuentasMayores
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getPresupuestoInicialIngresos()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoDependencia = $_POST['codigo_dependencia'];
            $situacionFondo = $_POST['situacion_fondo'];
            $codigoVigenciaGasto = $_POST['codigo_vigencia_gasto'];
            $vigencia = $_POST['vigencia'];
            $arrCuentas = json_decode($_POST['arr_cuentas'], true);

            $arrCuentasConValores = $this->model->getValoresCuentas($arrCuentas, $codigoDependencia, $situacionFondo, $codigoVigenciaGasto, $vigencia);
            $arrResponse = [
                "arr_cuentas" => $arrCuentasConValores
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getValoresPorFuentes()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $cuenta = $_POST['cuenta'];
            $parametros = [
                "codigo_dependencia" => $_POST['codigo_dependencia'],
                "situacion_fondo" => $_POST['situacion_fondo'],
                "codigo_vigencia_gasto" => $_POST['codigo_vigencia_gasto'],
                "vigencia" => $_POST['vigencia']
            ];
            $arrFuentes = getAllFuentesPresupuestales();

            $arrFuentesConValores = $this->model->getValorFuenteByCuenta($arrFuentes, $cuenta, $parametros);
            $arrResponse = [
                "arr_fuentes" => $arrFuentesConValores
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getAtributos()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $cuenta = $_POST['cuenta'];
            $fuente = $_POST['fuente'];
            $dependencia = $_POST['dependencia'];

            $request = $this->model->getAtributosByRubro($dependencia, $cuenta, $fuente);

            $arrResponse = [
                "atributos" => $request
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getTercerosOficial()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $search = strClean($_POST['search']);
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];
            $request = getPaginacionTercerosCuin($search, $limitePagina, $paginaActual);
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

    public function guardar()
    {
        if (checkPermiso("w", "ccp-capturapresupuestoinicial")) {
            $dependencia = $_POST['dependencia'];
            $situacionFondo = $_POST['situacion_fondo'];
            $vigenciaGasto = $_POST['vigencia_gasto'];
            $vigencia = $_POST['vigencia'];
            $cuenta = $_POST['cuenta'];
            $fuente = $_POST['fuente'];
            $valorPresupuesto = $_POST['valor_presupuesto'];
            $detalleSectoria = $_POST['detalle_sectorial'];
            $destinacionEspecifica = $_POST['destinacion_especifica'];
            $tipoNorma = $_POST['tipo_norma'];
            $numeroNorma = $_POST['numero_norma'];
            $fechaNorma = $_POST['fecha_norma'];
            $politicaPublica = $_POST['politica_publica'];
            $idEntidad = $_POST['id_entidad'];
            $arrCuenta = explode("-", $cuenta);
            $cuentaAuxiliar = count($arrCuenta) > 1 ? $arrCuenta[1] : "";
            $cuentaOriginal = $arrCuenta[0];

            $dataIngreso = [
                "cuenta" => $cuenta,
                "fuente" => $fuente,
                "cuenta_original" => $cuentaOriginal,
                "auxiliar" => $cuentaAuxiliar,
                "dependencia" => $dependencia,
                "vigencia_gasto" => $vigenciaGasto,
                "situacion_fondo" => $situacionFondo,
                "vigencia" => $vigencia,
                "valor_presupuesto" => $valorPresupuesto
            ];

            $requestIngreso = $this->model->insertIngresoInicial($dataIngreso);
            if ($requestIngreso < 0) {
                error("Error al guardar presupuesto inicial");
            }

            $dataAtributos = [
                "cuenta" => $cuenta,
                "fuente" => $fuente,
                "dependencia" => $dependencia,
                "destinacion_especifica" => $destinacionEspecifica,
                "tipo_norma" => $tipoNorma,
                "numero_norma" => $numeroNorma,
                "fecha_norma" => $fechaNorma,
                "detalle_sectorial" => $detalleSectoria,
                "politica_publica" => $politicaPublica,
                "id_entidad" => $idEntidad
            ];

            $requestAtributos = $this->model->insertAtributos($dataAtributos);

            if ($requestAtributos < 0) {
                error("Error al guardar atributos");
            }

            $consecutivo = $cuenta  ."-". $fuente ."-". $dependencia ."-". $situacionFondo ."-".  $vigenciaGasto;
            $info = [
                "cabecera" => [
                    "Consecutivo|" . $consecutivo,
                    "Cuenta|" . $cuenta,
                    "Fuente|" . $fuente,
                    "Dependencia|" . $dependencia,
                    "Situación de fondo|" . $situacionFondo,
                    "Vigencia de gasto|" . $vigenciaGasto,
                    "Vigencia|" . $vigencia,
                    "Valor|" . $valor,
                    "Destinación específica|" . $destinacionEspecifica,
                    "Tipo de norma|" . $tipoNorma,
                    "Número de norma|" . $numeroNorma,
                    "Fecha de norma|" . $fechaNorma,
                    "Detalle sectorial|" . $detalleSectoria,
                    "Política pública|" . $politicaPublica,
                    "Entidad|" . $idEntidad
                ],
                "detalle" => [
                    "columnas" => [
                        "Cuenta",
                        "Fuente",
                        "Dependencia",
                        "Situación/Fondo",
                        "vigencia de gasto",
                        "Vigencia",
                        "Valor"
                    ],
                    "contenido" => [
                        $cuenta . "|" .
                        $fuente . "|" .
                        $dependencia . "|" .
                        $situacionFondo . "|" .
                        $vigenciaGasto . "|" .
                        $vigencia . "|" .
                        $valorPresupuesto
                    ]
                ]
            ];


            HelperVarios::auditoria($consecutivo, "editar", "", $info);

            $arrResponse = ["status" => true, "msg" => "Guardado con exito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
