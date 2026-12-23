<?php

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Http\Controllers\Controller;
use Exception;
use HelperVarios;
use Modules\Planeacion\Auditoria\RegistrosAuditados;
use Modules\Planeacion\PlanIndicativo\InvalidPlanIndicativo;
use Modules\Planeacion\PlanIndicativo\PlanIndicativoRecorder;
use Throwable;

class PlanIndicativoController extends Controller
{
    use ConAuditoriaPlaneacion;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/plan-indicativo/buscar');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "planeacion/procesos/plan-indicativo/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => checkPermiso("w"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/planeacion/procesos/plan-indicativo/buscar"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/plan-indicativo/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/planeacion/procesos/plan-indicativo/buscar"],
            ];
            $data['titulo_pagina'] = "Plan indicativo";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['editable'] = true;
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['js'] = "/Planeacion/Procesos/plan_indicativo.js";
            $this->view->getView($this, "Planeacion/Procesos/PlanIndicativo/plan-indicativo-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r", "planeacion/procesos/plan-indicativo/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/planeacion/procesos/plan-indicativo/crear"],
                "guardar" => ["mostrar" => checkPermiso("u"),"funcion" => "save()"],
                "anular" => ["mostrar" => checkPermiso("d"),"nombre" => "Inactivar","evento" => "v-if=\"strEstadoGuardado === 'S'\" @click","funcion" => "changeStatus(intConsecutivo)"],
                "buscar" => ["mostrar" => true,"url" => URL."/planeacion/procesos/plan-indicativo/buscar"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/plan-indicativo/ver/$consecutivo"],
                "atras" => ["mostrar" => true,"url" => URL."/planeacion/procesos/plan-indicativo/buscar"],
            ];
            $data['titulo_pagina'] = "Plan indicativo";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['editable'] = (bool) checkPermiso("u");
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/Planeacion/Procesos/plan_indicativo.js";
            $this->view->getView($this, "Planeacion/Procesos/PlanIndicativo/plan-indicativo-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "planeacion/procesos/plan-indicativo/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/planeacion/procesos/plan-indicativo/crear"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/plan-indicativo/buscar"],
            ];
            $data['titulo_pagina'] = "Plan indicativo";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['js'] = "/Planeacion/Procesos/plan_indicativo.js";
            $this->view->getView($this, "Planeacion/Procesos/PlanIndicativo/plan-indicativo-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function guardar()
    {
        if (checkPermiso("r", "planeacion/procesos/plan-indicativo/buscar")) {
            if ($_POST) {
                $arrData = json_decode($_POST['data'] ?? '', true);
                if (!is_array($arrData)) {
                    echo json_encode(["status" => false,"msg" => "Los datos enviados no tienen un formato válido."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $arrValid = [
                    "plan" => $arrData['plan'] ?? '',
                    "lineas" => $arrData['lineas'] ?? [],
                    "indicadores" => $arrData['indicadores'] ?? [],
                    "estado" => $arrData['estado'] ?? ''
                ];

                $errores = validator()->validate([
                    "plan" => "required|numeric;Plan de desarrollo territorial",
                    "lineas" => "required|array|min:1;Líneas estratégicas",
                    "indicadores" => "required|array|min:1;Indicadores",
                    "estado" => "required;Estado",
                ], $arrValid)->getErrors();

                if (empty($errores) && !in_array($arrValid['estado'], ['S', 'N'], true)) {
                    $errores['estado'][] = "El estado seleccionado no es válido.";
                }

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
                                $motivo = $arrValid['estado'] === 'N' ? (new PlanIndicativoRecorder(Database::connection()))->motivoEnUso($intConsecutivo) : '';
                                if ($motivo !== '') {
                                    echo json_encode(["status" => false,"msg" => $motivo], JSON_UNESCAPED_UNICODE);
                                    die();
                                }
                                $antes = $registros->planIndicativo($intConsecutivo);
                                $request = $this->model->updateDatos($intConsecutivo, $arrData);
                            }
                        }

                        if (!$autorizado) {
                            $arrResponse = ["status" => false,"msg" => "No tiene permisos para realizar esta acción."];
                        } elseif ($request === "existe") {
                            $arrResponse = ["status" => false,"msg" => "Este sector y programa ya está asignado al plan indicativo, pruebe con otro."];
                        } elseif ($request > 0 || $request === true) {
                            if ($opcion == 1) {
                                HelperVarios::auditoria($request, 'crear', '', $this->detalle($registros->planIndicativo((int) $request)->creado()));
                                $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                            } else {
                                HelperVarios::auditoria($intConsecutivo, 'editar', '', $this->detalle($registros->planIndicativo($intConsecutivo)->cambiosDesde($antes)));
                                $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                            }
                        } else {
                            $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo."];
                        }
                    } catch (Exception $e) {
                        error_log("PlanIndicativo::guardar error: " . $e->getMessage());
                        $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar el plan indicativo. Intente nuevamente."];
                    }
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    /** POST id. */
    public function changeEstado()
    {
        if (!checkPermiso("d", "planeacion/procesos/plan-indicativo/buscar")) {
            $arrResponse = ["status" => false,"msg" => "No tiene permiso para esta acción."];
        } else {
            try {
                (new PlanIndicativoRecorder(Database::connection()))->inactivar(intval($_POST['id'] ?? 0), $this->auditoria("planeacion/procesos/plan-indicativo/buscar"), "Plan indicativo: inactivar");
                $arrResponse = ["status" => true,"msg" => "Plan indicativo inactivado."];
            } catch (InvalidPlanIndicativo $e) {
                $arrResponse = ["status" => false,"msg" => $e->getMessage()];
            } catch (Throwable $e) {
                error_log("PlanIndicativo::changeEstado error: ".$e->getMessage());
                $arrResponse = ["status" => false,"msg" => "Ha ocurrido un error, inténtelo de nuevo."];
            }
        }
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function getDatos()
    {
        if (checkPermiso("r", "planeacion/procesos/plan-indicativo/buscar")) {
            if ($_POST) {
                $intId = intval($_POST['codigo'] ?? 0);
                $request = $this->model->selectDatos($intId);
                if (empty($request)) {
                    $arrResponse = ["status" => false,"consecutivo" => max(0, searchConsec("plan_indicativo_cab", "id") - 1)];
                } else {
                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "planes" => $this->model->selectPlanes(),
                        "lineas" => $this->model->selectLineasEstrategicas($request['pdt_id']),
                        "consecutivos" => getConsecutivos("plan_indicativo_cab", "id"),
                    ];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getDatosIniciales()
    {
        if (checkPermiso("r", "planeacion/procesos/plan-indicativo/buscar")) {
            $arrResponse = [
                "planes" => $this->model->selectPlanes(),
            ];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getLineasEstrategicas()
    {
        if (checkPermiso("r", "planeacion/procesos/plan-indicativo/buscar")) {
            $id = intval($_POST['id_plan']);
            $request = $this->model->selectLineasEstrategicas($id);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getBuscar()
    {
        if (checkPermiso("r", "planeacion/procesos/plan-indicativo/buscar")) {
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $intCodigo = strClean($_POST['codigo']);
            $strBuscar = strClean($_POST['buscar']);
            $strTipoBusqueda = strClean($_POST['tipo_busqueda']);

            $intSector = strClean($_POST['sector']);
            $strPrograma = strClean($_POST['programa']);
            $strProducto = strClean($_POST['producto']);

            if ($strTipoBusqueda == "sectores") {
                $request = getPaginacionSectores($intPaginas, $intPaginaNow, $strBuscar);
            } elseif ($strTipoBusqueda == "programas") {
                $request = getPaginacionProgramas($intPaginas, $intPaginaNow, $intSector, $strBuscar);
            } elseif ($strTipoBusqueda == "productos") {
                $request = getPaginacionProductos($intPaginas, $intPaginaNow, $strPrograma, $strBuscar);
            } elseif ($strTipoBusqueda == "indicadores") {
                $request = getPaginacionIndicadores($intPaginas, $intPaginaNow, $strProducto, $strBuscar);
            } else {
                $strBuscarSector = strClean($_POST['buscar_sector']);
                $strBuscarPrograma = strClean($_POST['buscar_programa']);
                $strBuscarSubprograma = strClean($_POST['buscar_subprograma']);
                $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $intCodigo, $strBuscarSector, $strBuscarPrograma, $strBuscarSubprograma, $strBuscar);
            }

            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
