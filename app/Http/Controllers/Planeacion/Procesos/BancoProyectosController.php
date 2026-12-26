<?php

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Http\Controllers\Controller;
use Exception;
use HelperPlaneacion;
use HelperVarios;
use Modules\Planeacion\Auditoria\RegistrosAuditados;
use Modules\Planeacion\BancoProyectos\BancoProyectosRecorder;
use Modules\Planeacion\BancoProyectos\InvalidProyecto;
use Modules\Planeacion\BancoProyectos\NuevosRecursos;
use Modules\Planeacion\BancoProyectos\RecursosBanco;
use Throwable;

class BancoProyectosController extends Controller
{
    use ConAuditoriaPlaneacion;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/banco-proyectos/buscar');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "planeacion/procesos/banco-proyectos/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => checkPermiso("w"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/planeacion/procesos/banco-proyectos/buscar"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/banco-proyectos/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/planeacion/procesos/banco-proyectos/buscar"],
            ];
            $data['titulo_pagina'] = "Banco de proyectos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['editable'] = true;
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['js'] = "/Planeacion/Procesos/banco_proyectos.js";
            $this->view->getView($this, "Planeacion/Procesos/BancoProyectos/banco-proyectos-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/planeacion/procesos/banco-proyectos/crear"],
                "guardar" => ["mostrar" => checkPermiso("u"),"funcion" => "save()"],
                "anular" => ["mostrar" => checkPermiso("d"),"nombre" => "Anular","evento" => "v-if=\"strEstadoGuardado === 'S'\" @click","funcion" => "changeStatus(intConsecutivo)"],
                "buscar" => ["mostrar" => true,"url" => URL."/planeacion/procesos/banco-proyectos/buscar"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/banco-proyectos/ver/$consecutivo"],
                "atras" => ["mostrar" => true,"url" => URL."/planeacion/procesos/banco-proyectos/buscar"],
            ];
            $data['titulo_pagina'] = "Banco de proyectos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['editable'] = (bool) checkPermiso("u");
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/Planeacion/Procesos/banco_proyectos.js";
            $this->view->getView($this, "Planeacion/Procesos/BancoProyectos/banco-proyectos-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/planeacion/procesos/banco-proyectos/crear"],
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/procesos/banco-proyectos/buscar"],
            ];
            $data['titulo_pagina'] = "Banco de proyectos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "para";
            $data['vue'] = 1;
            $data['cargando'] = true;
            $data['js'] = "/Planeacion/Procesos/banco_proyectos.js";
            $this->view->getView($this, "Planeacion/Procesos/BancoProyectos/banco-proyectos-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function guardar()
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            if ($_POST) {
                $arrData = json_decode($_POST['data'] ?? '', true);
                if (!is_array($arrData)) {
                    echo json_encode(["status" => false,"msg" => "Los datos enviados no tienen un formato válido."], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $arrValid = [
                    "plan" => $arrData['plan'] ?? '',
                    "sector" => $arrData['sector'] ?? '',
                    "programa" => $arrData['programa'] ?? '',
                    "bpin" => $arrData['bpin'] ?? '',
                    "seccion" => $arrData['seccion'] ?? '',
                    "dependencia" => $arrData['dependencia'] ?? '',
                    "estado_proyecto" => $arrData['estado_proyecto'] ?? '',
                    "objeto" => $arrData['objeto'] ?? '',
                    "rubros" => $arrData['rubros'] ?? [],
                    "responsable" => $arrData['responsable'] ?? '',
                ];

                $errores = validator()->validate([
                    "plan" => "required|numeric;Plan de desarrollo territorial",
                    "sector" => "required",
                    "programa" => "required",
                    "bpin" => "required|min:13",
                    "seccion" => "required",
                    "dependencia" => "required",
                    "objeto" => "required",
                    "estado_proyecto" => "required;estado del proyecto",
                    "rubros" => "array|min:1;estructura presupuestal",
                    "responsable" => "required;responsable",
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
                        $arrData['rubros'] = NuevosRecursos::fromInput($arrData['rubros']);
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
                                if ((new BancoProyectosRecorder(Database::connection()))->estaAnulado($intConsecutivo)) {
                                    echo json_encode(["status" => false,"msg" => "El proyecto está anulado: no se puede modificar."], JSON_UNESCAPED_UNICODE);
                                    die();
                                }
                                (new RecursosBanco(Database::connection()))->revisar($intConsecutivo, (string) $arrData['bpin'], (string) $arrData['dependencia'], $arrData['rubros'], (string) ($arrData['huella'] ?? ''));
                                $antes = $registros->proyecto($intConsecutivo);
                                $request = $this->model->updateDatos($intConsecutivo, $arrData);
                            }
                        }

                        if (!$autorizado) {
                            $arrResponse = ["status" => false,"msg" => "No tiene permisos para realizar esta acción."];
                        } elseif ($request === "existe") {
                            $arrResponse = ["status" => false,"msg" => "Este código BPIN ya existe para esta sección y dependencia, por favor cámbielo."];
                        } elseif ($request > 0 || $request === true) {
                            if ($opcion == 1) {
                                HelperVarios::auditoria($request, 'crear', '', $this->detalle($registros->proyecto((int) $request)->creado()));
                                $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                            } else {
                                HelperVarios::auditoria($intConsecutivo, 'editar', '', $this->detalle($registros->proyecto($intConsecutivo)->cambiosDesde($antes)));
                                $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente.","huella" => (new RecursosBanco(Database::connection()))->huella($intConsecutivo)];
                            }
                        } else {
                            $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo."];
                        }
                    } catch (InvalidProyecto $e) {
                        $arrResponse = ["status" => false,"msg" => $e->getMessage()];
                    } catch (Exception $e) {
                        error_log("BancoProyectos::guardar error: " . $e->getMessage());
                        $arrResponse = ["status" => false,"msg" => "Ocurrió un error al guardar el proyecto. Intente nuevamente."];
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
        if (!checkPermiso("d", "planeacion/procesos/banco-proyectos/buscar")) {
            $arrResponse = ["status" => false,"msg" => "No tiene permiso para esta acción."];
        } else {
            try {
                (new BancoProyectosRecorder(Database::connection()))->anular(intval($_POST['id'] ?? 0), $this->auditoria("planeacion/procesos/banco-proyectos/buscar"), "Banco de proyectos: anular");
                $arrResponse = ["status" => true,"msg" => "Proyecto anulado."];
            } catch (InvalidProyecto $e) {
                $arrResponse = ["status" => false,"msg" => $e->getMessage()];
            } catch (Throwable $e) {
                error_log("BancoProyectos::changeEstado error: ".$e->getMessage());
                $arrResponse = ["status" => false,"msg" => "Ha ocurrido un error, inténtelo de nuevo."];
            }
        }
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function getDatos()
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            if ($_POST) {
                $intId = intval($_POST['codigo'] ?? 0);
                $request = $this->model->selectDatos($intId);
                if (empty($request)) {
                    $arrResponse = ["status" => false,"consecutivo" => max(0, searchConsec("plan_banco_proyectos", "id") - 1)];
                } else {
                    $fechaBase = (!empty($request['fecha_actualizacion']) && $request['fecha_actualizacion'] !== '0000-00-00')
                        ? $request['fecha_actualizacion']
                        : $request['fecha_registro'];
                    $intVigencia = intval(explode("-", $fechaBase)[0]);
                    $arrDependencias = getSeccionesPresupuestales($request['seccion'], $intVigencia);
                    $recursos = new RecursosBanco(Database::connection());
                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "planes" => $this->model->selectPlanes(),
                        "consecutivos" => getConsecutivos("plan_banco_proyectos", "id"),
                        "secciones" => getUnidadesPresupuestales(),
                        "dependencias" => $arrDependencias,
                        "areas" => getAreasPlaneacion(),
                        "huella" => $recursos->huella($intId),
                        "modificaciones" => $recursos->modificaciones($intId),
                    ];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getBuscar()
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            $intPaginas = intval($_POST['paginas'] ?? 0);
            $intPaginaNow = intval($_POST['pagina'] ?? 1);
            $intCodigo = strClean($_POST['codigo'] ?? '');
            $strBuscar = strClean($_POST['buscar'] ?? '');
            $strTipoBusqueda = strClean($_POST['tipo_busqueda'] ?? '');
            $intSector = strClean($_POST['sector'] ?? '');
            $intPlan = intval($_POST['plan'] ?? 0);

            if ($strTipoBusqueda == "fuentes") {
                $request = getPaginacionFuentes($intPaginas, $intPaginaNow, $strBuscar);
            } elseif ($strTipoBusqueda == "sectores") {
                $request = getPaginacionSectoresPlanIndicativo((string)$intPaginas, (string)$intPaginaNow, $strBuscar, $intPlan);
            } elseif ($strTipoBusqueda == "programas") {
                $request = getPaginacionProgramasPlanIndicativo((string)$intPaginas, (string)$intPaginaNow, $intSector, $strBuscar, $intPlan);
            } elseif ($strTipoBusqueda == "terceros") {
                $request = getPaginacionTerceros($intPaginas, $intPaginaNow, $strBuscar);
            } else {
                $strBuscarSector = strClean($_POST['buscar_sector'] ?? '');
                $strBuscarPrograma = strClean($_POST['buscar_programa'] ?? '');
                $strBuscarSubprograma = strClean($_POST['buscar_subprograma'] ?? '');
                $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $intCodigo, $strBuscarSector, $strBuscarPrograma, $strBuscarSubprograma, $strBuscar);
            }
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatosIniciales()
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            $arrResponse = [
                "planes" => $this->model->selectPlanes(),
                "secciones" => getUnidadesPresupuestales(),
                "areas" => getAreasPlaneacion(),
            ];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDependencias()
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            $intVigencia = intval($_POST['vigencia'] ?? 0);
            $strSeccion = strClean($_POST['seccion'] ?? '');
            echo json_encode(getSeccionesPresupuestales($strSeccion, $intVigencia), JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getIndicadores()
    {
        if (checkPermiso("r", "planeacion/procesos/banco-proyectos/buscar")) {
            $strPrograma = strClean($_POST['programa'] ?? '');
            $intPlan = intval($_POST['plan'] ?? 0);
            $indicadores = getIndicadores($strPrograma, $intPlan);
            if (count($indicadores) > 0) {
                $cuatrenio = HelperPlaneacion::getCuatrenio($indicadores[0]["plan_id"]);
            } elseif ($intPlan > 0) {
                $cuatrenio = HelperPlaneacion::getCuatrenioPorPdt($intPlan);
            } else {
                $cuatrenio = [];
            }
            $arrResponse = [
                "indicadores" => $indicadores,
                "cuatrenio" => $cuatrenio
            ];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
