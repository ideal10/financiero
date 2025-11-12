<?php
    class Dependencias extends Controllers{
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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                ];
                $data['titulo_pagina'] = "Dependencias";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Presupuesto/dependencias.js";
                $this->view->getView($this,"Parametrizacion/Presupuesto/Dependencias/dependencias-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/ver/$params"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                ];
                $data['titulo_pagina'] = "Dependencias";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Parametrizacion/Presupuesto/dependencias.js";
                $this->view->getView($this,"Parametrizacion/Presupuesto/Dependencias/dependencias-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Dependencias";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/dependencias.js";
                $this->view->getView($this,"Parametrizacion/Presupuesto/Dependencias/dependencias-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $errores = validator()->validate([
                        "vigencia"=>"required|numeric|min:4|max:4;Vigencia",
                        "nombre"=>"required;Nombre",
                        "estado"=>"required;Estado",
                        "seccion"=>"required;Sección",
                        "codigo"=>"required|min:1|max:2;Código",
                    ],$data)->getErrors();

                    if(empty($errores)){
                        $strNombre = strtoupper(strClean($_POST['nombre']));
                        $strEstado = strtoupper(strClean($_POST['estado']));
                        $intSeccion = intval($_POST['seccion']);
                        $strEntidad = strClean($_POST['entidad']);
                        $strCodigo = strtoupper(strClean($_POST['codigo']));
                        $intVigencia = intval($_POST['vigencia']);
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $opcion="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertData($strCodigo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$strCodigo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado);
                        }
                        if($request > 0){
                            if($opcion == 1){
                                //insertAuditoria("hum_auditoria","hum_funciones_id",8,"Crear",$request,"Dependencias","hum_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                //insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar",$intConsecutivo,"Dependencias","hum_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"La dependencia con este código y vigencia ya existe, pruebe con otro.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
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
                        $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("hum_horas_mesuales","id"));
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("hum_horas_mesuales ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatosIniciales(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "secciones"=>$this->model->selectSecciones(),
                    "entidades"=>$this->model->selectAesgpriet()
                );

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $intVigencia = strClean($_POST['vigencia']);
                $strSeccion = strClean($_POST['seccion']);
                $strNombre = strClean($_POST['buscar']);
                $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSeccion,$intVigencia,$strNombre);

                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function changeData(){
            if(!empty($_SESSION)){
                if($_POST){
                    $id = intval($_POST['id']);
                    $estado = $_POST['estado'];
                    $request = $this->model->updateStatus($id,$estado);
                    if($request == 1){
                        insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar estado",$id,"Dependencias","hum_funciones");
                        $arrResponse = array("status"=>true);
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Error");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
