<?php
    class ContratosNovedades extends Controllers{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","gestion-humana/procesos/contratos/menu"),"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/menu"],
                ];
                $data['titulo_pagina'] = "Novedades de contratos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['js'] = "/GestionHumana/Procesos/Contratos/novedades.js";
                $this->view->getView($this,"novedad-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/contratos/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                ];
                $data['titulo_pagina'] = "Novedades de contratos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['js'] = "/GestionHumana/Procesos/Contratos/novedades.js";
                $this->view->getView($this,"novedad-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                $intId = $params;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","gestion-humana/procesos/contratos/menu"),"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u","gestion-humana/procesos/contratos/menu"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/contratos-novedades/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Novedades de contratos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['js'] = "/GestionHumana/Procesos/Contratos/novedades.js";
                $this->view->getView($this,"novedad-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrContratos = $this->model->selectContratos();
                if(!empty($arrContratos)){
                    $arrRequisitos = $this->model->selectRequisitos();
                    $total = count(is_array($arrContratos ?? null) ? $arrContratos : []);
                    for ($p=0; $p < $total; $p++) {
                        $arrCargoRequisitos = $arrContratos[$p]['requisitos'];
                        if(!empty($arrCargoRequisitos)){
                            for ($i=0; $i < count(is_array($arrRequisitos ?? null) ? $arrRequisitos : []) ; $i++) {
                                $areas = $arrRequisitos[$i];
                                $tipos = $areas['tipos'];
                                for ($j=0; $j < count(is_array($tipos ?? null) ? $tipos : []) ; $j++) {
                                    $tipo = $tipos[$j];
                                    $requisitos = $tipo['requisitos'];
                                    for ($k=0; $k < count(is_array($requisitos ?? null) ? $requisitos : [])  ; $k++) {
                                        $requisito = $requisitos[$k];
                                        $cargoReq = array_values(array_filter(is_array($arrCargoRequisitos ?? null) ? $arrCargoRequisitos : [],function($e)use($requisito,$areas,$tipo){
                                            return $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                            && $areas['id'] == $e['funciones_id'];
                                        }));
                                        $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                        $requisito['checked'] = intval($cargoReq[0]['estado']);
                                        $requisitos[$k] = $requisito;
                                    }
                                    $tipos[$j]['requisitos'] = $requisitos;
                                    $tipos[$j]['is_checked'] = !empty(array_filter(is_array($requisitos ?? null) ? $requisitos : [],function($e){return $e['is_checked'] == 1;})) ? 1 : 0;
                                }
                                $arrRequisitos[$i]['tipos'] = $tipos;
                                $arrRequisitos[$i]['is_checked'] = !empty(array_filter(is_array($tipos ?? null) ? $tipos : [],function($e){return $e['is_checked'] == 1;})) ? 1 : 0;
                            }
                            $arrContratos[$p]['requisitos'] = $arrRequisitos;
                        }
                    }
                }
                $arrData = array(
                    "motivos"=>$this->model->selectMotivos(),
                    "contratos"=>$arrContratos,
                    "cargos"=>$this->model->selectCargos(),
                    "terceros"=>getTerceros(),
                    "bancos"=>$this->model->selectBancos(),
                    "periodos"=>$this->model->selectPeriodos(),
                );
                echo json_encode($arrData);
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(empty($_POST['novedad']) || empty($_POST['contrato'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $intNovedad = intval($_POST['novedad']);
                        $intIdMotivo = intval($_POST['motivo']);
                        $arrContrato = json_decode($_POST['contrato'],true);
                        $arrData = json_decode($_POST['data'],true);
                        $opcion = "";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertData($intNovedad,$intIdMotivo,$arrContrato,$arrData);
                        }else{
                            if($_FILES['pdf']){
                                $ruta = 'renovado_'.$intConsecutivo.'_'.bin2hex(random_bytes(6)).'.pdf';
                                uploadFile($_FILES['pdf'],$ruta);
                                $request = $this->model->updateRuta($intConsecutivo,$ruta);
                            }
                        }
                        if($request > 0){
                            if($opcion == 1){
                                if($_FILES['pdf']){
                                    $ruta = 'renovado_'.$request.'_'.bin2hex(random_bytes(6)).'.pdf';
                                    uploadFile($_FILES['pdf'],$ruta);
                                    $this->model->insertRuta($request,$ruta);
                                }
                                insertAuditoria("hum_auditoria","hum_funciones_id",11,"Crear",$request,"Novedad de contrato","hum_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                insertAuditoria("hum_auditoria","hum_funciones_id",11,"Editar",$intConsecutivo,"Novedad de contrato","hum_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Contrato firmado cargado correctamente.");
                            }
                        }else if($request =="existe"){
                            if($intNovedad == 1){
                                $arrResponse = array("status"=>false,"msg"=>"Este contrato ya fue renovado, debe retirarlo para renovarlo de nuevo.");
                            }else if($intNovedad == 2){
                                $arrResponse = array("status"=>false,"msg"=>"Este contrato ya fue retirado, debe renovarlo para retirarlo de nuevo.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectEdit($intId);
                    if(!empty($request)){
                        $arrCargoRequisitos = $request['detalle']['requisitos'];
                        $arrRequisitos = $this->model->selectRequisitos();
                        if(!empty($arrCargoRequisitos)){
                            for ($i=0; $i < count(is_array($arrRequisitos ?? null) ? $arrRequisitos : []) ; $i++) {
                                $areas = $arrRequisitos[$i];
                                $tipos = $areas['tipos'];
                                for ($j=0; $j < count(is_array($tipos ?? null) ? $tipos : []) ; $j++) {
                                    $tipo = $tipos[$j];
                                    $requisitos = $tipo['requisitos'];
                                    for ($k=0; $k < count(is_array($requisitos ?? null) ? $requisitos : [])  ; $k++) {
                                        $requisito = $requisitos[$k];
                                        $cargoReq = array_values(array_filter(is_array($arrCargoRequisitos ?? null) ? $arrCargoRequisitos : [],function($e)use($requisito,$areas,$tipo){
                                            return $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                            && $areas['id'] == $e['funciones_id'];
                                        }));
                                        $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                        $requisito['checked'] = intval($cargoReq[0]['estado']);
                                        $requisitos[$k] = $requisito;
                                    }
                                    $tipos[$j]['requisitos'] = $requisitos;
                                    $tipos[$j]['is_checked'] = !empty(array_filter(is_array($requisitos ?? null) ? $requisitos : [],function($e){return $e['is_checked'] == 1;})) ? 1 : 0;
                                }
                                $arrRequisitos[$i]['tipos'] = $tipos;
                                $arrRequisitos[$i]['is_checked'] = !empty(array_filter(is_array($tipos ?? null) ? $tipos : [],function($e){return $e['is_checked'] == 1;})) ? 1 : 0;
                            }
                            $request['detalle']['requisitos'] = $arrRequisitos;
                        }
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "motivos"=>$this->model->selectMotivos(),
                            "cargos"=>$this->model->selectCargos(),
                            "terceros"=>getTerceros(),
                            "bancos"=>$this->model->selectBancos(),
                            "periodos"=>$this->model->selectPeriodos(),
                            "consecutivos"=>getConsecutivos("hum_contratos_novedades","id")
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("hum_contratos_novedades ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $request = $this->model->selectSearch();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
