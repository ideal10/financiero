<?php
/**
 * RETIRED: the backend of the legacy CDP request screens
 * (plan-creaSolicitudCdp.php, plan-buscaSolicitudCdp.php,
 * plan-visualizarSolicitudCdp.php), whose actions now live in
 * SolicitudCdpController (presupuesto/procesos/solicitud-cdp/*) and
 * Modules\Presupuesto\SolicitudCdp. Nothing posts here any more, so it
 * answers 410 Gone. The code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/cdp_model.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    class cdpController extends cdpModel {
        /* crear */
        public function get() {
            if (!empty($_SESSION)) {
                $arrResponse = [
                    "paa" => $this->get_plan_compras(),
                    "responsables" => $this->get_responsables_paa(),
                    "fechaMax" => $this->get_fecha_max(),
                    "areas" => $this->get_areas(),
                    "secciones" => $this->get_secciones_ppto(),
                    "vigGasto" => $this->get_vigencias_gasto(),
                    "fuentes" => $this->get_fuentes_ccpet(),
                    "detalleSectorial" => $this->selectCodigosSectoriales(),
                    "politicasPublicas" => $this->get_politicas_publicas(),
                    "sectorial_gasto"=>$this->get_detalles_sectorial(),
                    "configBasica"=>$this->get_config_basica(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function getTipoGastos() {
            if (!empty($_SESSION)) {
                $tipoPresupuesto = $_POST['tipo_presupuesto'];
                $arrResponse = [
                    "tipoGastos" => $this->get_tipos_gastos($tipoPresupuesto)
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
        }

        public function cuentasccpet() {
            if (!empty($_SESSION)) {
                $tipoPresupuesto = $_POST["tipoPresupuesto"];
                if ($tipoPresupuesto == 1 || $tipoPresupuesto == 4 || $tipoPresupuesto == 5) {
                    $tipoGasto = $_POST["tipoGasto"] != "" ? $_POST["tipoGasto"] : 0;
                    $arrResponse = ["cuentas" => $this->get_cuentas_ccpet_funcionamiento($tipoGasto)];
                } else {
                    $arrResponse = ["cuentas" => $this->get_cuentas_ccpet_inversion()];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function rubroPresupuestal() {
            if (!empty($_SESSION)) {
                $dependencia = $_POST["dependencia"];
                $tipoGasto = $_POST["tipoGasto"];
                $area = $_POST["area"];
                $medioPago = $_POST["medioPago"];
                $vigGasto = $_POST["vigGasto"];
                $request = $this->get_rubros_presupuestales_funcionamiento($dependencia, $area, $medioPago, $vigGasto, $tipoGasto);
                $arrResponse = ["data" => $request];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function cpc() {
            if (!empty($_SESSION)) {
                $cuenta = $_POST["cuenta"];
                $arrResponse = ["cpc" => $this->get_cpc($cuenta)];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saldo() {
            if (!empty($_SESSION))  {
                if($_POST["tipoPresupuesto"] == 1) {
                    $data = [
                        'cuenta' => $_POST['cuenta'],
                        'fuente' => $_POST['codFuente'],
                        'tipo_presupuesto' => $_POST['tipoPresupuesto'],
                        'dependencia' => $_POST['codDependencia'],
                        'medio_pago' => $_POST['medioPago'],
                        'vig_gasto' => $_POST['vigGasto'],
                        'area' => $_POST['area'],
                        //'cpc' => $_POST['cpc'],
                        'cpc' => "%",
                        'bpin' => "",
                        'indicador' => "",
                        'vigencia' => ""
                    ];
                } else if ($_POST["tipoPresupuesto"] == 3) {
                    $data = [
                        'cuenta' => "",
                        'fuente' => $_POST['codFuente'],
                        'tipo_presupuesto' => $_POST['tipoPresupuesto'],
                        'dependencia' => $_POST['codDependencia'],
                        'medio_pago' => $_POST['medioPago'],
                        'vig_gasto' => $_POST['vigGasto'],
                        'bpin' => $_POST['bpin'],
                        'indicador' => $_POST['indicador'],
                        'area' => $_POST['area'],
                        'vigencia' => "",
                        "meta"=>$_POST['meta'],
                    ];
                }
                $arrResponse = ["saldo" => $this->search_saldo($data)];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if (!empty($_SESSION)) {
                $dataCab = [
                    "fechaSolicitud" => $_POST["fechaSolicitud"],
                    "fechaVencimiento" => $_POST["fechaVencimiento"],
                    "codAreaSolicitante" => $_POST["codArea"],
                    "idPaa" => $_POST["idPaa"],
                    "tipoPresupuesto" => $_POST["tipoPresupuesto"],
                    "tipoGasto" => $_POST["tipoGasto"],
                    "codSector" => $_POST["codSector"],
                    "tipoDocumento" => $_POST["tipoDocumento"],
                    "tipoContrato" => $_POST["tipoContrato"],
                    "numeroActo" => $_POST["numeroActo"],
                    "fechaActo" => $_POST["fechaActo"],
                    "objeto" => strClean(replaceChar($_POST["objeto"])),
                    "vigencias_futuras"=>json_decode($_POST["vigencias_futuras"],true)
                ];
                $resp = $this->create_cab($dataCab);
                if ($resp > 0) {
                    $detalles = json_decode($_POST['detalles'],true);
                    $this->create_det($resp, $detalles);
                    $arrResponse = ["status" => true, "msg" => "Guardado exitoso", "id" => $resp];
                } else {
                    $arrResponse = ["status" => false, "msg" => "Error en guardado"];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /* editar */
        public function updateSolicitud() {
            if (!empty($_SESSION)) {
                $dataCab = [
                    "fechaSolicitud" => $_POST["fechaSolicitud"],
                    "fechaVencimiento" => $_POST["fechaVencimiento"],
                    "id" => $_POST["id"],
                    "objeto" => strClean(replaceChar($_POST["objeto"])),
                    "vigencias_futuras"=>json_decode($_POST["vigencias_futuras"],true)
                ];

                $vecinas = $this->get_solicitudes_vecinas($dataCab["id"]);
                $anterior = $vecinas["anterior"];
                $siguiente = $vecinas["siguiente"];
                if ($anterior && $dataCab["fechaSolicitud"] < $anterior["fecha_solicitud"]) {
                    $arrResponse = ["status" => false, "msg" => "La fecha de solicitud no puede ser anterior a la de la solicitud Nº " . $anterior["consecutivo"] . " (" . $anterior["fecha_solicitud"] . ")"];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    die();
                }
                if ($siguiente && $dataCab["fechaSolicitud"] > $siguiente["fecha_solicitud"]) {
                    $arrResponse = ["status" => false, "msg" => "La fecha de solicitud no puede ser posterior a la de la solicitud Nº " . $siguiente["consecutivo"] . " (" . $siguiente["fecha_solicitud"] . ")"];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    die();
                }

                $resp = $this->update_cab($dataCab);
                if ($resp > 0) {
                    /* $detalles = json_decode($_POST['detalles'],true);
                    $this->create_det($resp, $detalles); */
                    $arrResponse = ["status" => true, "msg" => "Actualizado exitoso", "id" => $resp];
                } else {
                    $arrResponse = ["status" => false, "msg" => "Error en actualizacion"];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        /* buscar */
        public function getSearch() {
            if (!empty($_SESSION)) {
                $searchObjeto = strClean($_POST['search_objeto']);
                $searchConsecutivo = strClean($_POST['search_consecutivo']);
                $searchEstado = $_POST['search_estado'];
                $limitePagina = (int) $_POST['limite_pagina'];
                $paginaActual = (int) $_POST['pagina_actual'];
                $arrResponse = [
                    "arr_data" => $this->search_data($searchObjeto, $searchConsecutivo, $searchEstado, $limitePagina, $paginaActual)
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function getCdp() {
            if (!empty($_SESSION)) {
                $consecutivoSolicitudCdp = $_POST['consecutivo_solicitud_cdp'];
                $data = $this->getDataCdp($consecutivoSolicitudCdp);
                echo json_encode($data,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anula() {
            if (!empty($_SESSION)) {
                $id = $_POST["id"];
                $resp = $this->anula_solicitud($id);
                if ($resp > 0) {
                    $arrResponse = ["status" => true, "msg" => "Anulado con exito"];
                } else {
                    $arrResponse = ["status" => false, "msg" => "Error al anular"];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        /* editar */
        public function visualizar() {
            if (!empty($_SESSION))  {
                $id = $_POST["id"];
                $dataCab = $this->get_data_cab($id);
                $dataDet = $this->get_data_det($id);
                $valorTotal = $this->sum_total_det($id);
                $consecutivos = $this->get_consecutivos();
                $arrResponse = ["consecutivos" => $consecutivos, "cabecera" => $dataCab, "detalle" => $dataDet, "total" => $valorTotal];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }
    }

    if($_POST){
        $obj = new cdpController();
        $accion = $_POST["action"];
        
        if ($accion == "get") {
            $obj->get();
        } else if ($accion == "cuentasccpet") {
            $obj->cuentasccpet();
        } else if ($accion == "rubroPresupuestal") {
            $obj->rubroPresupuestal();
        } else if ($accion == "cpc") {
            $obj->cpc();
        } else if ($accion == "saldo") {
            $obj->saldo();
        } else if ($accion == "save") {
            $obj->save();
        } else if ($accion == "update") {
            $obj->updateSolicitud();
        }else if ($accion == "getSearch") {
            $obj->getSearch();
        } else if ($accion == "anula") {
            $obj->anula();
        } else if ($accion == "visualizar") {
            $obj->visualizar();
        } else if ($accion == "getTipoGastos") {
            $obj->getTipoGastos();
        } else if ($accion == "getCdp") {
            $obj->getCdp();
        }
    }
?>