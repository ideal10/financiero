<?php
namespace App\Http\Controllers\Parametrizacion\Almacen;

use App\Http\Controllers\Controller;

    class BodegaController extends Controller{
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

        //VISTAS
     
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/bodega/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/bodega/crear/"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/bodega/buscar/"],
                ];
                $data['titulo_pagina'] = "Bodegas";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Almacen/bodega.js";
                $this->view->getView($this,"Parametrizacion/Almacen/Bodega/bodega-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/bodega/crear/"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/bodega/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/bodega/buscar/"],
                ];
                $data['titulo_pagina'] = "Bodegas";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Almacen/bodega.js";
                $this->view->getView($this,"Parametrizacion/Almacen/Bodega/bodega-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/bodega/crear/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/bodega/buscar/"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Bodegas";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Almacen/bodega.js";
                $this->view->getView($this,"Parametrizacion/Almacen/Bodega/bodega-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //MÉTODOS

        public function getInitialData() {
            if(!empty($_SESSION)){
                $arrResponse = [
                   "centroCostos" => $this->model->selectAllCentroCostos(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getEdit() {
            if(!empty($_SESSION)){
                if ($_POST) {
                    $id = $_POST["id"];
                    $request = $this->model->selectBodegaEdit($id);

                    if (!empty($request)) {
                        $arrResponse = [
                            "status" => true,
                            "data" => $request,
                            "consecutivos" => getConsecutivos('alm_bodega', 'id')
                        ];
                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Información no encontrada"];
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getSearch() {
            if(!empty($_SESSION)){
                $arrResponse = [
                   "arr_data" => $this->model->selectAllBodegas(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saveBodega() {
            if(!empty($_SESSION)){
                if($_POST){
                    $params = [
                        "id" => searchConsec('alm_bodega', 'id'),
                        "nombre" => strClean(replaceChar($_POST["nombre"])),
                        "cc_id" => $_POST["centro_costo"]
                    ];

                    $request = $this->model->insertBodega($params);

                    if ($request > 0) {
                        $arrResponse = ["status"=>true,"msg"=>"Proceso guardado con exito","id"=>$params["id"]];
                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar"];
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function updateBodega() {
            if(!empty($_SESSION)){
                if($_POST){
                    $params = [
                        "id" => $_POST["codigo"],
                        "nombre" => strClean(replaceChar($_POST["nombre"])),
                        "cc_id" => $_POST["centro_costo"]
                    ];

                    $request = $this->model->updateBodega($params);

                    if ($request) {
                        $arrResponse = ["status"=>true,"msg"=>"Proceso actualizado con exito"];
                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al actualizar"];
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }

?>
