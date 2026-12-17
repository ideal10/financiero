<?php
namespace App\Http\Controllers\Administracion\Recursos;

use App\Http\Controllers\Controller;

    class FirmasController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:administracion/recursos/firmas/buscar');
            if(!isset($_SESSION['login'])){
				header('Location: '.URL);
				die();
			}
        }

        public function crear(){
            if(checkPermiso("w",'administracion/recursos/firmas/buscar')){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>$_SESSION["id"]==1,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/recursos/firmas/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/recursos/firmas/crear"],
                ];
                $data['titulo_pagina'] = "Firmas";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "Administracion/Recursos/firmas.js";
                $this->view->getView($this,"Administracion/Recursos/firmas-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver(string $id = ''){
            if(checkPermiso("r",'administracion/recursos/firmas/buscar')){
                $intId = intval($id);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>$_SESSION["id"]==1,"url"=>URL."/administracion/recursos/firmas/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/recursos/firmas/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/recursos/firmas/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/administracion/recursos/firmas/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Firmas";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['js'] = "Administracion/Recursos/firmas.js";
                $this->view->getView($this,"Administracion/Recursos/firmas-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r",'administracion/recursos/firmas/buscar')){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>$_SESSION["id"]==1,"url"=>URL."/administracion/recursos/firmas/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/recursos/firmas/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['titulo_pagina'] = "Firmas";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['js'] = "Administracion/Recursos/firmas.js";
                $this->view->getView($this,"Administracion/Recursos/firmas-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("r",'administracion/recursos/firmas/buscar')){
                if($_POST){
                    $arrDetalle = json_decode($_POST['detalle'],true);
                    $arrValid = [
                        "nombre"=>$_POST['nombre'],
                        "estado"=>$_POST['estado'],
                        "fecha"=>$_POST['fecha'],
                        "modulo"=>$_POST['modulo'],
                    ];

                    $errores = validator()->validate([
                        "nombre"=>"required;nombre del documento",
                        "estado"=>"required",
                        "fecha"=>"required",
                        "modulo"=>"required",
                    ],$arrValid)->getErrors();

                    if(empty($errores)){
                        $data = [
                            "nombre"=>strClean(ucfirst(strtolower($_POST['nombre']))),
                            "estado"=>intval($_POST['estado']),
                            "fecha"=>strClean($_POST['fecha']),
                            "detalle"=>$arrDetalle,
                            "modulo"=>intval($_POST['modulo']),
                            "consecutivo"=>intval($_POST['consecutivo'])
                        ];
                        $opcion = "";
                        if($data['consecutivo']==0){
                            if(checkPermiso("w",'administracion/recursos/firmas/buscar')){
                                $opcion = 1;
                                $request = $this->model->insertDatos($data);
                            }
                        }else{
                            if(checkPermiso("u",'administracion/recursos/firmas/buscar')){
                                $opcion = 2;
                                $request = $this->model->updateDatos($data);
                            }
                        }
                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                $arrResponse = ["status" => true, "msg" => 'Datos guardados.',"id"=>$request];
                            }else{
                                $arrResponse = ["status" => true, "msg" => 'Datos actualizados.'];
                            }
                        }else if($request == "existe"){
                            $arrResponse = ["status" => false, "msg" => 'El nombre de documento ya existe, intente con otro.'];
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

        public function getBuscar(){
            if(checkPermiso("r",'administracion/recursos/firmas/buscar')){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);

                if($strTipoBusqueda=="usuarios"){
                    $request = getPaginacionUsuarios($intPaginas,$intPaginaNow,$strBuscar);
                }else {
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r",'administracion/recursos/firmas/buscar')){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("adm_firma","id"),
                            "modulos"=>$this->model->selectModulos($intId)
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("adm_firma ","id")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r",'administracion/recursos/firmas/buscar')){
                $arrResponse = [
                    "modulos"=>$this->model->selectModulos(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>