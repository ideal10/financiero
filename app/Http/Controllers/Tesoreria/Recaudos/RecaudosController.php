<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use HelperPaginacion;
use HelperTesoreria;
use HelperVarios;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaFilters;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaListed;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

class RecaudosController extends Controller
{
    private $arrTipoComprobante = [
        "ingresos" => "tesosinreciboscaja",
        "transferencia" => "tesorecaudotransferencia",
    ];

    private $arrCodigos = [
        "ingresos" => "id_recibos",
        "transferencia" => "id_recaudo",
    ];

    private $rutas = [
        "ingresos" => "tesoreria/recaudos/ingresos-internos/crear",
        "transferencia" => "tesoreria/recaudos/transferencia/crear",
    ];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/transferencia/crear')->only(['buscarTransferencia', 'crearTransferencia', 'verTransferencia', 'excelTransferencia']);
        $this->middleware('menu:tesoreria/recaudos/ingresos-internos/crear')->only(['buscar', 'crear', 'ver']);
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "tesoreria/recaudos/ingresos-internos/crear")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/recaudos/ingresos-internos/crear"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/ingresos-internos/buscar"],
            ];

            $data['titulo_pagina'] = "Recaudo de ingresos internos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_recaudo'] = "ingresos";

            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-ingresos-internos-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "tesoreria/recaudos/ingresos-internos/crear")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/ingresos-internos/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo de ingresos internos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['tipo_recaudo'] = "ingresos";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";

            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-ingresos-internos-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "tesoreria/recaudos/ingresos-internos/crear")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "ingresos");

            $estado = $request["estado"] == "S" ? true : false;
            $data['botones'] = [
                "guardar" => ["mostrar" => $estado && checkPermiso("w"),"funcion" => "save()"],
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/recaudos/ingresos-internos/crear"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/ingresos-internos/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "anular" => ["mostrar" => $estado && checkPermiso("d"),"funcion" => "del($intId)"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Recaudo de ingresos internos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_recaudo'] = "ingresos";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-ingresos-internos-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscarTransferencia()
    {
        if (checkPermiso("r", "tesoreria/recaudos/transferencia/crear")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/recaudos/transferencia/crear"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/transferencia/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "excel()"],
            ];

            $data['titulo_pagina'] = "Recaudo de transferencia";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_recaudo'] = "transferencia";

            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-transferencia-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /**
     * POST the filters of the last search: every transfer collection found,
     * not only the page on screen, as an Excel file.
     */
    public function excelTransferencia()
    {
        if (!checkPermiso("r", $this->rutas["transferencia"])) {
            header("location: ".URL);
            die();
        }

        $filters = [
            "fecha_inicial" => strClean($_POST['fecha_inicial'] ?? ''),
            "fecha_final" => strClean($_POST['fecha_final'] ?? ''),
            "buscar" => strClean($_POST['buscar'] ?? ''),
            "codigo" => strClean($_POST['codigo'] ?? ''),
            "liquidacion" => strClean($_POST['liquidacion'] ?? ''),
            "documento" => strClean($_POST['documento'] ?? ''),
        ];
        $found = $this->model->selectDatos($filters + [
            "paginas" => 0,
            "pagina" => 1,
            "tipo_recaudo" => "transferencia",
        ]);

        $spreadsheet = (new RecaudoTransferenciaSpreadsheet(
            Issuer::current(Database::mysqli()),
            RecaudoTransferenciaFilters::fromInput($filters),
            array_map(fn (array $row): RecaudoTransferenciaListed => RecaudoTransferenciaListed::fromRow($row), $found["data"] ?: []),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.RecaudoTransferenciaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    public function crearTransferencia()
    {
        if (checkPermiso("w", "tesoreria/recaudos/transferencia/crear")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/transferencia/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/transferencia/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo de transferencia";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['tipo_recaudo'] = "transferencia";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";

            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-transferencia-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function verTransferencia(string $id = '')
    {
        if (checkPermiso("r", "tesoreria/recaudos/transferencia/crear")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "transferencia");

            $estado = $request["estado"] == "S" ? true : false;
            $data['botones'] = [
                "guardar" => ["mostrar" => $estado && checkPermiso("w"),"funcion" => "save()"],
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/recaudos/transferencia/crear"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/transferencia/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/transferencia/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "anular" => ["mostrar" => $estado && checkPermiso("d"),"funcion" => "del($intId)"],
                "atras" => ["mostrar" => true,"url" => URL."/tesoreria/recaudos/transferencia/buscar"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Recaudo de transferencia";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_recaudo'] = "transferencia";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-transferencia-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscarReflejar()
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/comprobante-ingresos-internos/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['titulo_pagina'] = "Reflejar comprobante de ingresos internos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_recaudo'] = "ingresos";
            $data['contabilidad'] = 1;

            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-ingresos-internos-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function verReflejar(string $id = '')
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "ingresos");

            $estado = $request["estado"] != "N" ? true : false;
            $data['botones'] = [
                "reflejar" => ["mostrar" => $estado && (checkPermiso("w") || checkPermiso("u")),"funcion" => "reflejar($intId)"],
                "buscar" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/comprobante-ingresos-internos/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/comprobante-ingresos-internos/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Reflejar comprobante de ingresos internos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_recaudo'] = "ingresos";
            $data['tipo_pagina'] = 2;
            $data['contabilidad'] = 1;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-ingresos-internos-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscarTransferenciaReflejar()
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/comprobante-transferencia/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['titulo_pagina'] = "Reflejar comprobante de transferencia";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['tipo_recaudo'] = "transferencia";
            $data['contabilidad'] = 1;

            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-transferencia-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function verTransferenciaReflejar(string $id = '')
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $intId = $id;
            $request = $this->model->selectDato($intId, "transferencia");

            $estado = $request["estado"] != "N" ? true : false;
            $data['botones'] = [
                "reflejar" => ["mostrar" => $estado && (checkPermiso("w") || checkPermiso("u")),"funcion" => "reflejar($intId)"],
                "buscar" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/comprobante-transferencia/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/comprobante-transferencia/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf($intId)"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];

            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Reflejar comprobante de transferencia";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_recaudo'] = "transferencia";
            $data['contabilidad'] = 1;
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Recaudos/recaudos.js";
            $this->view->getView($this, "Tesoreria/Recaudos/recaudo-transferencia-ver", $data, true);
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
                $cuentaContable = "";
                $cuentaBanco = "";

                if ($tipoLiquidacion == "ingresos") {
                    $cuentaContable = $request["cuenta_bancaria"];
                } else {
                    $cuentaBanco = $request["cuenta_bancaria"];
                }

                if ($request["medio_pago"] == 2) {
                    $cuenta = HelperVarios::getMedioPago($cuentaContable, $cuentaBanco);
                } else {
                    $cuenta = HelperVarios::getCuentaBanco("", $cuentaContable, $cuentaBanco);
                }

                $request['banco'] = $cuenta;

                $data['titulo_pagina'] = $tipoLiquidacion == "ingresos" ? "COMPROBANTE INGRESOS INTERNOS" : "COMPROBANTE DE TRANSFERENCIA";
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] = $tipoLiquidacion."_$intId";
                $data['data'] = $request;
                $this->view->getView($this, "recaudo-ingresos-internos-pdf", $data);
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
        $data = json_decode(file_get_contents("php://input"), true);
        if (!empty($data)) {
            if (!checkBlock($_SESSION['cedulausu'], $data["fecha"])) {
                $arrResponse = ["status" => false,"msg" => "No es posible guardar, la fecha está bloqueada."];
            } else {
                $arrValid = [
                    "liquidacion" => $data["liquidacion"]['id_recaudo'],
                    "fecha" => $data["fecha"],
                ];
                $arrFields = [
                    "liquidacion" => "required",
                    "fecha" => "required",
                ];
                if ($data["forma"] == "banco") {
                    $arrValid["cuenta"] = $data["banco"]["cuenta"];
                    $arrFields["cuenta"] = "required";
                } else {
                    $arrValid["caja"] = $data["caja"]["cuenta"];
                    $arrFields["caja"] = "required";
                }
                $errores = validator()->validate($arrFields, $arrValid)->getErrors();
                if (!empty($errores)) {
                    $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
                } else {
                    $banco = $data['forma'] != "caja" ? $data["banco"]["cuenta_banco"].'-'.$data["banco"]["nombre"] : $data["caja"]["cuenta"].'-'.$data["caja"]["nombre"];
                    $infoDetalle = [];
                    foreach ($data["liquidacion"]["detalle"] as $det) {
                        $infoDetalle[] = $det["codigo_ingreso"]."-".$det["nombre_ingreso"].
                        "|".$det["codigo_cc"]."-".$det["nombre_centro"].
                        "|".$det["codigo_fuente"]."-".$det["nombre_fuente"].
                        "|".formatNum($det["valor"], 2);
                    }

                    $info = [
                        "cabecera" => [
                            "Consecutivo|",
                            "Fecha de documento|".HelperVarios::setFecha(["formato" => "d/m/Y","fecha" => $data["fecha"]]),
                            "Liquidacion|".$data["liquidacion"]["codigo"],
                            "Forma de pago|".$data["forma"],
                            "Banco|".$banco,
                            "Tercero|".$data["liquidacion"]["tercero"]."-".$data["liquidacion"]["nombre"],
                            "Concepto|".$data["liquidacion"]["concepto"]
                        ],
                        "detalle" => [
                            "columnas" => ["Ingreso","Seccion presupuestal","Fuente","Valor"],
                            "contenido" => $infoDetalle,
                        ]
                    ];

                    try {
                        $this->model->beginTransaction();
                        $consecutivo = $data["consecutivo"];
                        $strTipoRecaudo = $data["tipo_recaudo"];

                        if ($consecutivo == "" && checkPermiso("w", $this->rutas[$strTipoRecaudo])) {
                            $request = $this->model->selectIngresoRecaudo($data["liquidacion"]['id_recaudo'], $strTipoRecaudo);
                            if (!empty($request)) {
                                $arrResponse = ["status" => false,"msg" => "Esta liquidación ya se guardó, intente con otro."];
                            } else {
                                $this->model->insertComprobanteCab(
                                    $data["fecha"],
                                    $data['liquidacion']["concepto"],
                                    $data["liquidacion"]['valortotal'],
                                    $strTipoRecaudo
                                );
                                $isSSF = $data["liquidacion"]['medio_pago'];
                                $banco = $data["forma"] == "banco" ? $data["banco"] : $data["caja"];
                                // The receipt's number is the id the insert gives it (rows and voucher use it), not MAX + 1.
                                $intId = $this->model->insertReciboCab(
                                    0,
                                    $data["fecha"],
                                    $data["liquidacion"]['valortotal'],
                                    $data["forma"],
                                    $data["liquidacion"]['id_recaudo'],
                                    $banco,
                                    $data["liquidacion"]['medio_pago'],
                                    $strTipoRecaudo,
                                    $data["liquidacion"],
                                );
                                $this->model->insertReciboDet(
                                    $intId,
                                    $data['liquidacion']["tercero"],
                                    $data["fecha"],
                                    $data['liquidacion']["detalle"],
                                    $banco,
                                    $data["forma"],
                                    $isSSF,
                                    $strTipoRecaudo,
                                    (string) $_SESSION['cedulausu'],
                                );
                                $this->model->updateRecaudo($data["liquidacion"]['id_recaudo'], $strTipoRecaudo);
                                $info["cabecera"][0] = "Consecutivo|".$intId;
                                HelperVarios::auditoria($intId, 'crear', "", $info);
                                $arrResponse = ["status" => true,"msg" => "Datos guardados.","id" => $intId];
                            }
                        } elseif ($consecutivo != "" && checkPermiso("u", $this->rutas[$strTipoRecaudo])) {
                            $request = $this->model->selectDato($data["consecutivo"], $strTipoRecaudo);
                            if ($request["estado"] != "S") {
                                $arrResponse = ["status" => false,"msg" => "Este documento fue anulado, no se puede actualizar.","errores" => []];
                            } else {
                                $data["tipo_recaudo"] = $strTipoRecaudo;
                                $this->model->updateDatos($data, (string) $_SESSION['cedulausu']);
                                $info["cabecera"][0] = "Consecutivo|".$data["consecutivo"];
                                HelperVarios::auditoria($data["consecutivo"], 'editar', "", $info);
                                $arrResponse = ["status" => true,"msg" => "Datos actualizados."];
                            }
                        }

                        $this->model->commit();
                    } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                        $this->model->rollback();
                        $arrResponse = ["status" => false,"msg" => "No se guardó el recaudo: ".$e->getMessage()];
                    } catch (Exception $e) {
                        $this->model->rollback();
                        error_log("Error al guardar recaudo: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
                        $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo."];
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
        $strTipoRecaudo = strtolower(strClean($_POST["tipo_recaudo"]));
        $request = $this->getDatosOrdenados($id, $strTipoRecaudo);
        if (empty($request)) {
            $arrResponse = ["status" => false,"msg" => "Datos no encontrados."];
        } elseif (!checkBlock($_SESSION['cedulausu'], $request["fecha"])) {
            $arrResponse = ["status" => false,"msg" => "No es posible reflejar, la fecha está bloqueada."];
        } else {
            if (checkPermiso("w", "contabilidad/herramientas/reflejar/menu") ||
            checkPermiso("u", "contabilidad/herramientas/reflejar/menu")) {
                try {
                    $this->model->beginTransaction();
                    if ($request["estado"] == "N") {
                        $arrResponse = ["status" => false,"msg" => "Este documento fue anulado, no se puede reflejar.","errores" => []];
                    } else {
                        $request["tipo_recaudo"] = $strTipoRecaudo;
                        $this->model->updateDatos($request, (string) $_SESSION['cedulausu']);
                        $banco = $request['forma'] != "caja" ? $request["banco"]["cuenta_banco"].'-'.$request["banco"]["nombre"] : $request["caja"]["cuenta"].'-'.$request["caja"]["nombre"];
                        $infoDetalle = [];
                        foreach ($request["liquidacion"]["detalle"] as $det) {
                            $infoDetalle[] = $det["codigo_ingreso"]."-".$det["nombre_ingreso"].
                            "|".$det["codigo_cc"]."-".$det["nombre_centro"].
                            "|".$det["codigo_fuente"]."-".$det["nombre_fuente"].
                            "|".formatNum($det["valor"], 2);
                        }
                        $info = [
                            "cabecera" => [
                                "Consecutivo|".$request["consecutivo"],
                                "Fecha de documento|".HelperVarios::setFecha(["formato" => "d/m/Y","fecha" => $request["fecha"]]),
                                "Liquidacion|".$request["liquidacion"]["codigo"],
                                "Forma de pago|".$request["forma"],
                                "Banco|".$banco,
                                "Tercero|".$request["liquidacion"]["tercero"]."-".$request["liquidacion"]["nombre"],
                                "Concepto|".$request["liquidacion"]["concepto"]
                            ],
                            "detalle" => [
                                "columnas" => ["Ingreso","Seccion presupuestal","Fuente","Valor"],
                                "contenido" => $infoDetalle,
                            ]
                        ];
                        HelperVarios::auditoria(
                            $request["consecutivo"],
                            'reflejar',
                            $strTipoRecaudo == "ingresos" ?
                            "Comprobante de ingresos" :
                            "Comprobante de transferencia",
                            $info
                        );
                        $arrResponse = ["status" => true,"msg" => "Datos reflejados."];
                    }
                    $this->model->commit();
                } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                    $this->model->rollback();
                    $arrResponse = ["status" => false,"msg" => "No se reflejó el recaudo: ".$e->getMessage()];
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
            $strTipoRecaudo = strtolower(strClean($_POST["tipo_recaudo"]));

            if (checkPermiso("r", $this->rutas[$strTipoRecaudo]) || checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
                if ($strTipo == "bancos") {
                    $request = HelperPaginacion::cuentasBancarias($intPaginas, $intPaginaActual, $strBuscar);
                } elseif ($strTipo == "medios_pago") {
                    $request = HelperPaginacion::mediosDePago($intPaginas, $intPaginaActual, $strBuscar);
                } elseif ($strTipo == "liquidaciones") {
                    $request = $this->model->selectLiquidaciones([
                        "paginas" => $intPaginas,
                        "pagina" => $intPaginaActual,
                        "buscar" => $strBuscar,
                        "tipo_recaudo" => $strTipoRecaudo
                    ]);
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
                        "tipo_recaudo" => $strTipoRecaudo
                    ]);
                }

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getDatosIniciales()
    {

        $request = HelperTesoreria::getCuentaCaja();
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function getDatos()
    {
        if ($_POST) {
            $id = intval($_POST['codigo']);
            $strTipoRecaudo = strtolower(strClean($_POST["tipo_recaudo"]));
            if (checkPermiso("r", $this->rutas[$strTipoRecaudo]) || checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
                $request = $this->getDatosOrdenados($id, $strTipoRecaudo);
                if (empty($request)) {
                    $arrResponse = [
                        "status" => false,
                        "consecutivo" => searchConsec(
                            $this->arrTipoComprobante[$strTipoRecaudo],
                            $this->arrCodigos[$strTipoRecaudo]
                        ) - 1
                    ];
                } else {
                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "consecutivos" => getConsecutivos(
                            $this->arrTipoComprobante[$strTipoRecaudo],
                            $this->arrCodigos[$strTipoRecaudo]
                        ),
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
            $tipoRecaudo = strtolower(strClean($_POST['tipo_recaudo']));
            if (checkPermiso("d", $this->rutas[$tipoRecaudo])) {
                $data = $this->model->selectDato($id, $tipoRecaudo);
                if (!checkBlock($_SESSION['cedulausu'], $data['fecha'])) {
                    $arrResponse = ["status" => false,"msg" => "No es posible anular, la fecha está bloqueada."];
                } else {
                    try {
                        $this->model->beginTransaction();
                        $request = $this->model->deleteDatos($id, $tipoRecaudo, (string) $_SESSION['cedulausu']);
                        if ($request != 1) {
                            $arrResponse = ["status" => false,"msg" => "El registro que intenta anular no existe."];
                        } else {
                            $cuenta = HelperPaginacion::cuentasBancarias(1, 1, $data['ncuentaban'])['data'][0];
                            $data['banco'] = $cuenta;
                            $data["caja"] = HelperTesoreria::getCuentaCaja();
                            $banco = $data['recaudado'] != "caja" ? $data["banco"]["cuenta_banco"].'-'.$data["banco"]["nombre"] : $data["caja"]["cuenta"].'-'.$data["caja"]["nombre"];
                            $infoDetalle = [];
                            foreach ($data["detalle"] as $det) {
                                $infoDetalle[] = $det["codigo_ingreso"]."-".$det["nombre_ingreso"].
                                "|".$det["codigo_cc"]."-".$det["nombre_centro"].
                                "|".$det["codigo_fuente"]."-".$det["nombre_fuente"].
                                "|".formatNum($det["valor"], 2);
                            }
                            $info = [
                                "cabecera" => [
                                    "Consecutivo|".$data["id_recibos"],
                                    "Fecha de documento|".HelperVarios::setFecha(["formato" => "d/m/Y","fecha" => $data["fecha"]]),
                                    "Liquidacion|".$data["id_recaudo"],
                                    "Forma de pago|".$data["recaudado"],
                                    "Banco|".$banco,
                                    "Tercero|".$data["tercero"]."-".$data["nombre"],
                                    "Concepto|".$data["concepto"]
                                ],
                                "detalle" => [
                                    "columnas" => ["Ingreso","Seccion presupuestal","Fuente","Valor"],
                                    "contenido" => $infoDetalle,
                                ]
                            ];
                            HelperVarios::auditoria($id, 'anular', "", $info);
                            $arrResponse = ["status" => true,"msg" => "Se ha anulado correctamente."];
                        }

                        $this->model->commit();
                    } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                        $this->model->rollback();
                        $arrResponse = ["status" => false,"msg" => "No se anuló el recaudo: ".$e->getMessage()];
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

    private function getDatosOrdenados($id, $strTipoRecaudo)
    {
        $request = $this->model->selectDato($id, $strTipoRecaudo);
        $obj = [];
        if (!empty($request)) {
            $cuentaContable = "";
            $cuentaBanco = "";

            if ($strTipoRecaudo == "ingresos") {
                $cuentaContable = $request["cuenta_bancaria"];
            } else {
                $cuentaBanco = $request["cuenta_bancaria"];
            }

            if ($request["medio_pago"] == 2) {
                $cuenta = HelperVarios::getMedioPago($cuentaContable, $cuentaBanco);
            } else {
                $cuenta = HelperVarios::getCuentaBanco("", $cuentaContable, $cuentaBanco);
            }

            $request['banco'] = $cuenta;

            $obj = [
                "consecutivo" => $request["id_recibos"],
                "fecha" => $request["fecha"],
                "forma" => $request["recaudado"],
                "banco" => $cuenta,
                "tercero" => [ "cedulanit" => $request["tercero"], "nombre" => $request["nombre"]],
                "caja" => HelperTesoreria::getCuentaCaja(),
                "estado" => $request["estado"],
                "liquidacion" => [
                    "medio_pago" => $request["medio_pago"],
                    "codigo" => $request["id_recaudo"],
                    "id_recaudo" => $request["id_recaudo"],
                    "valortotal" => $request["valor"],
                    "nombre" => $request["nombre"],
                    "tercero" => $request["tercero"],
                    "concepto" => $request["concepto"],
                    "detalle" => $request["detalle"],
                    "presupuesto" => $request["presupuesto"],
                ]
            ];
        }

        return $obj;
    }
}
