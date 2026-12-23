<?php

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Audit\AuditDetail;
use App\Database;
use App\Http\Controllers\Controller;
use Exception;
use HelperVarios;
use Modules\Planeacion\Auditoria\RegistrosAuditados;

class InscripcionProyectoController extends Controller
{
    use ConAuditoriaPlaneacion;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/inscripcion-proyecto/buscar');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => checkPermiso("w"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/planeacion/procesos/inscripcion-proyecto/buscar"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/inscripcion-proyecto/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/planeacion/procesos/inscripcion-proyecto/buscar"],
            ];
            $data['titulo_pagina'] = "Inscripción de proyecto";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['editable'] = true;
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['js'] = "/Planeacion/Procesos/inscripcion_proyecto.js";
            $this->view->getView($this, "Planeacion/Procesos/InscripcionProyecto/inscripcion-proyecto-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/planeacion/procesos/inscripcion-proyecto/crear"],
                "guardar" => ["mostrar" => checkPermiso("u"),"funcion" => "save()"],
                "anular" => ["mostrar" => checkPermiso("d"),"nombre" => "Anular","evento" => "v-if=\"strEstadoGuardado === 'S'\" @click","funcion" => "changeStatus(intConsecutivo)"],
                "buscar" => ["mostrar" => true,"url" => URL."/planeacion/procesos/inscripcion-proyecto/buscar"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/inscripcion-proyecto/ver/$consecutivo"],
                "pdf" => ["mostrar" => true,"evento" => "onclick","funcion" => "mypop=window.open('".URL.'/planeacion/procesos/inscripcion-proyecto/pdf/'.$consecutivo."','',''); mypop.focus();"],
                "atras" => ["mostrar" => true,"url" => URL."/planeacion/procesos/inscripcion-proyecto/buscar"],
            ];
            $data['titulo_pagina'] = "Inscripción de proyecto";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['editable'] = (bool) checkPermiso("u");
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/Planeacion/Procesos/inscripcion_proyecto.js";
            $this->view->getView($this, "Planeacion/Procesos/InscripcionProyecto/inscripcion-proyecto-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf(string $id = '')
    {
        if (checkPermiso("r", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            $intId = intval($id);
            $request = $this->model->selectDatos($intId);
            if (!empty($request)) {
                $data['titulo_pagina'] = "INSCRIPCIÓN DE PROYECTO BPIN";
                $data['modulo'] = "PLANEACIÓN ESTRATÉGICA";
                $data['nombre_archivo'] = "inscripcion_proyecto_bpin_".random_int(0, mt_getrandmax()) * 1000;
                $data['data'] = $request;
                $this->view->getView($this, "Planeacion/Procesos/InscripcionProyecto/inscripcion-proyecto-pdf", $data, true);
            } else {
                header("location: ".URL);
                die();
            }
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/planeacion/procesos/inscripcion-proyecto/crear"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/inscripcion-proyecto/buscar"],
            ];
            $data['titulo_pagina'] = "Inscripción de proyecto";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['js'] = "/Planeacion/Procesos/inscripcion_proyecto.js";
            $this->view->getView($this, "Planeacion/Procesos/InscripcionProyecto/inscripcion-proyecto-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function guardar()
    {
        if (checkPermiso("r", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            if ($_POST) {
                $arrData = json_decode($_POST['data'] ?? '', true);
                if (!is_array($arrData)) {
                    echo json_encode(["status" => false,"msg" => "Los datos enviados no tienen un formato válido."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $arrValid = [
                    "bpin" => $arrData['bpin'] ?? '',
                    "fecha" => $arrData['fecha'] ?? '',
                    "id" => $arrData['id'] ?? '',
                ];

                $errores = validator()->validate([
                    "bpin" => "required;Código BPIN",
                    "fecha" => "required;Fecha de inscripción",
                    "id" => "required|numeric;Proyecto del banco",
                ], $arrValid)->getErrors();

                if (!empty($errores)) {
                    $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
                } else {
                    $intConsecutivo = intval($arrData['consecutivo'] ?? 0);
                    $opcion = 0;
                    $request = 0;
                    $autorizado = false;
                    $registros = new RegistrosAuditados(Database::connection());
                    try {
                        if ($intConsecutivo == 0) {
                            if (checkPermiso("w")) {
                                $autorizado = true;
                                $opcion = 1;
                                $request = $this->model->insertDatos($arrData);
                            }
                        } else {
                            if (checkPermiso("u")) {
                                $autorizado = true;
                                $opcion = 2;
                                $antes = $registros->inscripcion($intConsecutivo);
                                $request = $this->model->updateDatos($intConsecutivo, $arrData);
                            }
                        }

                        if (!$autorizado) {
                            $arrResponse = ["status" => false,"msg" => "No tiene permisos para realizar esta acción."];
                        } elseif ($request === "existe") {
                            $arrResponse = ["status" => false,"msg" => "Este proyecto ya cuenta con una inscripción activa en el cuatrenio."];
                        } elseif ($request === "bloqueado") {
                            $arrResponse = ["status" => false,"msg" => "No es posible modificar una inscripción anulada o que ya tiene certificados expedidos."];
                        } elseif ($request > 0 || $request === true) {
                            if ($opcion == 1) {
                                HelperVarios::auditoria($request, 'crear', '', $this->detalle($registros->inscripcion((int) $request)->creado()));
                                $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                            } else {
                                HelperVarios::auditoria($intConsecutivo, 'editar', '', $this->detalle($registros->inscripcion($intConsecutivo)->cambiosDesde($antes)));
                                $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                            }
                        } else {
                            $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo."];
                        }
                    } catch (Exception $e) {
                        error_log("InscripcionProyecto::guardar error: " . $e->getMessage());
                        $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar la inscripción. Intente nuevamente."];
                    }
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getDatos()
    {
        if (checkPermiso("r", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            if ($_POST) {
                $intId = intval($_POST['codigo'] ?? 0);
                $request = $this->model->selectDatos($intId);
                if (empty($request)) {
                    $arrResponse = ["status" => false,"consecutivo" => max(0, searchConsec("plan_inscripcion_proyectos", "id") - 1)];
                } else {
                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "consecutivos" => getConsecutivos("plan_inscripcion_proyectos", "id"),
                    ];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getBuscar()
    {
        if (checkPermiso("r", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $intConsecutivo = strClean($_POST['consecutivo']);
            $strBuscar = strClean($_POST['buscar']);
            $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
            $strBuscarSector = strClean($_POST['buscar_sector']);
            $strBuscarPrograma = strClean($_POST['buscar_programa']);

            if ($strTipoBusqueda == "banco_proyectos") {
                $request = getPaginacionBancoProyectos($intPaginas, $intPaginaNow, $strBuscarSector, $strBuscarPrograma, $strBuscar);
            } else {
                $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $intConsecutivo, $strBuscarSector, $strBuscarPrograma, $strBuscar);
            }
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatosIniciales()
    {
        if (checkPermiso("r", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            $arrResponse = [
                "sectores" => getSectoresBancoProyectos(),
            ];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function changeEstado()
    {
        if (checkPermiso("d", "planeacion/procesos/inscripcion-proyecto/buscar")) {
            $intId = intval($_POST['id'] ?? 0);
            try {
                $request = $this->model->deleteDatos($intId);
                if ($request === true || $request === 1) {
                    HelperVarios::auditoria($intId, 'anular', '', $this->detalle(AuditDetail::changes(['Inscripción' => (string) $intId], ['Estado' => 'Activa'], ['Estado' => 'Anulada'])));
                    $arrResponse = ["status" => true,"msg" => "Se ha anulado correctamente."];
                } elseif ($request === "con_certificado") {
                    $arrResponse = ["status" => false,"msg" => "No es posible anular esta inscripción porque tiene certificados de proyecto expedidos."];
                } elseif ($request === "ya_anulado") {
                    $arrResponse = ["status" => false,"msg" => "Esta inscripción ya se encuentra anulada."];
                } elseif ($request === "no_existe") {
                    $arrResponse = ["status" => false,"msg" => "El código que intenta anular no existe."];
                } else {
                    $arrResponse = ["status" => false,"msg" => "No se ha podido anular, intente de nuevo."];
                }
            } catch (Exception $e) {
                error_log("InscripcionProyecto::changeEstado error: " . $e->getMessage());
                $arrResponse = ["status" => false,"msg" => "Ocurrió un error al anular la inscripción. Intente nuevamente."];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
