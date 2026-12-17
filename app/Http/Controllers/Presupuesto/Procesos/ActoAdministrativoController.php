<?php
namespace App\Http\Controllers\Presupuesto\Procesos;

use App\Http\Controllers\Controller;
use Exception;

    class ActoAdministrativoController extends Controller{
        private $tipoActo = [
            1=>[
                "permiso"=>"presupuesto/procesos/acto-administrativo/crear",
                "auditoria"=>"ccpet_auditoria","id"=>"ccpet_funciones_id","funciones"=>"ccpet_funciones",
            ],
            2=>[
                "permiso"=>"planeacion/procesos/acto-administrativo/crear",
                "auditoria"=>"plan_auditoria","id"=>"plan_funciones_id","funciones"=>"plan_funciones",
            ]
        ];

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:planeacion/procesos/acto-administrativo/crear')->only(['crearActo', 'verActo', 'buscarActo']);
            $this->middleware('menu:presupuesto/procesos/acto-administrativo/crear')->only(['crear', 'ver', 'buscar']);
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","presupuesto/procesos/acto-administrativo/crear")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] ="Crear";
                $data['tipo_pagina'] = 1;
                $data['tipo_acto'] = 1;
                $data['vue'] = true;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver(string $consecutivo = ''){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/crear")){
                $tipoActo = 1;
                $request = $this->model->selectDato($consecutivo,$tipoActo);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/presupuesto/procesos/acto-administrativo/crear"],
                    "guardar" => ["mostrar"=>$request['estado'] != "N" ? checkPermiso("u") : false,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/ver/$consecutivo"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['tipo_acto'] = $tipoActo;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/crear")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/presupuesto/procesos/acto-administrativo/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['tipo_acto'] = 1;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearActo(){
            if(checkPermiso("w","planeacion/procesos/acto-administrativo/crear")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/acto-administrativo/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/acto-administrativo/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] ="Crear";
                $data['tipo_pagina'] = 1;
                $data['tipo_acto'] = 2;
                $data['vue'] = true;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verActo(string $consecutivo = ''){
            if(checkPermiso("r","planeacion/procesos/acto-administrativo/crear")){
                $tipoActo = 2;
                $request = $this->model->selectDato($consecutivo,$tipoActo);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/acto-administrativo/crear"],
                    "guardar" => ["mostrar"=>$request['estado'] != "N" ? checkPermiso("u") : false,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/acto-administrativo/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/acto-administrativo/ver/$consecutivo"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['tipo_acto'] = $tipoActo;
                $data['vue'] = 1;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarActo(){
            if(checkPermiso("r","planeacion/procesos/acto-administrativo/crear")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/acto-administrativo/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['tipo_acto'] = 2;
                $data['vue'] = 1;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/crear") || 
            checkPermiso("r","planeacion/procesos/acto-administrativo/crear")){
                if(!empty($_POST)){
                    $data = json_decode($_POST['data'],true);
                    $arrValid = [
                        "tipo_acto"=>$data['tipo_acto'],
                        "tipo_acuerdo"=>$data['tipo_acuerdo'],
                        "numero"=>$data['numero'],
                        "descripcion"=>$data['descripcion'],
                        "fecha"=>$data['fecha'],
                    ];

                    $arrCampos = [
                        "tipo_acto"=>"required;tipo de acto",
                        "tipo_acuerdo"=>"required;tipo de acuerdo",
                        "numero"=>"required",
                        "descripcion"=>"required",
                        "fecha"=>"required",
                    ];

                    $errores = validator()->validate($arrCampos,$arrValid)->getErrors();
                    if(empty($errores)){
                        try {
                            $tipoActo = $this->tipoActo[$data['tipo_acto_administrativo']];
                            $intId = intval($data['id']);
                            $opcion = "";

                            $strArchivo =  "";
                            $arrArchivo = [];
                            $opcion = "";
                            if(isset($_FILES['archivo'])){
                                $arrArchivo = $_FILES['archivo'];
                                $tipo = explode(".",$arrArchivo['name'])[1];
                                $strArchivo = "ptto_acto_administrativo_".bin2hex(random_bytes(12)).".$tipo";
                            }
                            $data['archivo'] = $strArchivo;
                            $this->model->beginTransaction();
                            if($intId == 0){
                                if(checkPermiso("w","presupuesto/procesos/acto-administrativo/crear") || 
                                checkPermiso("w","planeacion/procesos/acto-administrativo/crear")){
                                    $request = $this->model->insertDatos($data);
                                    $opcion = 1;
                                }
                            }else{
                                if(checkPermiso("u","presupuesto/procesos/acto-administrativo/crear") || 
                                checkPermiso("u","planeacion/procesos/acto-administrativo/crear")){
                                    $request = $this->model->updateDatos($data);
                                    $opcion = 2;
                                }
                            }
    
                            if($request !== "existe" && $request > 0){
                                if(!empty($arrArchivo)){uploadFile($arrArchivo,$strArchivo,"/assets/files/");} // @storage-path
                                if($opcion == 1){
                                    $arrResponse = [ "status"=>true, "msg"=>"Datos guardados.",  "id"=>$request];
                                    insertAuditoria($tipoActo['auditoria'],$tipoActo['id'],9,"Crear",$request,"Acto administrativo",$tipoActo['funciones']);
                                }else{
                                    $arrResponse = [ "status"=>true, "msg"=>"Datos actualizados."];
                                    insertAuditoria($tipoActo['auditoria'],$tipoActo['id'],9,"Editar",$intId,"Acto administrativo",$tipoActo['funciones']);
                                }
                            }else{
                                $arrResponse = [ "status"=>false, "msg"=>"El número ya existe, pruebe con otro."];
                            }
                            $this->model->commit();
                        } catch (Exception $e) {
                            $this->model->rollback();
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getMessage()];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/crear") || 
            checkPermiso("r","planeacion/procesos/acto-administrativo/crear")){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $intTipo = intval($_POST['tipo_acto_administrativo']);
                    $request = $this->model->selectDatos($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$intTipo);
                    foreach ($request['data'] as &$acto) {
                        $acto['archivo_url'] = $this->archivoUrl((string) $acto['archivo']);
                    }
                    unset($acto);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/crear") || 
            checkPermiso("r","planeacion/procesos/acto-administrativo/crear")){
                if($_POST){
                    $tablas = [
                        1=>"ccpetacuerdos",
                        2=>"plan_acuerdos",
                    ];

                    $id = intval($_POST['codigo']);
                    $intTipo = intval($_POST['tipo_acto_administrativo']);
                    $tabla = $tablas[$intTipo];

                    $request = $this->model->selectDato($id,$intTipo);
                    if(!empty($request)){
                        $request['archivo_url'] = $this->archivoUrl((string) $request['archivo']);
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos($tabla,"id_acuerdo"),
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"id"=>searchConsec($tabla,"id_acuerdo")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function anular(){
            if(checkPermiso("d","presupuesto/procesos/acto-administrativo/crear") || 
            checkPermiso("d","planeacion/procesos/acto-administrativo/crear")){
                if($_POST){
                    $id = intval($_POST['id']);
                    $intTipo = intval($_POST['tipo_acto_administrativo']);
                    $tipoActo = $this->tipoActo[$intTipo];
                    $request = $this->model->selectDato($id,$intTipo);
                    if(!empty($request)){
                        $request = $this->model->deleteDatos($id,$intTipo);
                        if($request == 1){
                            $arrResponse = ["status"=>true,"msg"=>"Se ha anulado correctamente."];
                            insertAuditoria($tipoActo['auditoria'],$tipoActo['id'],9,"Anular",$id,"Acto administrativo",$tipoActo['funciones']);
                        }else if($request == "existe" ){
                            $arrResponse = array("status"=>false,"msg"=>"El acto administrativo ya tiene modificaciones, elimínelas antes de anular.");
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido anular, intente de nuevo."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"El acto administrativo que intenta anular no existe."];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                } 
            }
            die();
        }

        /**
         * The file.php link of an acto's document (stored in the assets
         * files folder of the tenant's uploads), or "" when it has none.
         */
        private function archivoUrl(string $strArchivo): string{
            if($strArchivo == ""){
                return "";
            }
            try {
                return \App\Storage::uploads()->url("assets/files/".$strArchivo);
            } catch (\App\Storage\StorageException) {
                return "";
            }
        }
    }
?>
