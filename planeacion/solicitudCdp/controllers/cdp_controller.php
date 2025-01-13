<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/cdp_model.php';
    session_start();
    header('Content-Type: application/json');

    class cdpController extends cdpModel {
        /* crear */
        public function get() {
            if (!empty($_SESSION)) {
                $arrResponse = array(
                    "paa" => $this->get_plan_compras(),
                    "areas" => $this->get_areas(),
                    "tipoGastos" => $this->get_tipos_gastos(),
                    "sectores" => $this->get_sectores(),
                    "secciones" => $this->get_secciones_ppto(),
                    "vigGasto" => $this->get_vigencias_gasto(),
                    "fuentes" => $this->get_fuentes_ccpet(),
                    "detalleSectorial" => $this->get_detalles_sectorial(),
                    "politicasPublicas" => $this->get_politicas_publicas()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function cuentasccpet() {
            if (!empty($_SESSION)) {
                $tipoPresupuesto = $_POST["tipoPresupuesto"];
                if ($tipoPresupuesto == 1) {
                    $tipoGasto = $_POST["tipoGasto"] != "" ? $_POST["tipoGasto"] : 0;
                    $arrResponse = array("cuentas" => $this->get_cuentas_ccpet_funcionamiento($tipoGasto));
                } else {
                    $arrResponse = array("cuentas" => $this->get_cuentas_ccpet_inversion());
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function cpc() {
            if (!empty($_SESSION)) {
                $cuenta = $_POST["cuenta"];
                $arrResponse = array("cpc" => $this->get_cpc($cuenta));
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function programas() {
            if (!empty($_SESSION)) {
                $codSector = $_POST["codSector"];
                $arrResponse = array("programas" => $this->get_programas($codSector));
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function productos() {
            if (!empty($_SESSION)) {
                $codPrograma = $_POST["codPrograma"];
                $arrResponse = array("productos" => $this->get_productos($codPrograma));
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function indicador() {
            if (!empty($_SESSION)) {
                $codProducto = $_POST["codProducto"];
                $arrResponse = array("indicadores" => $this->get_indicadores($codProducto));
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function bpin() {
            if (!empty($_SESSION)) {
                $codIndicador = $_POST["codIndicador"];
                $codSeccion = $_POST["codSeccion"];
                $arrResponse = array("bpin" => $this->get_bpin($codIndicador, $codSeccion));
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saldo() {
            if (!empty($_SESSION))  {
                if($_POST["tipoPresupuesto"] == 1) {
                    $data = [
                        'rubro' => $_POST['cuenta'],
                        'fuente' => $_POST['codFuente'],
                        'tipo_gasto' => $_POST['tipoPresupuesto'],
                        'seccion_presupuestal' => $_POST['codSeccion'],
                        'medio_pago' => $_POST['medioPago'],
                        'vigencia_gasto' => $_POST['vigGasto'],
                        'codProyecto' => "",
                        'programatico' => "",
                    ];
                }
                
                // $saldo = $this->search_saldo($data);
            }
            die();
        }
        /* buscar */

        /* editar */
    }

    if($_POST){
        $obj = new cdpController();
        $accion = $_POST["action"];
        
        if ($accion == "get") {
            $obj->get();
        } else if ($accion == "cuentasccpet") {
            $obj->cuentasccpet();
        } else if ($accion == "cpc") {
            $obj->cpc();
        } else if ($accion == "programa") {
            $obj->programas();
        } else if ($accion == "producto") {
            $obj->productos();
        } else if ($accion == "indicador") {
            $obj->indicador();
        } else if ($accion == "bpin") {
            $obj->bpin();
        } else if ($accion == "saldo") {
            $obj->saldo();
        }
    }
?>