<?php
    class Generales extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/buscar"],
                ];
                $data['titulo_pagina'] = "Variables generales";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Nomina/generales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Generales/generales-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/ver/$params"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/buscar"],
                ];
                $data['titulo_pagina'] = "Variables generales";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $params;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Nomina/generales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Generales/generales-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/generales/buscar"],
                ];
                $data['titulo_pagina'] = "Variables generales";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Nomina/generales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Generales/generales-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    $data = json_decode($_POST['data'],true);
                    $errores = validator()->validate([
                        "vigencia"=>"required|numeric|min:4|max:4;Vigencia",
                        "uvt"=>"numeric|min:0;UVT",
                        "salario"=>"numeric;Salario",
                        "base_fondo"=>"numeric;Base fondo de solidaridad",
                        "base_transporte"=>"numeric;Base transporte",
                        "base_alimentacion"=>"numeric;Base alimentación",
                        "alimentacion"=>"numeric;Alimentación",
                        "transporte"=>"numeric;Transporte",
                        "arl"=>"required|numeric;Arl",
                        "icbf"=>"required|numeric;ICBF",
                        "sena"=>"required|numeric;Sena",
                        "inst"=>"required|numeric;Institutos técnicos",
                        "ccf"=>"required|numeric;Caja de compensación",
                        "esap"=>"required|numeric;ESAP",
                    ],$data)->getErrors();
                    
                    if(empty($errores)){
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $data = [
                            intval($_POST['vigencia']),
                            intval($_POST['uvt']),
                            doubleval($_POST['salario']),
                            doubleval($_POST['base_fondo']),
                            doubleval($_POST['base_transporte']),
                            doubleval($_POST['base_alimentacion']),
                            doubleval($_POST['alimentacion']),
                            doubleval($_POST['transporte']),
                            strClean($_POST['arl']),
                            strClean($_POST['icbf']),
                            strClean($_POST['sena']),
                            strClean($_POST['inst']),
                            strClean($_POST['ccf']),
                            strClean($_POST['esap']),
                        ];
                        $opcion="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertData($data);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$data);
                        }
                        if($request > 0){
                            if($opcion == 1){
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Crear",$request,"Variables generales","hum_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar",$intConsecutivo,"Variables generales","hum_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"Esta vigencia ya existe, intente con otra.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);   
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
                        $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("admfiscales","id"));
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("admfiscales ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $strTercero = strtolower(replaceChar(strClean($_POST['tercero'])));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                    if($strTipo == "buscar"){
                        $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strBuscar);
                    }else if($strTipo == "terceros"){
                        $request = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
