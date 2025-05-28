<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/registro_models.php';
    session_start();
    header('Content-Type: application/json');
    class registroController extends cdpModel {
        /* crear */
        public function get() {

            if (!empty($_SESSION)) {
                $arrResponse = array(
                    "areas" => $this->get_areas(),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function dataSolicitud() {
            if (!empty($_SESSION)) {
                $cdp = $_POST["codCdp"];
                $arrResponse = array(
                    "dataSolicitud" => $this->get_data_solicitud($cdp)
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function bancosTercero() {
            if (!empty($_SESSION)) {
                $documento = $_POST["documento"];
                $arrResponse = array(
                    "bancos" => $this->get_bancos($documento)
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if (!empty($_SESSION)) {
                $intConsecutivo = intval($_POST['consecutivo']);
                $intId = intval($_POST['id']);
                $cab = [
                    "consecutivo"=>$intConsecutivo,
                    "fecha_inicio" => $_POST["fecha_inicio"],
                    "fecha_terminacion" => $_POST["fecha_terminacion"],
                    "fecha" => $_POST["fecha"],
                    "cdp" => $_POST["codCdp"],
                    "contrato" => $_POST["numContrato"],
                    "tercero" => $_POST["tercero"],
                    "objeto" => $_POST["objeto"],
                    "plazo" => $_POST["plazo"],
                    "plazo_dias" => $_POST["plazo_dias"],
                    "garantias" => $_POST["garantias"],
                    "valor" => $_POST["valor"],
                    "formaPago" => $_POST["formaPago"],
                    "cuentaBanco" => $_POST["cuentaBanco"],
                    "tipo_documento"=>$_POST['tipo_documento'],
                    "tipo_contrato"=>$_POST['tipo_contrato'],
                    "id_solicitud"=>$_POST['id_solicitud'],
                    "numero_acto"=>$_POST['numero_acto'],
                    "fecha_acto"=>$_POST['fecha_acto'],
                    "secop_url"=>$_POST['secop_url'],
                    "secop_codigo"=>$_POST['secop_codigo'],
                    "es_adicion"=>$_POST['es_adicion']=="false" ? 0 : 1
                ];
                $opcion = "";
                $items = json_decode($_POST["items"], true);
                $arrAdiciones = json_decode($_POST["adiciones"], true);
                if($intConsecutivo == 0){$opcion=1;$id = $this->insert_cab($cab, $items);}
                else{$opcion=2; $id = $this->update_cab($intConsecutivo,$cab, $items,$arrAdiciones);}

                if ($id > 0) {
                    if($opcion == 1){
                        $arrResponse = array(
                            "status" => true,
                            "msg" => "Guardado exitoso!",
                            "id" => $id
                        );
                    }else{
                        $arrResponse = array(
                            "status" => true,
                            "msg" => "Datos actualizados!",
                            "id" => $intId
                        );
                    }
                } else {
                    $arrResponse = array(
                        "status" => false,
                        "msg" => "Error en guardado!"
                    );
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /* buscar */
        public function search() {
            if (!empty($_SESSION)) {
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strCodigo = strClean($_POST['codigo']);
                $strCdp = strClean($_POST['cdp']);
                $strContrato = strClean($_POST['contrato']);
                $strTercero = strClean($_POST['tercero']);
                $intArea = intval($_POST['area']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                if($strTipoBusqueda == "buscar"){
                    $arrResponse = $this->get_data_search($intPaginas,$intPaginaNow,$strCdp,$strContrato,$strBuscar,$strTercero,$strCodigo);
                }else if($strTipoBusqueda =="terceros"){
                    $arrResponse = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                }else if($strTipoBusqueda =="cdp"){
                    $arrResponse = getPaginacionCdp($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$intArea,$strBuscar,$strCdp);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anula() {
            if (!empty($_SESSION)) {
                $id = $_POST["id"];
                $result = $this->anula_registro($id);
                if ($result) {
                    $arrResponse = array(
                        "status" => true,
                        "msg" => "Anulado exitoso!"
                    );
                } else {
                    $arrResponse = array(
                        "status" => false,
                        "msg" => "Error en anulado!"
                    );
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /* editar */
        public function visualizar() {
            if (!empty($_SESSION)) {
                $id = $_POST["id"];
                $dataCab = $this->get_data_edit($id);
                $dataDet = $this->get_data_edit_det($dataCab["consecutivo"]);
                $dataAdiciones = $this->selectDetAdiciones($dataCab['consecutivo']);
                $arrResponse = array(
                    "arrCab" => $dataCab,
                    "arrDet" => $dataDet,
                    "arrAdiciones"=>$dataAdiciones,
                    "arrIds" => $this->get_consecutivos()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearchTerceros() {
            if (!empty($_SESSION)) {
                $tercero = $_POST["tercero"];
                $terceros = $this->getSearchTercerosContratos($tercero);

                $arrResponse = array(
                    "terceros" => $terceros
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new registroController();
        $accion = $_POST["action"];
        if ($accion == "get") {
            $obj->get();
        } else if ($accion=="dataSolicitud") {
            $obj->dataSolicitud();
        } else if ($accion=="save") {
            $obj->save();
        } else if ($accion == "bancos") {
            $obj->bancosTercero();
        } else if ($accion == "getSearch") {
            $obj->search();
        } else if ($accion == "anula") {
            $obj->anula();
        } else if ($accion == "visualizar") {
            $obj->visualizar();
        }else if ($accion == "searchTerceros") {
            $obj->getSearchTerceros();
        }
    }
?>
