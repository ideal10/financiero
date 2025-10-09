<?php
    class Perfiles extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
				header('Location: '.URL);
				die();
			}
        }
        public function crear(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/adm-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/buscar"],
                ];
                $data['titulo_pagina'] = "Perfiles";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['modulo'] = "adm";
                $data['js'] = "/Administracion/Sistema/perfiles.js";
                $this->view->getView($this,"/Administracion/Sistema/Usuarios/perfiles-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(isset($_SESSION['login'])){
                $intId = intval($params);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/adm-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Perfiles";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['modulo'] = "adm";
                $data['js'] = "/Administracion/Sistema/perfiles.js";
                $this->view->getView($this,"/Administracion/Sistema/Usuarios/perfiles-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/adm-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/perfiles/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['titulo_pagina'] = "Perfiles";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['modulo'] = "adm";
                $data['js'] = "/Administracion/Sistema/perfiles.js";
                $this->view->getView($this,"/Administracion/Sistema/Usuarios/perfiles-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function guardar(){
            if(isset($_SESSION['login'])){
                if($_POST){
                    $errores = validator()->validate([
                        "nombre"=>"required",
                        "orden"=>"required",
                        "estado"=>"required",
                    ])->getErrors();
                    if(empty($errores)){
                        $strNombre = strClean(ucfirst(strtolower($_POST['nombre'])));
                        $strDescripcion = strClean(ucfirst(strtolower($_POST['descripcion'])));
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $intOrden = intval($_POST['orden']);
                        $intEstado = intval($_POST['estado']);
                        $strImagen =  "";
                        $arrImagen = [];
                        $opcion = "";

                        if(isset($_FILES['imagen'])){
                            $strImagen = "modulo_".bin2hex(random_bytes(6)).'.png';
                            $arrImagen = $_FILES['imagen'];
                        }
                        if($intConsecutivo==0){
                            $opcion = 1;
                            $request = $this->model->insertDatos($strNombre,$strDescripcion,$intOrden,$intEstado,$strImagen);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateDatos($intConsecutivo,$strNombre,$strDescripcion,$intOrden,$intEstado,$strImagen);
                        }
                        if($request > 0){
                            if(!empty($arrImagen)){uploadFile($arrImagen,$strImagen,"/assets/img/");}
                            if($opcion == 1){
                                $arrResponse = array("status" => true, "msg" => 'Datos guardados.',"id"=>$request);
                            }else{
                                $arrResponse = array("status" => true, "msg" => 'Datos actualizados.');
                            }
                        }else if($request == "existe"){
                            $arrResponse = array("status" => false, "msg" => 'El nombre ya existe, intente con otro.');
                        }else{
                            $arrResponse = array("status" => false, "msg" => 'Ha ocurriendo un error, inténtelo de nuevo.');
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getBuscar(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getDatos(){
            if(isset($_SESSION['login'])){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("roles","id_rol"));
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("roles ","id_rol")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function delDatos(){
            if(isset($_SESSION['login'])){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){ 
                        $request = $this->model->deleteDatos($intId);
                        if($request > 0 || $request =="ok"){
                            $arrResponse = array("status"=>true,"msg"=>"Datos eliminados");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido eliminar, intente de nuevo");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha encontrado ninguna información.");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getPermisos(){
            if(isset($_SESSION['login'])){
                if($_POST){
                    $intConsecutivo = intval($_POST['codigo']);
                    $request = $this->model->selectPermisos($intConsecutivo);
                    $arrResponse = [
                        "data"=>$request,
                        "r"=>!empty(array_filter($request,function($e){return $e['r'];})),
                        "w"=>!empty(array_filter($request,function($e){return $e['w'];})),
                        "u"=>!empty(array_filter($request,function($e){return $e['u'];})),
                        "d"=>!empty(array_filter($request,function($e){return $e['d'];})),
                    ];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>