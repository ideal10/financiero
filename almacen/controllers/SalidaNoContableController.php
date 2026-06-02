<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/SalidaNoContableModel.php';
    session_start();
    
    class SalidaNoContableController extends SalidaNoContableModel{
        public function getInitialDataCreate() {
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "bodegas" => $this->getAllBodegas(),
                );  
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataArticulos() {
            if(!empty($_SESSION)){
                $bodega_id = $_POST["bodega_id"];
                $arrResponse = array(
                    "articulos" => $this->getAllArticulos($bodega_id),
                );  
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getTerceros() {
            if(!empty($_SESSION)){
                $txtSearch = $_POST["search_text"];
                $limitePagina = $_POST["limite_pagina"];
                $paginaActual = $_POST["pagina_actual"];
                $request = $this->getAllTerceros($txtSearch, $limitePagina, $paginaActual);
                $total_paginas = $request['total'];
                $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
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

        public function save() {
            if(!empty($_SESSION)){
                $items = [];
                $form = [
                    "consecutivo" => $this->getConsecKardex(2),
                    "fecha" => $_POST["fecha"],
                    "valor_total" => (float) round($_POST["valor_total"], 2),
                    "observaciones" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["observaciones"])))),
                    "tercero_destinatario" => $_POST['tercero_destinatario']
                ];

                $data = json_decode($_POST["items"], true);
                
                foreach ($data as $key => $d) {
                    $items[$key]["cod_articulo"] = (string) $d["codigo"];
                    $items[$key]["modelo"] = (string) $d["modelo"];
                    $items[$key]["bodega"] = (string) $d["codigoBodega"];
                    $items[$key]["cantidad_salida"] = (int) $d["cantidad"];
                    $items[$key]["valor_unitario"] = (float) round($d["valorUnitario"], 2);
                    $items[$key]["valor_total"] = (float) round($d["valorSubTotal"], 2);
                }

                $id = $this->insertSalidaNoContable($form);
                if ($id > 0) {
                    $request = $this->insertSalidaNoContableDet($id, $items);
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

        public function getInitialDataSearch() {
            if(!empty($_SESSION)){
                $txt_search = strClean(replaceChar($_POST["txt_search"]));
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
                $request = $this->anulaSalidaNoContable($id);
                if ($request) {
                    $arrResponse = array('status' => true, 'msg' => 'Registro anulado correctamente.');
                } else {
                    $arrResponse = array('status' => false, 'msg' => 'Error al anular el registro.');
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
    }

    if($_POST){
        $obj = new SalidaNoContableController();
        if ($_POST["action"] == "getDataCreate") {
            $obj->getInitialDataCreate();
        } else if ($_POST["action"] == "getDataArticulos") {
            $obj->getDataArticulos();
        } else if ($_POST["action"] == "save") {
            $obj->save();
        } else if ($_POST["action"] == "getDataSearch") {
            $obj->getInitialDataSearch();
        } else if ($_POST["action"] == "anular") {
            $obj->anular();
        } else if($_POST["action"] == "getDataView") {
            $obj->getInitialDataView();
        } else if ($_POST["action"] == "getTerceros") {
            $obj->getTerceros();
        }
    }

?>
