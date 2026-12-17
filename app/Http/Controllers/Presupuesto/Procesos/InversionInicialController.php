<?php

namespace App\Http\Controllers\Presupuesto\Procesos;

use App\Http\Controllers\Controller;
use HelperPlaneacion;
use HelperVarios;

class InversionInicialController extends Controller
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
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData()"],
                "pdf" => ["mostrar" => true,"funcion" => "exportPdf()"],
                "atras" => ["mostrar" => true, "url" => URL."/ccp-capturapresupuestoinicial"]
            ];
            $data['titulo_pagina'] = "Captura inicial del presupuesto de inversión";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['flag_meta'] = $this->model->getFlagMetaInversion();
            $data['js'] = "/Presupuesto/Procesos/inversion_inicial.js";
            $this->view->getView($this, "Presupuesto/Procesos/InversionInicial/inversion-inicial", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $vigencia = strClean($_POST['vigencia']);
            $pdtId = strClean($_POST['pdt_id']);
            $seccionPresupuestal = isset($_POST['seccion_presupuestal']) ? $_POST['seccion_presupuestal'] : '';
            $data['arrData'] = $this->model->getDatosPdf($pdtId, $vigencia, $seccionPresuestal);
            $data['titulo_pagina'] = "CAPTURA INICIAL DEL PRESUPUESTO DE INVERSION";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] = "presupuesto_inicial_inversion_" . rand() * 1000;
            $data['vigencia'] = $vigencia;


            $this->view->getView($this, "Presupuesto/Procesos/InversionInicial/inversion-inicial-pdf", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excel()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $vigencia = strClean($_POST['vigencia']);
            $pdtId = strClean($_POST['pdt_id']);
            $seccionPresupuestal = isset($_POST['seccion_presupuestal']) ? $_POST['seccion_presupuestal'] : '';
            $data['arrData'] = $this->model->getDatosPdf($pdtId, $vigencia, $seccionPresuestal);
            $data['titulo_pagina'] = "CAPTURA INICIAL DEL PRESUPUESTO DE INVERSION";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] = "presupuesto_inicial_inversion_".rand() * 1000;
            $data['vigencia'] = $vigencia;
            $this->view->getView($this, "Presupuesto/Procesos/InversionInicial/inversion-inicial-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getDatosIniciales()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $arrResponse = [
                "pdts" => $this->model->getAllPdtActivos(),
                "vigencias" => getVigencias("N"),
                "dependencias" => getAllDependencias(),
                "sectores" => HelperPlaneacion::getSectoresBancoProyectos(),
                "programas" => HelperPlaneacion::getProgramasBancoProyectos(),
                "productos" => HelperPlaneacion::getProductosBancoProyectos(),
                "indicadores" => HelperPlaneacion::getIndicadoresBancoProyectos(),
                "secciones_presupuestales" => getAllSeccionesPresupuestales(),
                "vigencias_gasto" => getVigenciasDeGasto(),
                "politicas_publicas" => getAllPoliticasPublicas(),
                "flag_meta" => $this->model->getFlagMetaInversion() == 1,
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getEstructuraPresupuestalPoai()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $pdtId = $_POST['pdt_id'] ?? '';
            $vigencia = $_POST['vigencia'] ?? '';
            $seccionPresuestal = $_POST['seccion_presupuestal'] ?? '';
            $dependencia = $_POST['dependencia'] ?? '';
            $sectores = isset($_POST['sectores']) ? json_decode((string) $_POST['sectores'], true) : [];
            $programas = isset($_POST['programas']) ? json_decode((string) $_POST['programas'], true) : [];
            $productos = isset($_POST['productos']) ? json_decode((string) $_POST['productos'], true) : [];
            $indicadores = isset($_POST['indicadores']) ? json_decode((string) $_POST['indicadores'], true) : [];

            $request = $this->model->getEstructuraPresupuestalPoai($pdtId, $vigencia, $seccionPresuestal, $dependencia, $sectores, $programas, $productos, $indicadores);
            $arrResponse = [
                "estructura_presupuestal" => $request
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getAllValoresPresupuesto()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $vigencia = $_POST['vigencia'] ?? '';
            $checkIndicador = $_POST['check_indicador'] ?? '';
            $checkMeta = $_POST['check_meta'] ?? '';
            $estructuraPresupuestal = json_decode($_POST['estructura_presupuestal'], true);

            $arrNewEstructuraPresupuestal = $this->model->getAllValoresPresupuestales($checkIndicador, $checkMeta, $estructuraPresupuestal, $vigencia);

            $arrResponse = [
                "estructura_presupuestal" => $arrNewEstructuraPresupuestal
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getSectores()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $filtroDetalleSectorial = $_POST['filtroDetalleSectorial'];
            $filtroGastoSectorial = $_POST['filtroGastoSectorial'];

            $arrResponse = [
                "detalle_sectorial" => getDetalleSectorial($filtroDetalleSectorial),
                "sectorial_gasto" => getSectorialGastos($filtroGastoSectorial)
            ];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getValorPresupuesto()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $bpin = $_POST['bpin'];
            $vigencia = $_POST['vigencia'];
            $fuente = $_POST['fuente'];
            $indicadorProducto = $_POST['indicador_producto'];
            $medioPago = $_POST['medio_pago'];
            $checkMeta = $_POST['check_meta'];
            $meta = $_POST['meta'];

            $dataPresupuesto = $this->model->getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago, $checkMeta, $meta);
            $arrResponse = [
                "data_presupuesto" => $dataPresupuesto
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function saveAtributos()
    {
        if (checkPermiso("w", "ccp-capturapresupuestoinicial")) {
            $vigencia = $_POST['vigencia'];
            $medioPago = $_POST['medio_pago'];
            $valor = $_POST['valor'];
            $checkIndicador = $_POST['check_indicador'];
            $checkMeta = $this->model->getFlagMetaInversion();
            $politicaPublica = $_POST['politica_publica'];
            $vigenciaGasto = $_POST['vigencia_gasto'];
            $detalleSectorial = $_POST['detalle_sectorial'];
            $gastoSectorial = $_POST['sectorial_gasto'];
            $arrItem = json_decode($_POST['arr_item'], true);
            $codigoMeta = $checkMeta == 1 ? ($arrItem['codigo_meta'] ?? '') : '';

            $requestIdProyecto = $this->model->getCodProyecto($arrItem['dependencia'], $arrItem['bpin_proyecto'], $vigencia);
            if ($requestIdProyecto == null) {
                $requestIdProyecto = $this->model->insertCabProyecto($arrItem['dependencia'], $arrItem['bpin_proyecto'], $arrItem['nombre_proyecto'], $vigencia);
            }

            $arrDet = [
                "cod_proyecto" => $requestIdProyecto,
                "fuente" =>  $arrItem['codigo_fuente'],
                "medio_pago" => $medioPago,
                "valor" => $valor,
                "check_indicador" => $checkIndicador,
                "check_meta" => $checkMeta,
                "producto" => $arrItem['producto'],
                "indicador_producto" => $arrItem['indicador_producto'],
                "meta" => $codigoMeta,
                "politica_publica" => $politicaPublica,
                "vigencia_gasto" => $vigenciaGasto,
                "detalle_sectorial" => $detalleSectorial,
                "gasto_sectorial" => $gastoSectorial
            ];

            $requestDetalle = $this->model->insertPresupuestoProyecto($arrDet);

            if ($requestDetalle == 0) {
                error("Error al guardar el valor");
            }

            $requestProducto = $this->model->existeProductoEnProyecto($requestIdProyecto, $arrItem['indicador_producto']);

            if ($requestProducto == 0) {
                $this->model->insertProductoEnProyecto($requestIdProyecto, $arrItem);
            }
            $consecutivo = $arrItem['rubro'] ."-". $arrItem['dependencia'] ."-". $medioPago ."-".  $vigenciaGasto;

            $info = [
                "cabecera" => [
                    "Consecutivo|" . $consecutivo,
                    "Código del proyecto|" . $arrItem['bpin_proyecto'],
                    "Nombre del proyecto|" . $arrItem['nombre_proyecto'],
                    "Dependencia|" . $arrItem['dependencia'],
                    "Vigencia|" . $vigencia,
                    "Fuente|" . $arrItem['codigo_fuente'],
                    "Medio de pago|" . $medioPago,
                    "Valor|" . $valor,
                    "Producto|" . $arrItem['producto'],
                    "Indicador de producto|" . $arrItem['indicador_producto'],
                    "Meta|" . $codigoMeta,
                    "Indicador|" . $checkIndicador,
                    "Check meta|" . $checkMeta,
                    "Política pública|" . $politicaPublica,
                    "Vigencia de gasto|" . $vigenciaGasto,
                    "Detalle sectorial|" . $detalleSectorial,
                    "Gasto sectorial|" . $gastoSectorial
                ],
                "detalle" => [
                    "columnas" => [
                        "Línea estratégica",
                        "Sector",
                        "Programa",
                        "Subprograma",
                        "Proyecto",
                        "Producto",
                        "Indicador producto",
                        "Fuente",
                        "Rubro",
                        "Valor planeación",
                        "Valor presupuesto"
                    ],
                    "contenido" => [
                        $arrItem['nombre_linea_estrategica'] . "|" .
                        $arrItem['sector'] . " - " . $arrItem['nombre_sector'] . "|" .
                        substr($arrItem['programa'], 0, 2) . "." . substr($arrItem['programa'], 2, 2) . " - " . $arrItem['nombre_programa'] . "|" .
                        $arrItem['sub_programa'] . " - " . $arrItem['nombre_sub_programa'] . "|" .
                        $arrItem['bpin_proyecto'] . " - " . $arrItem['nombre_proyecto'] . "|" .
                        substr($arrItem['producto'], 0, 2) . "." . substr($arrItem['producto'], 2, 2) . "." . substr($arrItem['producto'], 4, 3) . " - " . $arrItem['nombre_producto'] . "|" .
                        substr($arrItem['indicador_producto'], 0, 2) . "." . substr($arrItem['indicador_producto'], 2, 2) . "." . substr($arrItem['indicador_producto'], 4, 3) . "." . substr($arrItem['indicador_producto'], 7, 2) . " - " . $arrItem['nombre_indicador_producto'] . "|" .
                        $arrItem['codigo_fuente'] . " - " . $arrItem['nombre_fuente'] . "|" .
                        $arrItem['rubro'] . "|" .
                        $arrItem['valor_fuente'] . "|" .
                        $valor
                    ]
                ]
            ];



            HelperVarios::auditoria($consecutivo, "editar", "", $info);

            $arrResponse = [
                "status" => true
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
