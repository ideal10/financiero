<?php
namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Http\Controllers\Controller;

    class DependenciasController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/presupuesto/dependencias/buscar');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function crear(){
            if(checkPermiso("w")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"save()"],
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

        public function ver(string $consecutivo = ''){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/presupuesto/dependencias/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/ver/$consecutivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                ];
                $data['titulo_pagina'] = "Dependencias";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Presupuesto/dependencias.js";
                $this->view->getView($this,"Parametrizacion/Presupuesto/Dependencias/dependencias-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/presupuesto/dependencias/crear"],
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
            if(checkPermiso("r")){
                if($_POST){
                    $errores = validator()->validate([
                        "vigencia"=>"required|numeric|min:4|max:4;Vigencia",
                        "nombre"=>"required;Nombre",
                        "estado"=>"required;Estado",
                        "seccion"=>"required;Sección",
                        "codigo"=>"required|min:1|max:2;Código",
                    ])->getErrors();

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
                            if(checkPermiso("w")){
                                $opcion = 1;
                                $request = $this->model->insertDatos($strCodigo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado);
                            }
                        }else{
                            if(checkPermiso("u")){
                                $opcion = 2;
                                $request = $this->model->updateDatos($intConsecutivo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado);
                            }
                        }
                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Crear",$request,"Dependencias","ccpet_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                            }else{
                                insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Editar",$intConsecutivo,"Dependencias","ccpet_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"La dependencia con este código y vigencia ya existe, pruebe con otro."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("pptoseccion_presupuestal","id"),
                            "secciones"=>$this->model->selectSecciones(),
                            "entidades"=>$this->model->selectAesgpriet()
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("pptoseccion_presupuestal ","id")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r")){
                $arrResponse = [
                    "secciones"=>$this->model->selectSecciones(),
                    "entidades"=>$this->model->selectAesgpriet()
                ];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r")){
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
    }
?>
