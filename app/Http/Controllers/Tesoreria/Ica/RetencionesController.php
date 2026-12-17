<?php

namespace App\Http\Controllers\Tesoreria\Ica;

use App\Http\Controllers\Controller;

class RetencionesController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/ica/crear');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/ica/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/teso-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/ica/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"]
            ];
            $data['titulo_pagina'] = "Retenciones Ica";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "teso";
            $data['js'] = "/Tesoreria/Ica/retenciones.js";
            $this->view->getView($this, "retenciones-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "tesoreria/ica/crear")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/ica/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/teso-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/ica/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/tesoreria/ica/buscar"],
            ];
            $data['titulo_pagina'] = "Retenciones Ica";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "teso";
            $data['js'] = "/Tesoreria/Ica/retenciones.js";
            $this->view->getView($this, "retenciones-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $intId = $id;
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/tesoreria/ica/crear"],
                "guardar" => ["mostrar" => true,"funcion" => "editar()"],
                "buscar" => ["mostrar" => true,"url" => URL."/tesoreria/ica/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/teso-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/ica/ver/$intId"],
                "pdf" => ["mostrar" => true,"funcion" => "mypop=window.open('".URL."/tesoreria/ica/pdf/$intId"."','','');mypop.focus();"],
                "atras" => ["mostrar" => true,"url" => URL."/tesoreria/ica/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Retenciones Ica";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "teso";
            $data['js'] = "/Tesoreria/Ica/retenciones.js";
            $this->view->getView($this, "retenciones-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf(int $intId)
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $strNombreArchivo = "retenciones_pdf_";
            $data['titulo_pagina'] = "Retenciones Industria y Comercio";
            $data['modulo'] = "TESORERÍA";
            $data['nombre_archivo'] = $strNombreArchivo.random_int(0, mt_getrandmax()) * 1000;
            $data['data'] = $this->model->selectEdit($intId);
            $this->view->getView($this, "retenciones-pdf-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $data['titulo_pagina'] = "RETENCIONES ICA";
            $data['modulo'] = "TESORERIA";
            $data['nombre_archivo'] = "retenciones_ica";
            $data['filtros'] = $_POST['filtros'];

            $this->view->getView($this, "Tesoreria/Ica/retenciones-buscar-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function save()
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $dataCab = [
                "fechaSolicitud" => strClean($_POST["fecha"]),
                "vigenciaPeriodo" => strClean($_POST["vigencia"]),
                "tipoPeriodo" => strClean($_POST["periodo"]),
                "mesPeriodo" => strClean($_POST["mes"]),
                "cuentaBanco" => strClean($_POST["cuenta"]),
                "valorSanciones" => strClean($_POST["sanciones"]),
                "valorIntereses" => strClean($_POST["intereses"]),
                "valorTotal" => floatval($_POST['valor']),
                "terceroRecaudo" => strClean($_POST['codigo']),
                "objeto" => strClean(replaceChar($_POST["descripcion"]))
            ];

            $usuariosHistorial = [
                'user1' => '1006904554'

            ];
            $usuarioActual = $_SESSION['cedulausu'];

            if (checkBlock($usuarioActual, $dataCab['fechaSolicitud']) || in_array($usuarioActual, $usuariosHistorial)) {

                $yearRetencion = date('Y', strtotime($dataCab['fechaSolicitud']));
                $arrData = json_decode($_POST['detalles'], true);

                try {
                    $this->model->beginTransaction();
                    $request = $this->model->insertCab($dataCab);
                    $id = $request;

                    if ($request > 0) {
                        $this->model->insertDet($id, $arrData);
                        $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                        if (!in_array($usuarioActual, $usuariosHistorial) && $yearRetencion > 2025) {
                            $this->model->insertPresupuesto($id, $dataCab['valorTotal'], $yearRetencion);
                            $this->model->insertComprobanteCab($id, $dataCab['objeto'], $dataCab['fechaSolicitud'], 43, $dataCab['valorTotal']);
                            $this->model->insertComprobanteDet($id, $dataCab, $arrData, (string) $_SESSION['cedulausu']);
                        }
                    } else {
                        $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
                    }
                    $this->model->commit();
                } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                    $this->model->rollBack();
                    $arrResponse = ["status" => false,"msg" => "No se guardó la retención: ".$e->getMessage()];
                } catch (\Throwable $th) {
                    $this->model->rollBack();
                    throw $th;
                }

            } else {
                $arrResponse = ["status" => false,"msg" => "No es posible anular, la fecha está bloqueada."];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function editar()
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $dataCab = [
                "idConsecutivo" => strClean($_POST["consecutivo"]),
                "fechaSolicitud" => strClean($_POST["fecha"]),
                "vigenciaPeriodo" => strClean($_POST["vigencia"]),
                "tipoPeriodo" => strClean($_POST["periodo"]),
                "mesPeriodo" => strClean($_POST["mes"]),
                "cuentaBanco" => strClean($_POST["cuenta"]),
                "valorSanciones" => strClean($_POST["sanciones"]),
                "valorIntereses" => strClean($_POST["intereses"]),
                "valorTotal" => floatval($_POST['valor']),
                "terceroRecaudo" => strClean($_POST['codigo']),
                "objeto" => strClean(replaceChar($_POST["descripcion"]))
            ];
            $usuariosHistorial = [
                'user1' => '1006904554'
            ];
            $usuarioActual = $_SESSION['cedulausu'];

            if (checkBlock($_SESSION['cedulausu'], $dataCab['fechaSolicitud']) || in_array($usuarioActual, $usuariosHistorial)) {
                $yearRetencion = date('Y', strtotime($dataCab['fechaSolicitud']));
                $arrData = json_decode($_POST['detalles'], true);

                if (checkPermiso("w", "tesoreria/ica/crear")) {
                    try {
                        $this->model->beginTransaction();
                        $request = $this->model->updateData($dataCab);
                        $id = strClean($_POST["consecutivo"]);

                        if ($request > 0) {
                            $this->model->insertDet($id, $arrData);
                            if (!in_array($usuarioActual, $usuariosHistorial) && $yearRetencion > 2025) {
                                $this->model->insertPresupuesto($id, $dataCab['valorTotal'], $yearRetencion);
                                $this->model->updateComprobanteCab($dataCab);
                                $this->model->insertComprobanteDet($id, $dataCab, $arrData, (string) $_SESSION['cedulausu']);
                            }
                            $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                        } else {
                            $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
                        }
                        $this->model->commit();
                    } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                        $this->model->rollBack();
                        $arrResponse = ["status" => false,"msg" => "No se guardó la retención: ".$e->getMessage()];
                    } catch (\Throwable $th) {
                        $this->model->rollBack();
                        throw $th;
                    }
                }
            } else {
                $arrResponse = ["status" => false,"msg" => "No es posible anular, la fecha está bloqueada."];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getEdit()
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $intId = intval($_POST['codigo']);
            $request = $this->model->selectEdit($intId);
            if (!empty($request)) {
                $arrResponse = [
                    "status" => true,
                    "data" => $request,
                    "consecutivos" => getConsecutivos("tesoindustriaretenciones_cab", "id")
                ];
            } else {
                $arrResponse = ["status" => false,"consecutivo" => searchConsec("tesoindustriaretenciones_cab", "id") - 1];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSearch()
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            $strFechaInicial = strClean($_POST['fecha_inicial'] ?? '');
            $strFechaFinal = strClean($_POST['fecha_final'] ?? '');
            $strDocumento = strClean($_POST['documento'] ?? '');
            $intPaginas = intval($_POST['paginas'] ?? '');
            $intPaginaNow = intval($_POST['pagina'] ?? '');
            $intContrato = strClean($_POST['contrato'] ?? '');
            $strDescripcion = strClean($_POST['descripcion'] ?? '');
            $strBuscar = replaceChar(strClean($_POST['buscar'] ?? ''));
            $strTipo = strtolower(replaceChar(strClean($_POST['tipo'] ?? '')));
            if ($strTipo == "buscar") {
                $request = $this->model->selectSearch($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strDocumento, $intContrato, $strDescripcion);
            } elseif ($strTipo == "bancos") {
                $request = getPaginacionCuentasBancarias($intPaginas, $intPaginaNow, $strBuscar);
            } elseif ($strTipo == "terceros") {
                $request = getPaginacionTerceros($intPaginas, $intPaginaNow, $strBuscar);
            }
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function setAnular()
    {
        if (checkPermiso("r", "tesoreria/ica/crear")) {
            if ($_POST) {
                $intConsecutivo = intval($_POST['id']);
                $request = $this->model->selectId($intConsecutivo);
                if (!empty($request)) {
                    if (checkBlock($_SESSION['cedulausu'], $request['fecha'])) {
                        try {
                            $this->model->beginTransaction();
                            $request = $this->model->updateAnular($intConsecutivo, (string) $_SESSION['cedulausu']);
                            $this->model->commit();
                            if ($request > 0) {
                                $arrResponse = ["status" => true,"msg" => "El egreso se anuló correctamente."];
                            } else {
                                $arrResponse = ["status" => false,"msg" => "El egreso no se ha podido anular, intente de nuevo."];
                            }
                        } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                            $this->model->rollBack();
                            $arrResponse = ["status" => false,"msg" => "No se anuló la retención: ".$e->getMessage()];
                        } catch (\Throwable $th) {
                            $this->model->rollBack();
                            throw $th;
                        }
                    } else {
                        $arrResponse = ["status" => false,"msg" => "No es posible anular, la fecha está bloqueada."];
                    }
                } else {
                    $arrResponse = ["status" => false,"msg" => "No existe el egreso."];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}
