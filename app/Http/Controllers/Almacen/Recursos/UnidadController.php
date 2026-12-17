<?php
namespace App\Http\Controllers\Almacen\Recursos;

use App\Http\Controllers\Controller;

    class UnidadController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        /* Vistas */
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/unidad/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/unidad/crear/"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/almacen/recursos/unidad/buscar/"],
                ];
                $data['titulo_pagina'] = "Unidad de medida";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Recursos/unidad.js";
                $this->view->getView($this,"Almacen/Recursos/Unidad/unidad-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/unidad/crear/"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/unidad/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/InveUnidad/buscar"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/unidad/buscar/"],
                ];
                $data['titulo_pagina'] = "Unidad de medida";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "inve";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Almacen/Recursos/unidad.js";
                $this->view->getView($this,"Almacen/Recursos/Unidad/unidad-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/unidad/crear/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/unidad/buscar/"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Unidad de medida";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Recursos/unidad.js";
                $this->view->getView($this,"Almacen/Recursos/Unidad/unidad-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Metodos
        public function getInitialData() {
            if(!empty($_SESSION)){
                $arrResponse = [      
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saveUnidad() {
            if(!empty($_SESSION)){
                if ($_POST) {
                    $params = [
                        "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre"])))),
                        "sigla" => strtoupper(strClean(replaceChar($_POST["sigla"])))
                    ];

                    $request = $this->model->insertUnidad($params);

                    if ($request > 0) {
                        $arrResponse = ["status"=>true,"msg"=>"Proceso guardado con exito","id"=>$request];
                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar"];
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getView() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $id = $_POST["id"];
                    $request = $this->model->selectUnidadView($id);

                    if (!empty($request)) {
                        $arrResponse = [
                            "status" => true,
                            "arr_data" => $request,
                            "consecutivos" => getConsecutivos('alm_unidad', 'id')
                        ];
                    } else {
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Información no encontrada"
                        ];
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function updateUnidad() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $params = [
                        "id" => (int) $_POST["id"],
                        "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre"])))),
                        "sigla" => strtoupper(strClean(replaceChar($_POST["sigla"])))
                    ];

                    $request = $this->model->updateUnidad($params);

                    if ($request) {
                        $arrResponse = ["status"=>true,"msg"=>"Proceso actualizado con exito"];
                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar"];
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getSearch() {
            if(!empty($_SESSION)){
                $arrResponse = [
                    "data" => $this->model->selectAllUnidades()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function delUnidad() {
            if(!empty($_SESSION)){
                $id = $_POST["id"];

                if ($this->model->existUnidad($id) == false) {
                    if ($this->model->deleteUnidad($id) == "ok") {
                        $arrResponse = ["status"=>true,"msg"=>"Unidad ha sido eliminada"];    
                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Error al eliminar unidad"];    
                    }
                } else {
                    $arrResponse = ["status"=>false,"msg"=>"Ya existen articulos creados con esta unidad de medida"];
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
