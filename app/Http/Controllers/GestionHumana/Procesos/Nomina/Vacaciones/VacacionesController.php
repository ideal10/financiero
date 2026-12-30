<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Vacaciones;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Novedad\NovedadNomina;
use Modules\GestionHumana\Prestacion\PrestacionesPreliquidacion;
use Modules\GestionHumana\Vacacion\InvalidVacacion;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;

class VacacionesController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/nomina/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/vacaciones/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['titulo_pagina'] = "Vacaciones";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/vacaciones.js";
            $this->view->getView($this, "vacaciones-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/vacaciones/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
            ];
            $data['titulo_pagina'] = "Vacaciones";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/vacaciones.js";
            $this->view->getView($this, "vacaciones-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }
    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = $id;
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/vacaciones/crear"],
                "guardar" => ["mostrar" => checkPermiso("u"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/vacaciones/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Vacaciones";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/vacaciones.js";
            $this->view->getView($this, "vacaciones-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getData()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $this->exigirActualizada();
            //El salario es el del año en que empieza; sin año, el actual
            $intVigencia = intval($_POST['vigencia'] ?? date('Y'));
            $arrResponse = [
                "meses" => $this->model->selectMeses(),
                "contratos" => $this->model->selectContratos($intVigencia),
                "modalidades" => Modalidad::opciones(),
                "diasPorAnios" => Vacacion::DIAS_POR_ANIOS,
                "normas" => $this->normas()
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function save()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $this->exigirActualizada();
                $arrData = json_decode($_POST['data'], true);
                $arrContrato = json_decode($_POST['contrato'], true);
                try {
                    $vacacion = Vacacion::fromInput($_POST);
                    $strError = null;
                } catch (InvalidVacacion $error) {
                    $strError = $error->getMessage();
                }
                // Las compensadas no quitan días de sueldo: no llevan el detalle por mes que lee la nómina.
                $esCompensada = $strError === null && $vacacion->modalidad === Modalidad::Compensadas;
                $arrData = $esCompensada ? [] : $arrData;
                if ($strError !== null) {
                    $arrResponse = ["status" => false,"msg" => $strError];
                } elseif ((empty($arrData) && !$esCompensada) || empty($arrContrato)) {
                    $arrResponse = ["status" => false,"msg" => "Error de datos"];
                } else {
                    $strFecha = strClean($_POST['fecha']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCheckArl = strClean($_POST['check_arl']);
                    $strCheckEps = strClean($_POST['check_eps']);
                    $strCheckPara = strClean($_POST['check_para']);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $strResolucion = strClean($_POST['resolucion']);
                    $intVigencia = explode("-", $strFecha)[0];
                    $arrMeses = [];
                    $totalValor = 0;
                    $totalVacaciones = $esCompensada ? $vacacion->diasCalendario() : 0;
                    foreach ($arrData as $data) {
                        array_push($arrMeses, $data['nombre']);
                        $totalValor += $data['valor_total'];
                        $totalVacaciones += $data['dias'];
                    }
                    $strMeses = implode(" - ", array_unique($arrMeses));
                    $strMeses = ucwords(strtolower($strMeses));
                    $opcion = "";
                    $request = 0;
                    $arrAntes = $intConsecutivo == 0 ? null : NovedadNomina::Vacacion->foto(Database::connection(), $intConsecutivo);
                    if ($intConsecutivo == 0) {
                        if (checkPermiso("w")) {
                            $opcion = 1;
                            $request = $this->model->insertData(
                                $strFecha,
                                $strFechaInicial,
                                $strFechaFinal,
                                $strCheckArl,
                                $strCheckEps,
                                $strCheckPara,
                                $strMeses,
                                $totalValor,
                                $totalVacaciones,
                                $arrContrato,
                                $strResolucion,
                                $intVigencia,
                                $vacacion
                            );
                            $id = $request;
                        }
                    } else {
                        if (checkPermiso("u")) {
                            $opcion = 2;
                            $id = $intConsecutivo;
                            $request = $this->model->updateData(
                                $intConsecutivo,
                                $strFecha,
                                $strFechaInicial,
                                $strFechaFinal,
                                $strCheckArl,
                                $strCheckEps,
                                $strCheckPara,
                                $strMeses,
                                $totalValor,
                                $totalVacaciones,
                                $arrContrato,
                                $strResolucion,
                                $intVigencia,
                                $vacacion
                            );
                        }
                    }
                    if ($request !== "existe" && $request > 0) {
                        $this->model->insertDet($id, $arrData, $arrContrato);
                        if ($opcion == 1) {
                            insertAuditoria("hum_auditoria", "hum_funciones_id", 6, "Crear", $request, "Novedad de vacaciones", "hum_funciones", $this->detalle($id));
                            $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                        } else {
                            insertAuditoria("hum_auditoria", "hum_funciones_id", 6, "Editar", $intConsecutivo, "Novedad de vacaciones", "hum_funciones", $this->detalle($id, $arrAntes));
                            $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                        }
                    } elseif ($request == "existe") {
                        $arrResponse = ["status" => false,"msg" => "El contrato ya tiene este descuento asignado, debe pagarlo por completo o desactivarlo para crear uno nuevo."];
                    } else {
                        $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
                    }
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getEdit()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $this->exigirActualizada();
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectEdit($intId);
                if (empty($request)) {
                    $arrResponse = ["status" => false,"consecutivo" => searchConsec("hum_vacaciones ", "num_vaca") - 1];
                } else {
                    $arrContratos = $this->model->selectContratos((int) $request['fecha_ini']);
                    $arrMeses = $this->model->selectMeses();
                    $arrDet = $request['det'];
                    $totalDet = count(is_countable($arrDet) ? $arrDet : (array) $arrDet);
                    $contrato = array_first(is_array($arrContratos) ? array_filter($arrContratos, fn ($e) => $request['doc_funcionario'] == $e['tercero']) : []);
                    $contrato['salario'] = $request['salario'];
                    $request['contrato'] = $contrato;
                    $request['paga_ibc'] = $request['paga_ibc'] == "S" ? 1 : 0;
                    $request['paga_arl'] = $request['paga_arl'] == "S" ? 1 : 0;
                    $request['paga_para'] = $request['paga_para'] == "S" ? 1 : 0;
                    for ($i = 0; $i < $totalDet ; $i++) {
                        $e = $arrDet[$i];
                        $e['mes'] = array_first(is_array($arrMeses) ? array_filter($arrMeses, fn ($f) => $f['id'] == $e['mes']) : []);
                        $e['valor_dia'] = intval($e['valor_dia']);
                        $e['valor_total'] = intval($e['valor_total']);
                        $arrDet[$i] = $e;
                    }
                    $request['det'] = $arrDet;
                    $arrResponse = [
                    "data" => $request,
                    "status" => true,
                    "meses" => $arrMeses,
                    "contratos" => $arrContratos,
                    "modalidades" => Modalidad::opciones(),
                    "diasPorAnios" => Vacacion::DIAS_POR_ANIOS,
                    "normas" => $this->normas(),
                    "consecutivos" => getConsecutivos("hum_vacaciones", "num_vaca")];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getSearch()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $this->exigirActualizada();
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strTercero = strClean($_POST['tercero']);
                $request = $this->model->selectSearch($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strCodigo, $strTercero);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
    public function changeData()
    {
        if (checkPermiso("u", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $this->exigirActualizada();
                $id = intval($_POST['id']);
                $estado = $_POST['estado'];
                $arrAntes = NovedadNomina::Vacacion->foto(Database::connection(), $id);
                $request = $this->model->updateStatus($id, $estado);
                if ($request != 1) {
                    $arrResponse = ["status" => false,"msg" => "Error"];
                } else {
                    insertAuditoria("hum_auditoria", "hum_funciones_id", 6, "Editar", $id, "Novedad de vacaciones", "hum_funciones", $this->detalle($id, $arrAntes));
                    $arrResponse = ["status" => true];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    /** Responde un aviso y termina si faltan las columnas de una migración: corre al abrir la página de ingreso. */
    private function exigirActualizada(): void
    {
        if (!(new PrestacionesPreliquidacion(Database::connection()))->actualizada()) {
            die(json_encode(["status" => false,"actualizar" => true,"msg" => "Hay una actualización pendiente. Cierre la sesión y vuelva a entrar para terminarla."], JSON_UNESCAPED_UNICODE));
        }
    }

    /** Las del botón Norma. */
    private function normas(): array
    {
        return (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::Vacaciones, ConceptoNorma::IndemnizacionVacaciones);
    }

    /** Lo que va en el detalle de la auditoría. */
    private function detalle(int $intId, ?array $arrAntes = null): array
    {
        return json_decode(NovedadNomina::Vacacion->auditar(Database::connection(), $intId, $arrAntes)->toJson(), true);
    }
}
