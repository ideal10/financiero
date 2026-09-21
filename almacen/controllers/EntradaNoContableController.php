<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/EntradaNoContableModel.php';
    session_start();
    
    class EntradaNoContableController extends EntradaNoContableModel{
        public function getInitialDataCreate() {
            if(!empty($_SESSION)){
                $vigencia = strtoupper($_POST["vigencia"]);
                $arrResponse = array(
                    "rps" => $this->getAllRps($vigencia),
                    "bodegas" => $this->getAllBodegas()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataArticulos() {
            if(!empty($_SESSION)){
                $txt_search = $_POST["txt_search"];
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $request = $this->getAllArticulos($txt_search, $pagina_actual, $limite_pagina);
                $total_paginas = $request['total'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);

                $arrResponse = array(
                    "articulos" => $request["data"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if(!empty($_SESSION)) {
                $data = json_decode($_POST["items"], true);

                $form = [
                    "consecutivo" => $this->getConsecKardex(1),
                    "fecha" => $_POST["fecha"],
                    "rp" => (int) $_POST["rp"],
                    "vig_rp" => $_POST["vigencia_rp"],
                    "valor_total" => round($_POST["valor_total"], 2),
                    "observaciones" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["observaciones"]))))
                ];
                
                foreach ($data as $key => $item) {
                    $items[$key]["cod_articulo"] = $item["codigo"];
                    $items[$key]["bodega"] = $item["codigoBodega"];
                    $items[$key]["marca"] = strClean(replaceChar($item["marca"]));
                    $items[$key]["modelo"] = strClean(replaceChar($item["modelo"]));
                    $items[$key]["serie"] = strClean(replaceChar($item["serie"]));
                    $items[$key]["cantidad_entrada"] = (int) $item["cantidad"];
                    $items[$key]["valor_unitario"] = round($item["valorUnitario"], 2);
                    $items[$key]["valor_total"] = round($item["valorSubTotal"], 2);
                }
                $id = $this->saveRegistroNoContable($form);
                if ($id > 0) {
                    $request = $this->saveRegistroNoContableDet($id, $items);
                    if ($request) {
                        $arrResponse = array('status' => true, 'msg' => 'Registro guardado correctamente.', 'id' => $id);
                    } else {
                        $arrResponse = array('status' => false, 'msg' => 'Error al guardar el registro.');
                    }
                } else {
                    $arrResponse = array('status' => false, 'msg' => 'Error al guardar el registro.');
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataView() {
            if(!empty($_SESSION)){
                $id = $_POST["id"];
                $request = $this->getDataView($id);

                $arrResponse = array(
                    "data_cab" => $request["data_cab"],
                    "data_det" => $request["data_det"],
                    "consecutivos" => $request["consecs"]
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataSearch() {
            if(!empty($_SESSION)){
                $txt_search = $_POST["txt_search"];
                $fecha_ini = $_POST["fecha_ini"];
                $fecha_fin = $_POST["fecha_fin"];
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $request = $this->getDataSearch($pagina_actual, $limite_pagina, $fecha_ini, $fecha_fin, $txt_search);

                $total_paginas = $request['total'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);

                $arrResponse = array(
                    "data" => $request["data"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anular() {
            if(!empty($_SESSION)){
                $id = $_POST["id"];

                $validacion = $this->validaAnular($id);

                if ($validacion) {
                    $request = $this->anularRegistroNoContable($id);
                    if ($request) {
                        $arrResponse = array('status' => true, 'msg' => 'Registro anulado correctamente.');
                    } else {
                        $arrResponse = array('status' => false, 'msg' => 'Error al anular el registro.');
                    }
                } else {
                    $arrResponse = array('status' => false, 'msg' => 'Debes anular primero la salida!');
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function articulosEnRegistroContrato() {
            if(!empty($_SESSION)) {
                $codigoCdp = $_POST['codigo_cdp'];
                $codigoRp = $_POST['codigo_rp'];
                $vigencia = $_POST['vigencia'];

                $articulos = $this->getArticulosRegistroContrato($vigencia, $codigoCdp, $codigoRp);

                if ($articulos != false) {
                    $arrResponse = array('status' => true, 'data' => $articulos);
                } else {
                    $arrResponse = array('status' => false);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new EntradaNoContableController();
        if ($_POST["action"] == "getDataCreate") {
            $obj->getInitialDataCreate();
        } else if ($_POST["action"] == "getDataArticulos") {
            $obj->getDataArticulos();
        } else if ($_POST["action"] == "save") {
            $obj->save();
        } else if ($_POST["action"] == "getDataView") {
            $obj->getInitialDataView();
        } else if ($_POST["action"] == "getDataSearch") {
            $obj->getInitialDataSearch();
        } else if ($_POST["action"] == "anular") {
            $obj->anular();
        } else if ($_POST['action'] == 'getArticulosContrato') {
            $obj->articulosEnRegistroContrato();
        }
    }

?>
