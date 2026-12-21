<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Exception;
use HelperPaginacion;
use HelperTesoreria;
use HelperVarios;
use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;
use Modules\Tesoreria\IngresosInternos\LiquidacionPdf;

class LiquidacionesController extends Controller
{
    private $arrTipoComprobante = [
        "liquidacion_ingresos" => "tesosinrecaudos",
        "liquidacion_transferencia" => "tesorecaudotransferencialiquidar",
    ];

    private $rutas = [
        "liquidacion_ingresos" => "tesoreria/liquidaciones/ingresos-internos/crear",
        "liquidacion_transferencia" => "tesoreria/liquidaciones/transferencia/crear",
    ];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/liquidaciones/ingresos-internos/crear')->only(['buscar', 'crear', 'ver']);
        $this->middleware('menu:tesoreria/liquidaciones/transferencia/crear')->only(['buscarTransferencia', 'crearTransferencia', 'verTransferencia']);
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "tesoreria/liquidaciones/ingresos-internos/crear")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/liquidaciones/ingresos-internos/crear"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/ingresos-internos/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];

            $data['titulo_pagina'] = "Liquidación de ingresos internos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_liquidacion'] = "liquidacion_ingresos";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-ingresos-internos-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "tesoreria/liquidaciones/ingresos-internos/crear")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/ingresos-internos/crear"],
            ];
            $data['titulo_pagina'] = "Liquidación de ingresos internos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['tipo_liquidacion'] = "liquidacion_ingresos";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";

            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-ingresos-internos-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "tesoreria/liquidaciones/ingresos-internos/crear")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "liquidacion_ingresos");
            $estado = $request["estado"] == "S" ? true : false;

            $data['botones'] = [
                "atras" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/ingresos-internos/buscar"],
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/liquidaciones/ingresos-internos/crear"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/ingresos-internos/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "guardar" => ["mostrar" => $estado && checkPermiso("u"),"funcion" => "save()"],
                "anular" => ["mostrar" => $estado && checkPermiso("d"),"funcion" => "anular($intId)"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Liquidación de ingresos internos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['tipo_liquidacion'] = "liquidacion_ingresos";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-ingresos-internos-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelExportar()
    {

        $data['titulo_pagina'] = "Reporte liquidación de ingresos internos";
        $data['modulo'] = "TESORERIA";
        $data['nombre_archivo'] = "Reporte_liquidacion_ingresos_internos";
        $data['data'] = $_POST['data'];

        $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-ingresos-internos-excel", $data, true);

    }

    public function buscarTransferencia()
    {
        if (checkPermiso("r", "tesoreria/liquidaciones/transferencia/crear")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/liquidaciones/transferencia/crear"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/transferencia/buscar"],
            ];

            $data['titulo_pagina'] = "Liquidación de transferencia";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_liquidacion'] = "liquidacion_transferencia";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-transferencia-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crearTransferencia()
    {
        if (checkPermiso("w", "tesoreria/liquidaciones/transferencia/crear")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/transferencia/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/transferencia/crear"],
            ];
            $data['titulo_pagina'] = "Liquidación de transferencia";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['tipo_liquidacion'] = "liquidacion_transferencia";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";

            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-transferencia-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function verTransferencia(string $id = '')
    {
        if (checkPermiso("r", "tesoreria/liquidaciones/transferencia/crear")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "liquidacion_transferencia");
            $estado = $request["estado"] == "S" ? true : false;

            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/liquidaciones/transferencia/crear"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/transferencia/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/liquidaciones/transferencia/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "guardar" => ["mostrar" => $estado && checkPermiso("u"),"funcion" => "save()"],
                "anular" => ["mostrar" => $estado && checkPermiso("d"),"funcion" => "anular($intId)"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Liquidación de transferencia";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['tipo_liquidacion'] = "liquidacion_transferencia";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-transferencia-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscarReflejar()
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/liquidacion-ingresos-internos/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['titulo_pagina'] = "Reflejar liquidacion de ingresos internos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_liquidacion'] = "liquidacion_ingresos";
            $data['contabilidad'] = 1;

            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-ingresos-internos-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function verReflejar(string $id = '')
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "liquidacion_ingresos");

            $estado = $request["estado"] != "N" ? true : false;
            $data['botones'] = [
                "reflejar" => ["mostrar" => $estado && (checkPermiso("w") || checkPermiso("u")),"funcion" => "reflejar($intId)"],
                "buscar" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/liquidacion-ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/liquidacion-ingresos-internos/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Reflejar liquidacion de ingresos internos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_liquidacion'] = "liquidacion_ingresos";
            $data['tipo_pagina'] = 2;
            $data['contabilidad'] = 1;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-ingresos-internos-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscarTransferenciaReflejar()
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/liquidacion-transferencia/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['titulo_pagina'] = "Reflejar liquidacion de transferencia";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_liquidacion'] = "liquidacion_transferencia";
            $data['contabilidad'] = 1;

            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-transferencia-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function verTransferenciaReflejar(string $id = '')
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "liquidacion_transferencia");

            $estado = $request["estado"] != "N" ? true : false;
            $data['botones'] = [
                "reflejar" => ["mostrar" => $estado && (checkPermiso("w") || checkPermiso("u")),"funcion" => "reflejar($intId)"],
                "buscar" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/liquidacion-transferencia/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/liquidacion-transferencia/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Reflejar liquidación de transferencia";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_liquidacion'] = "liquidacion_transferencia";
            $data['contabilidad'] = 1;
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/liquidaciones.js";
            $this->view->getView($this, "Tesoreria/Recaudos/liquidacion-transferencia-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf(string $id = '', string $tipo = '')
    {
        $intId = intval($id);
        $tipoLiquidacion = strClean($tipo);
        if (checkPermiso("r", $this->rutas[$tipoLiquidacion]) || checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $request = $this->model->selectDato($intId, $tipoLiquidacion);

            if (!empty($request)) {
                date_default_timezone_set('America/Bogota');
                $pdf = new LiquidacionPdf(
                    Issuer::current(Database::mysqli()),
                    LiquidacionDetail::fromRow($request),
                    $tipoLiquidacion == "liquidacion_ingresos" ? "Liquidación de ingresos internos" : "Liquidación de transferencia",
                    Branding::logoPath(),
                    (string) ($_SESSION['nickusu'] ?? ''),
                    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                    [
                        LiquidacionDetail::ANNULLED => 'assets/img/anulado.png',
                        LiquidacionDetail::REVERSED => 'assets/img/reversado.png',
                    ],
                );
                $pdf->render()->Output($tipoLiquidacion."_$intId.pdf", 'I');
                die();
            } else {
                echo "Error de datos";
            }

        } else {
            header("location: ".URL);
            die();
        }
    }

    public function guardar()
    {
        if ($_POST) {
            $intConsecutivo = intval($_POST["consecutivo"]);
            $detalle = json_decode($_POST['detalle'], true);
            $_POST['detalle'] = $detalle;

            $validar = [
                "causacion" => "required",
                "fecha" => "required",
                "concepto" => "required",
                "tercero" => "required",
                "mediopago" => "required;medio de pago",
                "detalle" => "min:1"
            ];

            $errores = validator()->validate($validar)->getErrors();

            if (!empty($errores)) {
                $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
            } else {
                $strMedioPago = strClean($_POST['mediopago']) == "CSF" ? 1 : 2;
                $intCausacion = strClean($_POST['causacion']);
                $strFecha = strClean($_POST['fecha']);
                $strConcepto = strClean(replaceChar($_POST['concepto']));
                $strTercero = strClean($_POST['tercero']);
                $strConcepto = $intCausacion == 2 ? "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ".$strConcepto : $strConcepto;
                $strConcepto = strtoupper($strConcepto);
                $floatTotal = floatval($_POST['total']);
                $strTipoLiquidacion = strtolower(strClean($_POST["tipo_liquidacion"]));

                if (!checkBlock($_SESSION['cedulausu'], $strFecha)) {
                    $arrResponse = ["status" => false,"msg" => "No es posible guardar, la fecha está bloqueada."];
                } else {
                    $infoDetalle = [];
                    foreach ($detalle as $det) {
                        $infoDetalle[] = $det["ingreso"]["codigo"]."-".$det["ingreso"]["nombre"].
                        "|".$det["seccion"]["codigo"]."-".$det["seccion"]["nombre"].
                        "|".$det["fuente"]["codigo"]."-".$det["fuente"]["nombre"].
                        "|".formatNum($det["valor"], 2);
                    }
                    $info = [
                        "cabecera" => [
                            "Consecutivo|",
                            "Fecha de documento|".HelperVarios::setFecha(["formato" => "d/m/Y","fecha" => $strFecha]),
                            "Forma de pago|".strClean($_POST['mediopago']),
                            "Tercero|".$strTercero."-".strClean($_POST["tercero_nombre"]),
                            "Concepto|".$strConcepto
                        ],
                        "detalle" => [
                            "columnas" => ["Ingreso","Seccion presupuestal","Fuente","Valor"],
                            "contenido" => $infoDetalle,
                        ]
                    ];
                    try {
                        $this->model->beginTransaction();

                        if ($intConsecutivo == 0 && checkPermiso("w", $this->rutas[$strTipoLiquidacion])) {
                            $tabla = $this->arrTipoComprobante[$strTipoLiquidacion];
                            $intConsecutivo = searchConsec($tabla, "id_recaudo");

                            $request = $this->model->insertComprobanteCab(
                                $intConsecutivo,
                                $strFecha,
                                $strConcepto,
                                $floatTotal,
                                $strTipoLiquidacion
                            );

                            $request = $this->model->insertLiquidacionCab(
                                $request,
                                $strFecha,
                                $floatTotal,
                                $strConcepto,
                                $strTercero,
                                $strMedioPago,
                                $strTipoLiquidacion
                            );

                            $request = $this->model->insertLiquidacionDet(
                                $intConsecutivo,
                                $detalle,
                                $intCausacion,
                                $strTercero,
                                $strTipoLiquidacion,
                                (string) $_SESSION['cedulausu']
                            );

                            $info["cabecera"][0] = "Consecutivo|".$intConsecutivo;
                            HelperVarios::auditoria($intConsecutivo, 'crear', "", $info);

                            $arrResponse = ["status" => true,"msg" => "Datos guardados.","id" => $intConsecutivo];
                        } elseif ($intConsecutivo != 0 && checkPermiso("u", $this->rutas[$strTipoLiquidacion])) {
                            $request = $this->model->selectDato($intConsecutivo, $strTipoLiquidacion);
                            if ($request["estado"] != "S") {
                                $arrResponse = ["status" => false,"msg" => "Este documento está anulado o pagado, no se puede actualizar.","errores" => []];
                            } else {
                                $data = [
                                    "consecutivo" => $intConsecutivo,
                                    "causacion" => $intCausacion,
                                    "detalle" => $detalle,
                                    "fecha" => $strFecha,
                                    "total" => $floatTotal,
                                    "concepto" => $strConcepto,
                                    "tercero" => $strTercero,
                                    "medio_pago" => $strMedioPago,
                                    "tipo_liquidacion" => $strTipoLiquidacion
                                ];
                                $this->model->updateDatos($data, (string) $_SESSION['cedulausu']);
                                $info["cabecera"][0] = "Consecutivo|".$intConsecutivo;
                                HelperVarios::auditoria($intConsecutivo, 'editar', "", $info);
                                $arrResponse = ["status" => true,"msg" => "Datos actualizados."];
                            }
                        }

                        $this->model->commit();
                    } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                        $this->model->rollBack();
                        $arrResponse = ["status" => false, "msg" => "No se guardó la liquidación: ".$e->getMessage()];
                    } catch (\Throwable $th) {
                        $this->model->rollBack();
                        $arrResponse = ["status" => false, "msg" => 'Ha ocurrido un error, intentelo de nuevo.'];
                        error_log("Error liquidación de ingresos internos: " . $th->getMessage() . " en " . $th->getFile() . ":" . $th->getLine());
                    }
                }

            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function reflejar()
    {
        $id = intval($_POST["id"]);
        $strTipoLiquidacion = strtolower(strClean($_POST["tipo_liquidacion"]));
        $request = $this->model->selectDato($id, $strTipoLiquidacion);
        if (empty($request)) {
            $arrResponse = ["status" => false,"msg" => "Datos no encontrados."];
        } elseif (!checkBlock($_SESSION['cedulausu'], $request["fecha"])) {
            $arrResponse = ["status" => false,"msg" => "No es posible reflejar, la fecha está bloqueada."];
        } else {
            if (checkPermiso("w", "contabilidad/herramientas/reflejar/menu")
                || checkPermiso("u", "contabilidad/herramientas/reflejar/menu")) {
                try {
                    $this->model->beginTransaction();
                    if ($request["estado"] == "N") {
                        $arrResponse = ["status" => false,"msg" => "Este documento fue anulado, no se puede reflejar.","errores" => []];
                    } else {
                        $detalle = $request["det"];
                        $strTercero = $request["tercero"];
                        $strConcepto = $request["concepto"];
                        $strFecha = $request["fecha"];
                        $strMedioPago = $request["medio_pago"] == 1 ? "CSF" : "SSF";
                        $infoDetalle = [];
                        foreach ($detalle as &$det) {
                            $det["ingreso"] = [ "codigo" => $det["codigo_ingreso"], "nombre" => $det["nombre_ingreso"]];
                            $det["seccion"] = [ "codigo" => $det["codigo_seccion"], "nombre" => $det["nombre_seccion"]];
                            $det["fuente"] = [ "codigo" => $det["codigo_fuente"], "nombre" => $det["nombre_fuente"]];

                            $infoDetalle[] = $det["ingreso"]["codigo"]."-".$det["ingreso"]["nombre"].
                            "|".$det["seccion"]["codigo"]."-".$det["seccion"]["nombre"].
                            "|".$det["fuente"]["codigo"]."-".$det["fuente"]["nombre"].
                            "|".formatNum($det["valor"], 2);
                        }
                        $info = [
                            "cabecera" => [
                                "Consecutivo|",
                                "Fecha de documento|".HelperVarios::setFecha(["formato" => "d/m/Y","fecha" => $strFecha]),
                                "Forma de pago|".$strMedioPago,
                                "Tercero|".$strTercero."-".strClean($request["nombre_tercero"]),
                                "Concepto|".$strConcepto
                            ],
                            "detalle" => [
                                "columnas" => ["Ingreso","Seccion presupuestal","Fuente","Valor"],
                                "contenido" => $infoDetalle,
                            ]
                        ];
                        $data = [
                            "consecutivo" => $id,
                            "causacion" => 1,
                            "detalle" => $detalle,
                            "fecha" => $strFecha,
                            "total" => $request["valortotal"],
                            "concepto" => $strConcepto,
                            "tercero" => $strTercero,
                            "medio_pago" => $request["medio_pago"],
                            "tipo_liquidacion" => $strTipoLiquidacion
                        ];
                        $this->model->updateDatos($data, (string) $_SESSION['cedulausu']);
                        HelperVarios::auditoria(
                            $id,
                            'reflejar',
                            $strTipoLiquidacion == "liquidacion_ingresos" ?
                            "Liquidacion de ingresos" :
                            "Liquidacion transferencia",
                            $info
                        );
                        $arrResponse = ["status" => true,"msg" => "Datos reflejados."];
                    }
                    $this->model->commit();
                } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                    $this->model->rollback();
                    $arrResponse = ["status" => false,"msg" => "No se reflejó la liquidación: ".$e->getMessage()];
                } catch (Exception $e) {
                    $this->model->rollback();
                    error_log("Error al guardar reflejar recaudo: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
                    $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo."];
                }
            }
        }
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function getBuscar()
    {
        if ($_POST) {
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strBuscar = strClean($_POST['buscar']);
            $strCodigo = strClean($_POST['codigo']);
            $strLiquidacion = strClean($_POST['liquidacion']);
            $strDocumento = strClean($_POST['documento']);
            $intPaginas = intval($_POST['paginas']);
            $intPaginaActual = intval($_POST['pagina']);
            $strTipo = strClean($_POST['tipo']);
            $strTipoLiquidacion = strtolower(strClean($_POST["tipo_liquidacion"]));

            if (checkPermiso("r", $this->rutas[$strTipoLiquidacion]) ||
                checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
                if ($strTipo == "terceros") {
                    $request = HelperPaginacion::terceros($intPaginas, $intPaginaActual, $strBuscar);
                } else {
                    $request = $this->model->selectDatos([
                        "fecha_inicial" => $strFechaInicial,
                        "fecha_final" => $strFechaFinal,
                        "buscar" => $strBuscar,
                        "codigo" => $strCodigo,
                        "liquidacion" => $strLiquidacion,
                        "documento" => $strDocumento,
                        "paginas" => $intPaginas,
                        "pagina" => $intPaginaActual,
                        "tipo_liquidacion" => $strTipoLiquidacion
                    ]);
                }

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }

        }

        die();
    }

    public function getDatosIniciales()
    {
        $arrResponse = [
            "secciones" => getSeccionesPresupuestales(),
            "ingresos" => HelperTesoreria::getParametrosIngresos(),
        ];
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);

        die();
    }

    public function getDatos()
    {
        if ($_POST) {
            $id = intval($_POST['codigo']);
            $strTipoLiquidacion = strtolower(strClean($_POST['tipo_liquidacion']));

            if (checkPermiso("r", $this->rutas[$strTipoLiquidacion]) || checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
                $tabla = $this->arrTipoComprobante[$strTipoLiquidacion];
                $request = $this->model->selectDato($id, $strTipoLiquidacion);
                if (!isset($request["id_recaudo"])) {
                    $arrResponse = ["status" => false,"consecutivo" => searchConsec($tabla, "id_recaudo") - 1];
                } else {
                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "secciones" => getSeccionesPresupuestales(),
                        "ingresos" => HelperTesoreria::getParametrosIngresos(),
                        "consecutivos" => getConsecutivos($tabla, "id_recaudo"),
                    ];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }

        die();
    }

    public function delDatos()
    {
        if ($_POST) {
            $id = intval($_POST['id']);
            $strTipoLiquidacion = strtolower(strClean($_POST['tipo_liquidacion']));
            if (checkPermiso("w", $this->rutas[$strTipoLiquidacion])) {
                $request = $this->model->selectDato($id, $strTipoLiquidacion);
                if (!checkBlock($_SESSION['cedulausu'], $request['fecha'])) {
                    $arrResponse = ["status" => false,"msg" => "No es posible anular, la fecha está bloqueada."];
                } else {
                    try {
                        $this->model->beginTransaction();
                        if (empty($request)) {
                            $arrResponse = ["status" => false,"msg" => "El registro que intenta anular no existe."];
                        } elseif ($request["estado"] != "S") {
                            $arrResponse = ["status" => false,"msg" => "La liquidaciòn ya se encuentra anulada o pagada."];
                        } else {
                            $infoDetalle = [];
                            foreach ($request['det'] as $det) {
                                $infoDetalle[] = $det["codigo_ingreso"]."-".$det["nombre_ingreso"].
                                "|".$det["codigo_seccion"]."-".$det["nombre_seccion"].
                                "|".$det["codigo_fuente"]."-".$det["nombre_fuente"].
                                "|".formatNum($det["valor"], 2);
                            }
                            $formaPago = $request['medio_pago'] == 1 ? "CSF" : "SSF";
                            $info = [
                                "cabecera" => [
                                    "Consecutivo|".$id,
                                    "Fecha de documento|".HelperVarios::setFecha(["formato" => "d/m/Y","fecha" => $request["fecha"]]),
                                    "Forma de pago|".$formaPago,
                                    "Tercero|".$request['tercero']."-".$request['nombre_tercero'],
                                    "Concepto|".$request['concepto']
                                ],
                                "detalle" => [
                                    "columnas" => ["Ingreso","Seccion presupuestal","Fuente","Valor"],
                                    "contenido" => $infoDetalle,
                                ]
                            ];
                            $this->model->deleteDatos($id, $strTipoLiquidacion, (string) $_SESSION['cedulausu']);
                            HelperVarios::auditoria($id, 'anular', "", $info);
                            $arrResponse = ["status" => true,"msg" => "Se ha anulado correctamente."];
                        }

                        $this->model->commit();
                    } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                        $this->model->rollback();
                        $arrResponse = ["status" => false,"msg" => "No se anuló la liquidación: ".$e->getMessage()];
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = ["status" => false,"msg" => "Ha ocurrido un error, intente de nuevo.","error" => $e->getMessage()];
                    }
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

}
