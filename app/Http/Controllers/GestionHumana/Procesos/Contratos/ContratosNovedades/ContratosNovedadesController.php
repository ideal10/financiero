<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosNovedades;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\GestionHumana\Contrato\ContratoRepository;
use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\GestionHumana\Contrato\TipoVinculacion;

class ContratosNovedadesController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/contratos/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }
    public function buscar()
    {
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w", "gestion-humana/procesos/contratos/menu"),"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/crear"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/menu"],
            ];
            $data['titulo_pagina'] = "Novedades de contratos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['js'] = "/GestionHumana/Procesos/Contratos/novedades.js";
            $this->view->getView($this, "novedad-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }
    public function crear()
    {
        if (checkPermiso("w", "gestion-humana/procesos/contratos/menu")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
            ];
            $data['titulo_pagina'] = "Novedades de contratos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Contratos/novedades.js";
            $this->view->getView($this, "novedad-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }
    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            $intId = $id;
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w", "gestion-humana/procesos/contratos/menu"),"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/crear"],
                "guardar" => ["mostrar" => checkPermiso("u", "gestion-humana/procesos/contratos/menu"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Novedades de contratos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['js'] = "/GestionHumana/Procesos/Contratos/novedades.js";
            $this->view->getView($this, "novedad-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }
    public function getData()
    {
        if (!empty($_SESSION)) {
            $arrContratos = $this->model->selectContratos();
            if (!empty($arrContratos)) {
                $arrRequisitos = $this->model->selectRequisitos();
                $vinculaciones = (new ContratoRepository(Database::connection()))->vinculaciones();
                $total = count(is_countable($arrContratos) ? $arrContratos : (array) $arrContratos);
                for ($p = 0; $p < $total; $p++) {
                    $arrContratos[$p]['tipo_vinculacion'] = $vinculaciones[$arrContratos[$p]['id']] ?? '';
                    $arrCargoRequisitos = $arrContratos[$p]['requisitos'];
                    if (!empty($arrCargoRequisitos)) {
                        for ($i = 0; $i < count(is_countable($arrRequisitos) ? $arrRequisitos : (array) $arrRequisitos) ; $i++) {
                            $areas = $arrRequisitos[$i];
                            $tipos = $areas['tipos'];
                            for ($j = 0; $j < count(is_countable($tipos) ? $tipos : (array) $tipos) ; $j++) {
                                $tipo = $tipos[$j];
                                $requisitos = $tipo['requisitos'];
                                for ($k = 0; $k < count(is_countable($requisitos) ? $requisitos : (array) $requisitos)  ; $k++) {
                                    $requisito = $requisitos[$k];
                                    $cargoReq = array_values(is_array($arrCargoRequisitos) ? array_filter($arrCargoRequisitos, fn ($e) => $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                    && $areas['id'] == $e['funciones_id']) : []);
                                    $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                    $requisito['checked'] = intval($cargoReq[0]['estado']);
                                    $requisitos[$k] = $requisito;
                                }
                                $tipos[$j]['requisitos'] = $requisitos;
                                $tipos[$j]['is_checked'] = !empty(is_array($requisitos) ? array_filter($requisitos, fn ($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                            }
                            $arrRequisitos[$i]['tipos'] = $tipos;
                            $arrRequisitos[$i]['is_checked'] = !empty(is_array($tipos) ? array_filter($tipos, fn ($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                        }
                        $arrContratos[$p]['requisitos'] = $arrRequisitos;
                    }
                }
            }
            $arrData = [
                "motivos" => $this->model->selectMotivos(),
                "contratos" => $arrContratos,
                "cargos" => $this->model->selectCargos(),
                "terceros" => getTerceros(),
                "bancos" => $this->model->selectBancos(),
                "periodos" => $this->model->selectPeriodos(),
                "vinculaciones" => TipoVinculacion::opciones(),
            ];
            echo json_encode($arrData);
        }
    }
    public function save()
    {
        if (!empty($_SESSION)) {
            if ($_POST) {
                if (empty($_POST['novedad']) || empty($_POST['contrato'])) {
                    $arrResponse = ["status" => false,"msg" => "Error de datos"];
                } else {
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $intNovedad = intval($_POST['novedad']);
                    $intIdMotivo = intval($_POST['motivo']);
                    $arrContrato = json_decode($_POST['contrato'], true);
                    $arrData = json_decode($_POST['data'], true);
                    $opcion = "";
                    $retiros = new RetiroRepository(Database::connection());
                    $strFechaRetiro = null;
                    if ($intNovedad == 2) {
                        if (!$retiros->actualizada()) {
                            die(json_encode(["status" => false,"msg" => "Falta actualizar la base de datos. Cierre sesión y vuelva a ingresar."], JSON_UNESCAPED_UNICODE));
                        }
                        try {
                            if ($intConsecutivo > 0) {
                                die(json_encode($this->corregirRetiro($retiros, $intConsecutivo, strval($_POST['fecha_retiro'] ?? '')), JSON_UNESCAPED_UNICODE));
                            }
                            $strFechaRetiro = $retiros->revisar(intval($arrContrato['id']), strval($_POST['fecha_retiro'] ?? ''));
                        } catch (InvalidContrato $e) {
                            die(json_encode(["status" => false,"msg" => $e->getMessage()], JSON_UNESCAPED_UNICODE));
                        }
                    }
                    if ($intConsecutivo == 0) {
                        $opcion = 1;
                        $contratos = new ContratoRepository(Database::connection());
                        if ($intNovedad == 1 && $contratos->actualizada()) {
                            try {
                                $duracion = $contratos->renovacion(intval($arrContrato['id']), intval($arrData['contrato']), strval($arrData['fecha_ingreso']), strval($arrData['fecha_terminacion'] ?? ''));
                            } catch (InvalidContrato $e) {
                                die(json_encode(["status" => false,"msg" => $e->getMessage()], JSON_UNESCAPED_UNICODE));
                            }
                            if ($duracion !== null) {
                                $arrData['contrato'] = $duracion->tipo->value;
                                $arrData['fecha_terminacion'] = $duracion->terminacion ?? '';
                            }
                        }
                        $request = $this->model->insertData($intNovedad, $intIdMotivo, $arrContrato, $arrData, $strFechaRetiro);
                    } else {
                        if ($_FILES['pdf']) {
                            $ruta = 'renovado_'.$intConsecutivo.'_'.bin2hex(random_bytes(6)).'.pdf';
                            uploadFile($_FILES['pdf'], $ruta);
                            $request = $this->model->updateRuta($intConsecutivo, $ruta);
                        }
                    }
                    if ($request !== "existe" && $request > 0) {
                        if ($opcion == 1) {
                            if ($_FILES['pdf']) {
                                $ruta = 'renovado_'.$request.'_'.bin2hex(random_bytes(6)).'.pdf';
                                uploadFile($_FILES['pdf'], $ruta);
                                $this->model->insertRuta($request, $ruta);
                            }
                            insertAuditoria("hum_auditoria", "hum_funciones_id", 11, "Crear", $request, "Novedad de contrato", "hum_funciones", $intNovedad == 2 ? json_decode($retiros->auditar((int) $request)->toJson(), true) : []);
                            $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                        } else {
                            insertAuditoria("hum_auditoria", "hum_funciones_id", 11, "Editar", $intConsecutivo, "Novedad de contrato", "hum_funciones");
                            $arrResponse = ["status" => true,"msg" => "Contrato firmado cargado correctamente."];
                        }
                    } elseif ($request == "existe") {
                        if ($intNovedad == 1) {
                            $arrResponse = ["status" => false,"msg" => "Este contrato ya fue renovado, debe retirarlo para renovarlo de nuevo."];
                        } elseif ($intNovedad == 2) {
                            $arrResponse = ["status" => false,"msg" => "Este contrato ya fue retirado, debe renovarlo para retirarlo de nuevo."];
                        }
                    } else {
                        $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
                    }
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
    /**
     * Cambia la fecha de un retiro guardado, que decide cómo se liquidan sus prestaciones.
     *
     * @return array{status: bool, msg: string}
     *
     * @throws InvalidContrato
     */
    private function corregirRetiro(RetiroRepository $retiros, int $intId, string $strFecha): array
    {
        if (!checkPermiso("u", "gestion-humana/procesos/contratos/menu")) {
            return ["status" => false,"msg" => "No tiene permiso para editar."];
        }
        $arrAntes = $retiros->foto($intId);
        $retiros->corregir($intId, $strFecha);
        insertAuditoria("hum_auditoria", "hum_funciones_id", 11, "Editar", $intId, "Novedad de contrato", "hum_funciones", json_decode($retiros->auditar($intId, $arrAntes)->toJson(), true));

        return ["status" => true,"msg" => "Fecha de retiro guardada."];
    }

    public function getEdit()
    {
        if (!empty($_SESSION)) {
            if ($_POST) {
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectEdit($intId);
                if (empty($request)) {
                    $arrResponse = ["status" => false,"consecutivo" => searchConsec("hum_contratos_novedades ", "id") - 1];
                } else {
                    $arrCargoRequisitos = $request['detalle']['requisitos'];
                    $arrRequisitos = $this->model->selectRequisitos();
                    if (!empty($arrCargoRequisitos)) {
                        for ($i = 0; $i < count(is_countable($arrRequisitos) ? $arrRequisitos : (array) $arrRequisitos) ; $i++) {
                            $areas = $arrRequisitos[$i];
                            $tipos = $areas['tipos'];
                            for ($j = 0; $j < count(is_countable($tipos) ? $tipos : (array) $tipos) ; $j++) {
                                $tipo = $tipos[$j];
                                $requisitos = $tipo['requisitos'];
                                for ($k = 0; $k < count(is_countable($requisitos) ? $requisitos : (array) $requisitos)  ; $k++) {
                                    $requisito = $requisitos[$k];
                                    $cargoReq = array_values(is_array($arrCargoRequisitos) ? array_filter($arrCargoRequisitos, fn ($e) => $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                    && $areas['id'] == $e['funciones_id']) : []);
                                    $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                    $requisito['checked'] = intval($cargoReq[0]['estado']);
                                    $requisitos[$k] = $requisito;
                                }
                                $tipos[$j]['requisitos'] = $requisitos;
                                $tipos[$j]['is_checked'] = !empty(is_array($requisitos) ? array_filter($requisitos, fn ($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                            }
                            $arrRequisitos[$i]['tipos'] = $tipos;
                            $arrRequisitos[$i]['is_checked'] = !empty(is_array($tipos) ? array_filter($tipos, fn ($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                        }
                        $request['detalle']['requisitos'] = $arrRequisitos;
                    }
                    if (!empty($request['detalle'])) {
                        $contratos = new ContratoRepository(Database::connection());
                        $request['detalle']['tipo_vinculacion'] = $contratos->vinculaciones()[$request['contrato_id']] ?? '';
                        $request['detalle']['tipo'] = (TipoVinculacion::tryFrom($request['detalle']['tipo_vinculacion']) ?? TipoVinculacion::PorDefinir)->contrato((int) $request['detalle']['tipo'])->value;
                    }
                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "motivos" => $this->model->selectMotivos(),
                        "cargos" => $this->model->selectCargos(),
                        "terceros" => getTerceros(),
                        "bancos" => $this->model->selectBancos(),
                        "periodos" => $this->model->selectPeriodos(),
                        "consecutivos" => getConsecutivos("hum_contratos_novedades", "id"),
                        "vinculaciones" => TipoVinculacion::opciones(),
                    ];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
    public function getSearch()
    {
        if (!empty($_SESSION)) {
            $request = $this->model->selectSearch();
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
