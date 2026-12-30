<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Incapacidades;

use App\Database;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use Modules\GestionHumana\Incapacidad\CalculadoraIncapacidad;
use Modules\GestionHumana\Incapacidad\InvalidIncapacidad;
use Modules\GestionHumana\Incapacidad\Licencia;
use Modules\GestionHumana\Incapacidad\ProrrogaRepository;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Novedad\NovedadNomina;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

class IncapacidadesController extends Controller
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
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/incapacidades/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/incapacidades/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['titulo_pagina'] = "Incapacidades";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/incapacidades.js";
            $this->view->getView($this, "incapacidades-buscar", $data);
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
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/incapacidades/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/incapacidades/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/incapacidades/buscar"],
            ];
            $data['titulo_pagina'] = "Incapacidades";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/incapacidades.js";
            $this->view->getView($this, "incapacidades-crear", $data);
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
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/incapacidades/crear"],
                "guardar" => ["mostrar" => checkPermiso("u"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/incapacidades/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/incapacidades/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/incapacidades/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Incapacidades";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/incapacidades.js";
            $this->view->getView($this, "incapacidades-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getData()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            //El salario es el del año en que empieza; sin año, el actual
            $intVigencia = intval($_POST['vigencia'] ?? date('Y'));
            $arrResponse = [
                "meses" => $this->model->selectMeses(),
                "contratos" => $this->model->selectContratos($intVigencia),
                "licencias" => $this->model->selectLicencias(),
                "porcentajes" => $this->model->selectPorcentajes(),
                "normas" => $this->normas()
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Lo que se paga entre dos fechas (docs/es/gestion-humana/incapacidades.md).
     *
     * POST documento, salario, tipo, fecha_inicial, fecha_final (AAAA-MM-DD) y consecutivo, el que se edita o 0.
     */
    public function calcular()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $licencia = Licencia::tryFrom((string) ($_POST['tipo'] ?? ''));
            $desde = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($_POST['fecha_inicial'] ?? ''));
            $hasta = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($_POST['fecha_final'] ?? ''));
            if ($licencia === null || $desde === false || $hasta === false) {
                $arrResponse = ["status" => false,"msg" => "Escoja el tipo de incapacidad y escriba las dos fechas."];
            } else {
                $db = Database::connection();
                try {
                    $previos = (new ProrrogaRepository($db))->previos((string) ($_POST['documento'] ?? ''), $licencia, $desde, intval($_POST['consecutivo'] ?? 0));
                    $filas = (new CalculadoraIncapacidad((new VariablesGeneralesRepository($db))->salariosMinimos()))
                        ->calcular($licencia, floatval($_POST['salario'] ?? 0), $desde, $hasta, $previos['dias']);
                    $arrResponse = ["status" => true,"filas" => $filas,"previos" => $previos,"pasa_norma" => $licencia->acumulaDias()
                        && $previos['dias'] + array_sum(array_column($filas, 'dias')) > Licencia::DIAS_NORMA];
                } catch (SinVariablesGenerales | InvalidIncapacidad $error) {
                    $arrResponse = ["status" => false,"msg" => $error->getMessage()];
                }
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $arrData = json_decode($_POST['data'], true);
            $arrContrato = json_decode($_POST['contrato'], true);
            if (empty($_POST['fecha_final'])  || empty($arrData) || empty($arrContrato)) {
                $arrResponse = ["status" => false,"msg" => "Error de datos"];
            } else {
                $strTipo = strClean($_POST['tipo']);
                $strFecha = strClean($_POST['fecha']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCheckArl = strClean($_POST['check_arl']);
                $strCheckEps = strClean($_POST['check_eps']);
                $strCheckPara = strClean($_POST['check_para']);
                $intConsecutivo = intval($_POST['consecutivo']);
                $strCodEps = strtoupper(strClean($_POST['cod_eps']));
                $strCodEpsAnt = strtoupper(strClean($_POST['cod_eps_ant']));
                $intVigencia = explode("-", $strFecha)[0];
                $arrMeses = [];
                $totalValor = 0;
                $totalVacaciones = 0;
                foreach ($arrData as &$data) {
                    $data['valor_total'] = intval($data['dias']) * intval($data['valor_dia']);
                    array_push($arrMeses, $data['nombre']);
                    $totalValor += $data['valor_total'];
                    $totalVacaciones += $data['dias'];
                }
                unset($data);
                $strMeses = implode(" - ", array_unique($arrMeses));
                $strMeses = ucwords(strtolower($strMeses));
                $opcion = "";
                $request = 0;
                $arrAntes = $intConsecutivo == 0 ? null : NovedadNomina::Incapacidad->foto(Database::connection(), $intConsecutivo);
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
                            $strCodEps,
                            $strCodEpsAnt,
                            $intVigencia,
                            $strTipo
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
                            $strCodEps,
                            $strCodEpsAnt,
                            $intVigencia,
                            $strTipo
                        );
                    }
                }
                if ($request !== "existe" && $request > 0) {
                    $this->model->insertDet($id, $arrData, $arrContrato, $strTipo);
                    if ($opcion == 1) {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 7, "Crear", $request, "Novedad de incapacidades", "hum_funciones", $this->detalle($id));
                        $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                    } else {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 7, "Editar", $intConsecutivo, "Novedad de incapacidades", "hum_funciones", $this->detalle($id, $arrAntes));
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
        die();
    }

    public function getEdit()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($_POST['codigo']);
            $request = $this->model->selectEdit($intId);
            if (empty($request)) {
                $arrResponse = ["status" => false,"consecutivo" => searchConsec("hum_incapacidades ", "num_inca") - 1];
            } else {
                $arrLicencias = $this->model->selectLicencias();
                $arrContratos = $this->model->selectContratos((int) $request['fecha_ini']);
                $arrMeses = $this->model->selectMeses();
                $contrato = array_first(is_array($arrContratos) ? array_filter($arrContratos, fn ($e) => $request['doc_funcionario'] == $e['tercero']) : []);
                $contrato['salario'] = $request['salario'];
                $request['contrato'] = $contrato;
                $request['paga_ibc'] = $request['paga_ibc'] == "S" ? 1 : 0;
                $request['paga_arl'] = $request['paga_arl'] == "S" ? 1 : 0;
                $request['paga_para'] = $request['paga_para'] == "S" ? 1 : 0;
                $arrResponse = [
                "data" => $request,
                "status" => true,
                "meses" => $arrMeses,
                "contratos" => $arrContratos,
                "licencias" => $arrLicencias,
                "porcentajes" => $this->model->selectPorcentajes(),
                "normas" => $this->normas(),
                "consecutivos" => getConsecutivos("hum_incapacidades", "num_inca")];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSearch()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strCodigo = strClean($_POST['codigo']);
            $strTercero = strClean($_POST['tercero']);
            $request = $this->model->selectSearch($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strCodigo, $strTercero);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
    public function changeData()
    {
        if (checkPermiso("d", "gestion-humana/procesos/nomina/menu")) {
            $id = intval($_POST['id']);
            $estado = $_POST['estado'];
            $arrAntes = NovedadNomina::Incapacidad->foto(Database::connection(), $id);
            $request = $this->model->updateStatus($id, $estado);
            if ($request != 1) {
                $arrResponse = ["status" => false,"msg" => "Error"];
            } else {
                insertAuditoria("hum_auditoria", "hum_funciones_id", 7, "Editar", $id, "Novedad de incapacidades", "hum_funciones", $this->detalle($id, $arrAntes));
                $arrResponse = ["status" => true];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    private function normas(): array
    {
        return (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::Incapacidades);
    }

    /** Lo que va en el detalle de la auditoría. */
    private function detalle(int $intId, ?array $arrAntes = null): array
    {
        return json_decode(NovedadNomina::Incapacidad->auditar(Database::connection(), $intId, $arrAntes)->toJson(), true);
    }
}
