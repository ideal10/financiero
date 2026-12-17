<?php
namespace App\Http\Controllers\Administracion\Sistema;

use App\Http\Controllers\Controller;

    class MenuController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(!isset($_SESSION['login']) && $_SESSION['id'] != 1){
				header('Location: '.URL);
				die();
			}
        }
        public function crear(){
            if($_SESSION['id'] == 1){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/adm-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/buscar"],
                ];
                $data['titulo_pagina'] = "Menú de módulos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['modulo'] = "adm";
                $data['js'] = "Administracion/sistema/menu.js";
                $this->view->getView($this,"Administracion/Sistema/Modulos/menu-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $id = ''){
            if($_SESSION['id'] == 1){
                $intId = intval($id);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/adm-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Menú de módulos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['modulo'] = "adm";
                $data['js'] = "Administracion/sistema/menu.js";
                $this->view->getView($this,"Administracion/Sistema/Modulos/menu-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if($_SESSION['id'] == 1){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/adm-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/menu/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['titulo_pagina'] = "Menú de módulos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['modulo'] = "adm";
                $data['js'] = "Administracion/sistema/menu.js";
                $this->view->getView($this,"Administracion/Sistema/Modulos/menu-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function guardar(){
            if($_SESSION['id'] == 1){
                if($_POST){
                    $errores = validator()->validate([
                        "nombre"=>"required",
                        "orden"=>"required",
                        "modulo"=>"required",
                        "estado"=>"required",
                    ])->getErrors();
                    if(empty($errores)){
                        $strNombre = strClean(ucfirst(strtolower($_POST['nombre'])));
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $intOrden = intval($_POST['orden']);
                        $intEstado = intval($_POST['estado']);
                        $intModulo = intval($_POST['modulo']);
                        $opcion = "";
                        if($intConsecutivo==0){
                            $opcion = 1;
                            $request = $this->model->insertDatos($strNombre,$intOrden,$intEstado,$intModulo);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateDatos($intConsecutivo,$strNombre,$intOrden,$intEstado,$intModulo);
                        }
                        if($request > 0){
                            if($opcion == 1){
                                $arrResponse = ["status" => true, "msg" => 'Datos guardados.',"id"=>$request];
                            }else{
                                $arrResponse = ["status" => true, "msg" => 'Datos actualizados.'];
                            }
                        }else{
                            $arrResponse = ["status" => false, "msg" => 'Ha ocurriendo un error, inténtelo de nuevo.'];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getModulos(){
            if($_SESSION['id'] == 1){
                $request = $this->model->selectModulos();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getBuscar(){
            if($_SESSION['id'] == 1){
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
            if($_SESSION['id'] == 1){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("niveles","id"),
                            "modulos"=>$this->model->selectModulos()
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("niveles ","id")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function delDatos(){
            if($_SESSION['id'] == 1){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){ 
                        $request = $this->model->deleteDatos($intId);
                        if($request > 0 || $request =="ok"){
                            $arrResponse = ["status"=>true,"msg"=>"Datos eliminados"];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido eliminar, intente de nuevo"];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha encontrado ninguna información."];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>