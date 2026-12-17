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
            $data['arrData'] = $this->model->getDatosPdf($pdtId, $vigencia, $seccionPresupuestal);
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
            $data['arrData'] = $this->model->getDatosPdf($pdtId, $vigencia, $seccionPresupuestal);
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
            $pdtId = isset($_POST['pdt_id']) ? $_POST['pdt_id'] : '';
            $vigencia = isset($_POST['vigencia']) ? $_POST['vigencia'] : '';
            $seccionPresuestal = isset($_POST['seccion_presupuestal']) ? $_POST['seccion_presupuestal'] : '';
            $dependencia = isset($_POST['dependencia']) ? $_POST['dependencia'] : '';
            $sectores = isset($_POST['sectores']) ? json_decode($_POST['sectores'], true) : [];
            $programas = isset($_POST['programas']) ? json_decode($_POST['programas'], true) : [];
            $productos = isset($_POST['productos']) ? json_decode($_POST['productos'], true) : [];
            $indicadores = isset($_POST['indicadores']) ? json_decode($_POST['indicadores'], true) : [];

            $request = $this->model->getEstructuraPresupuestalPoai($pdtId, $vigencia, $seccionPresuestal, $dependencia, $sectores, $programas, $productos, $indicadores);
            $arrResponse = [
                "estructura_presupuestal" => $request
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getAllValoresPresupuesto()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $vigencia = isset($_POST['vigencia']) ? $_POST['vigencia'] : '';
            $checkIndicador = isset($_POST['check_indicador']) ? $_POST['check_indicador'] : '';
            $checkMeta = isset($_POST['check_meta']) ? $_POST['check_meta'] : '';
            $estructuraPresupuestal = json_decode($_POST['estructura_presupuestal'] ?? '[]', true);

            $arrNewEstructuraPresupuestal = $this->model->getAllValoresPresupuestales($checkIndicador, $checkMeta, $estructuraPresupuestal, $vigencia);

            $arrResponse = [
                "estructura_presupuestal" => $arrNewEstructuraPresupuestal
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSectores()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $filtroDetalleSectorial = $_POST['filtroDetalleSectorial'] ?? 'NO APLICA';
            $filtroGastoSectorial = $_POST['filtroGastoSectorial'] ?? 0;

            $arrResponse = [
                "detalle_sectorial" => getDetalleSectorial($filtroDetalleSectorial),
                "sectorial_gasto" => getSectorialGastos($filtroGastoSectorial)
            ];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getValorPresupuesto()
    {
        if (checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $bpin = $_POST['bpin'] ?? '';
            $vigencia = $_POST['vigencia'] ?? '';
            $fuente = $_POST['fuente'] ?? '';
            $indicadorProducto = $_POST['indicador_producto'] ?? '';
            $medioPago = $_POST['medio_pago'] ?? 'CSF';
            $checkMeta = $_POST['check_meta'] ?? '';
            $meta = $_POST['meta'] ?? '';
            $dependencia = $_POST['dependencia'] ?? '';

            $dataPresupuesto = $this->model->getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago, $checkMeta, $meta, $dependencia);
            $arrResponse = [
                "data_presupuesto" => $dataPresupuesto
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    private function buildAuditoriaInfo($consecutivo, $arrItem, $vigencia, $medioPago, $valor, $codigoMeta, $checkIndicador, $checkMeta, $politicaPublica, $vigenciaGasto, $detalleSectorial, $gastoSectorial)
    {
        return [
            "cabecera" => [
                "Consecutivo|" . $consecutivo,
                "Código del proyecto|" . ($arrItem['bpin_proyecto'] ?? ''),
                "Nombre del proyecto|" . ($arrItem['nombre_proyecto'] ?? ''),
                "Dependencia|" . ($arrItem['dependencia'] ?? ''),
                "Vigencia|" . $vigencia,
                "Fuente|" . ($arrItem['codigo_fuente'] ?? ''),
                "Medio de pago|" . $medioPago,
                "Valor|" . $valor,
                "Producto|" . ($arrItem['producto'] ?? ''),
                "Indicador de producto|" . ($arrItem['indicador_producto'] ?? ''),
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
                    ($arrItem['nombre_linea_estrategica'] ?? '') . "|" .
                    ($arrItem['sector'] ?? '') . " - " . ($arrItem['nombre_sector'] ?? '') . "|" .
                    substr($arrItem['programa'] ?? '', 0, 2) . "." . substr($arrItem['programa'] ?? '', 2, 2) . " - " . ($arrItem['nombre_programa'] ?? '') . "|" .
                    ($arrItem['sub_programa'] ?? '') . " - " . ($arrItem['nombre_sub_programa'] ?? '') . "|" .
                    ($arrItem['bpin_proyecto'] ?? '') . " - " . ($arrItem['nombre_proyecto'] ?? '') . "|" .
                    substr($arrItem['producto'] ?? '', 0, 2) . "." . substr($arrItem['producto'] ?? '', 2, 2) . "." . substr($arrItem['producto'] ?? '', 4, 3) . " - " . ($arrItem['nombre_producto'] ?? '') . "|" .
                    substr($arrItem['indicador_producto'] ?? '', 0, 2) . "." . substr($arrItem['indicador_producto'] ?? '', 2, 2) . "." . substr($arrItem['indicador_producto'] ?? '', 4, 3) . "." . substr($arrItem['indicador_producto'] ?? '', 7, 2) . " - " . ($arrItem['nombre_indicador_producto'] ?? '') . "|" .
                    ($arrItem['codigo_fuente'] ?? '') . " - " . ($arrItem['nombre_fuente'] ?? '') . "|" .
                    ($arrItem['rubro'] ?? '') . "|" .
                    ($arrItem['valor_fuente'] ?? 0) . "|" .
                    $valor
                ]
            ]
        ];
    }

    public function saveAtributos()
    {
        if (checkPermiso("w", "ccp-capturapresupuestoinicial")) {
            $vigencia = strClean($_POST['vigencia'] ?? '');
            $medioPago = strtoupper(strClean($_POST['medio_pago'] ?? 'CSF')) === 'SSF' ? 'SSF' : 'CSF';
            $valor = is_numeric($_POST['valor'] ?? null) ? (float)$_POST['valor'] : -1;
            $checkIndicador = $_POST['check_indicador'] ?? 1;
            $checkMeta = $this->model->getFlagMetaInversion();
            $politicaPublica = strClean($_POST['politica_publica'] ?? '1');
            $vigenciaGasto = strClean($_POST['vigencia_gasto'] ?? '1');
            $detalleSectorial = strClean($_POST['detalle_sectorial'] ?? '0');
            $gastoSectorial = strClean($_POST['sectorial_gasto'] ?? '0');
            $arrItem = json_decode($_POST['arr_item'] ?? '', true);

            if (!is_array($arrItem) || $vigencia === '' || empty($arrItem['bpin_proyecto']) || empty($arrItem['codigo_fuente'])) {
                echo json_encode(["status" => false, "msg" => "Los datos del rubro no son válidos. Recargue la consulta e intente nuevamente."], JSON_UNESCAPED_UNICODE);
                die();
            }

            if ($valor < 0) {
                echo json_encode(["status" => false, "msg" => "El valor del presupuesto inicial debe ser mayor o igual a cero."], JSON_UNESCAPED_UNICODE);
                die();
            }

            $codigoMeta = $checkMeta == 1 ? ($arrItem['codigo_meta'] ?? '') : '';

            // Si el encargado deja en 0 este medio de pago, verificar que no tenga movimientos presupuestales
            if ($valor == 0) {
                $movimientos = $this->model->getMovimientosPresupuestales(
                    $vigencia,
                    $arrItem['dependencia'] ?? '',
                    $arrItem['bpin_proyecto'] ?? '',
                    $arrItem['indicador_producto'] ?? '',
                    $arrItem['producto'] ?? '',
                    $codigoMeta,
                    $arrItem['codigo_fuente'] ?? '',
                    $medioPago
                );

                if (!empty($movimientos)) {
                    echo json_encode([
                        "status" => false,
                        "msg" => "No es posible dejar en \$0 el rubro en situación {$medioPago} porque ya registra ejecución presupuestal: " . implode(", ", $movimientos) . "."
                    ], JSON_UNESCAPED_UNICODE);
                    die();
                }
            }

            try {
                $this->model->beginTransaction();

                $requestIdProyecto = $this->model->getCodProyecto($arrItem['dependencia'], $arrItem['bpin_proyecto'], $vigencia);
                if ($requestIdProyecto === null && $valor > 0) {
                    $requestIdProyecto = $this->model->insertCabProyecto($arrItem['dependencia'], $arrItem['bpin_proyecto'], $arrItem['nombre_proyecto'], $vigencia);
                }

                if ($requestIdProyecto !== null) {
                    $arrDet = [
                        "cod_proyecto" => $requestIdProyecto,
                        "fuente" => $arrItem['codigo_fuente'],
                        "medio_pago" => $medioPago,
                        "valor" => $valor,
                        "check_indicador" => $checkIndicador,
                        "check_meta" => $checkMeta,
                        "producto" => $arrItem['producto'] ?? '',
                        "indicador_producto" => $arrItem['indicador_producto'] ?? '',
                        "meta" => $codigoMeta,
                        "politica_publica" => $politicaPublica,
                        "vigencia_gasto" => $vigenciaGasto,
                        "detalle_sectorial" => $detalleSectorial,
                        "gasto_sectorial" => $gastoSectorial
                    ];

                    $requestDetalle = $this->model->insertPresupuestoProyecto($arrDet);

                    if (!$requestDetalle) {
                        throw new Exception("Error al guardar el valor del presupuesto inicial.");
                    }

                    if ($valor > 0) {
                        $requestProducto = $this->model->existeProductoEnProyecto($requestIdProyecto, $arrItem['indicador_producto']);
                        if ($requestProducto == 0) {
                            $this->model->insertProductoEnProyecto($requestIdProyecto, $arrItem);
                        }
                    }
                }

                $consecutivo = ($arrItem['rubro'] ?? '') . "-" . ($arrItem['dependencia'] ?? '') . "-" . $medioPago . "-" . $vigenciaGasto;
                $info = $this->buildAuditoriaInfo(
                    $consecutivo,
                    $arrItem,
                    $vigencia,
                    $medioPago,
                    $valor,
                    $codigoMeta,
                    $checkIndicador,
                    $checkMeta,
                    $politicaPublica,
                    $vigenciaGasto,
                    $detalleSectorial,
                    $gastoSectorial
                );

                HelperVarios::auditoria($consecutivo, $valor == 0 ? "eliminar" : "editar", "", $info);

                $this->model->commit();

                $msg = $valor == 0
                    ? "Se retiró el presupuesto inicial para la situación {$medioPago} correctamente."
                    : "Presupuesto inicial guardado correctamente.";

                echo json_encode(["status" => true, "msg" => $msg], JSON_UNESCAPED_UNICODE);
            } catch (Throwable $e) {
                if ($this->model->inTransaction()) {
                    $this->model->rollback();
                }
                error_log("InversionInicial::saveAtributos error: " . $e->getMessage());
                echo json_encode(["status" => false, "msg" => "No fue posible guardar el presupuesto inicial. Intente nuevamente."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            echo json_encode(["status" => false, "msg" => "No tiene permisos para modificar el presupuesto inicial."], JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function deleteAtributos()
    {
        if (checkPermiso("w", "ccp-capturapresupuestoinicial") || checkPermiso("d", "ccp-capturapresupuestoinicial")) {
            $vigencia = strClean($_POST['vigencia'] ?? '');
            $checkIndicador = $_POST['check_indicador'] ?? 1;
            $checkMeta = $this->model->getFlagMetaInversion();
            $arrItem = json_decode($_POST['arr_item'] ?? '', true);

            if (!is_array($arrItem) || $vigencia === '' || empty($arrItem['bpin_proyecto']) || empty($arrItem['codigo_fuente'])) {
                echo json_encode(["status" => false, "msg" => "Los datos del rubro no son válidos. Recargue la consulta e intente nuevamente."], JSON_UNESCAPED_UNICODE);
                die();
            }

            $codigoMeta = $checkMeta == 1 ? ($arrItem['codigo_meta'] ?? '') : '';

            $movimientos = $this->model->getMovimientosPresupuestales(
                $vigencia,
                $arrItem['dependencia'] ?? '',
                $arrItem['bpin_proyecto'] ?? '',
                $arrItem['indicador_producto'] ?? '',
                $arrItem['producto'] ?? '',
                $codigoMeta,
                $arrItem['codigo_fuente'] ?? ''
            );

            if (!empty($movimientos)) {
                echo json_encode([
                    "status" => false,
                    "msg" => "No se puede eliminar este rubro del presupuesto inicial porque ya registra ejecución presupuestal: " . implode(", ", $movimientos) . "."
                ], JSON_UNESCAPED_UNICODE);
                die();
            }

            try {
                $this->model->beginTransaction();

                $requestIdProyecto = $this->model->getCodProyecto($arrItem['dependencia'], $arrItem['bpin_proyecto'], $vigencia);
                if ($requestIdProyecto === null) {
                    $this->model->rollback();
                    echo json_encode(["status" => false, "msg" => "El rubro seleccionado no tiene presupuesto inicial activo en esta vigencia."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $this->model->deletePresupuestoProyecto(
                    $requestIdProyecto,
                    $arrItem['codigo_fuente'],
                    $arrItem['indicador_producto'] ?? '',
                    $arrItem['producto'] ?? '',
                    $codigoMeta
                );

                $consecutivo = ($arrItem['rubro'] ?? '') . "-" . ($arrItem['dependencia'] ?? '') . "-ELIM-" . $vigencia;
                $info = $this->buildAuditoriaInfo(
                    $consecutivo,
                    $arrItem,
                    $vigencia,
                    "CSF/SSF",
                    $arrItem['valor_presupuesto'] ?? 0,
                    $codigoMeta,
                    $checkIndicador,
                    $checkMeta,
                    "",
                    $arrItem['vigencia_gasto'] ?? '',
                    "",
                    ""
                );

                HelperVarios::auditoria($consecutivo, "eliminar", "", $info);

                $this->model->commit();

                echo json_encode([
                    "status" => true,
                    "msg" => "El rubro fue eliminado del presupuesto inicial correctamente."
                ], JSON_UNESCAPED_UNICODE);
            } catch (Throwable $e) {
                if ($this->model->inTransaction()) {
                    $this->model->rollback();
                }
                error_log("InversionInicial::deleteAtributos error: " . $e->getMessage());
                echo json_encode(["status" => false, "msg" => "No fue posible eliminar el rubro del presupuesto inicial. Intente nuevamente."], JSON_UNESCAPED_UNICODE);
            }
        } else {
            echo json_encode(["status" => false, "msg" => "No tiene permisos para eliminar registros del presupuesto inicial."], JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
